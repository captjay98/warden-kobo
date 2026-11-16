---
name: "deploy-to-aws"
description: "Deploy a Warden + Kobo Laravel app (or any Bref Laravel app on the same pattern) to AWS at minimum cost: Lambda behind a Function URL behind CloudFront, one Aurora PostgreSQL Serverless v2 cluster that pauses, SQS, S3, SSM secrets. Covers both routes (Bref Cloud and the open-source Serverless CLI osls), the two-pass first deploy, the build recipe, secrets, the Aurora setup and the problems the first live deploy found. Use when deploying, redeploying, debugging a 500 or 404 on the deployed app, or checking the live app."
license: "MIT"
metadata:
  author: "Jamal Ibrahim Umar"
  version: "1.0.0"
---

# Deploy to AWS (proven recipe, 16 to 17 Nov 2026)

This is what actually worked for WaybillSafe and InputRun, in account `000000000000`, region `us-east-1`. Read it before touching `serverless.yml`, `bin/build-lambda` or `bin/deploy`. It is a judging sandbox with fake data, not a production deployment.

## Architecture (minimum cost)

- One Lambda function per app on Bref 3 (`php-84-fpm`, 1024 MB, 60 s) behind a Lambda Function URL (`AuthType NONE`), behind one CloudFront distribution (`PriceClass_100`, viewer protocol `https-only`, so plain HTTP gets a 403, never a redirect).
- A console function (`php-84-console`, 300 s) runs `artisan`: migrations, `warden:live`, `warden:staff`, the owner commands and the hourly `warden:sweep` (one EventBridge rule per app, `cron(0 * * * ? *)`, the same minute in both apps so Aurora wakes once an hour).
- A queue (SQS) with a Bref worker (`Bref\LaravelBridge\Queue\QueueHandler`) and a private files bucket, both from Serverless Lift constructs (`queue`, `storage`). Lift's `server-side-website` cannot use a Function URL, so the CloudFront distribution, its CloudFront Function (sets `X-Forwarded-Host` from the viewer `Host`), the origin access control and the assets bucket are written by hand in `resources:`.
- No VPC, no NAT, no RDS Proxy, no provisioned concurrency; reserved concurrency exactly web 20, queue worker 2, console 2 per app (2 x 24 = 48 connections, Aurora max 411; the lint requires these values), log retention 14 days. IAM: `ssm:GetParameters` on the app's own path; the Lift grants for its queue and bucket; InputRun only: `bedrock:InvokeModel` on one inference profile and its foundation-model ARNs.
- ONE Aurora PostgreSQL Serverless v2 cluster shared by both apps, one database and one login per app.
- Secrets are SSM SecureStrings under `/warden-kobo/<app>/<stage>/<NAME>`, read at cold start (`bref-ssm:` plus `bref/secrets-loader`). Nothing secret is in the repo, in `serverless.yml`, in a log or on a command line.

## The two routes (same `serverless.yml`)

Only the `bref:` block (the Bref Cloud team) belongs to Bref Cloud; the open-source CLI ignores it.

| | Bref Cloud | Open-source Serverless CLI |
|---|---|---|
| Install | `composer global require bref/cli`, then `bref login` | `osls` 3.81.0 and `serverless-lift` 1.38.0 are in each app's `package.json` |
| Deploy | `bref deploy --env=prod --param=dbHost=... --param=appUrl=...` | `npx osls deploy --stage prod --param dbHost=...` |
| Console | `bref command "migrate --force" --env=prod` | `npx osls bref:cli --stage prod --args="migrate --force"` |
| Remove | `bref remove` empties the buckets for you | empty the buckets first |
| Plan | Free Personal plan: 2 applications (the two apps) | n/a |
| Notes | runs `npx --yes osls@3`, so the exact osls version is NOT pinned to 3.81.0; it used the account's `bref-cloud-connect` stack and put its deployment bucket in the account | needs AWS credentials in the environment |

Use `bin/deploy --app waybill-safe|input-run|all --with bref|osls --region us-east-1 --db-host <aurora endpoint>`. Always pass `--region us-east-1`: this machine's AWS CLI default region is `eu-central-1`, so a bare `aws` command looks in the wrong place. `--render` builds and renders CloudFormation with fake credentials and lints it (no AWS call). `--secrets-only` creates the SSM secrets and prints each new value ONCE; redirect its stdout to a private file (`.secrets/`, git-ignored) and never paste it anywhere.

## First deploy: two passes

The public address is the CloudFront one, known only after the first deploy, and `APP_URL` cannot reference its own distribution (a circular reference). `bin/deploy` therefore: creates missing secrets; builds; deploys with `appUrl=https://pending.invalid`; reads the `CdnDomain` stack output; deploys again with `appUrl=https://<domain>` (this also sets the files bucket CORS origin and `MCP_SELF_URL`); syncs `public/` to the assets bucket; runs `migrate --force`, `warden:live` (InputRun also `inputrun:live`) and `warden:staff` on the console function. When both apps exist a last pass gives each top bar the other's address. Every step is safe to repeat.

Timing seen: the first pass takes 20 to 25 minutes (the CloudFront distribution; the spike took 5), later deploys about 2 to 3 minutes each. The web function's first request after a deploy is slow (cold start about 1.5 s init plus the config cache).

## Build recipe (`bin/build-lambda <app>`)

1. Copy the app and the package into `.build/` without `vendor`, `node_modules`, `tests`, `.env*`.
2. Make the path repository a COPY, not a symlink (edit `composer.json` options and the lock's `transport-options` to `symlink: false`, delete `vendor/warden-kobo`, then `composer install --no-dev --no-scripts`). The app's `composer.json` asks for a symlink and that beats `COMPOSER_MIRROR_PATH_REPOS`. With a symlink the package views are hashed by their real path at build time and by `/var/task/vendor/...` at runtime, so no compiled view matches.
3. Trim `aws/aws-sdk-php` (Composer script, S3 and SQS; InputRun adds BedrockRuntime), dump an authoritative classmap.
4. Delete `bootstrap/cache/*.php` and run `package:discover` (a `--no-scripts` cache lists dev-only providers and every request 500s).
5. `event:cache` and `view:cache` only. NOT `config:cache` (the real values exist only at runtime) and NOT `route:cache` (see lessons).
6. Zip about 14 MB (limit 50 MB zipped, 250 MB unzipped).

## Aurora setup (shared cluster; run once, tagged `Project=warden-kobo`)

Names used: cluster `warden-kobo`, instance `warden-kobo-1`, parameter group `warden-kobo-pg17`, subnet group `warden-kobo-default` (all six default-VPC subnets), security group `warden-kobo-aurora`.

```bash
export AWS_DEFAULT_REGION=us-east-1
aws ec2 create-security-group --group-name warden-kobo-aurora --description "..." --vpc-id <default vpc>
aws ec2 authorize-security-group-ingress --group-id <sg> --ip-permissions 'IpProtocol=tcp,FromPort=5432,ToPort=5432,IpRanges=[{CidrIp=0.0.0.0/0}]'
aws rds create-db-cluster-parameter-group --db-cluster-parameter-group-name warden-kobo-pg17 --db-parameter-group-family aurora-postgresql17 --description "force ssl"
aws rds modify-db-cluster-parameter-group --db-cluster-parameter-group-name warden-kobo-pg17 --parameters "ParameterName=rds.force_ssl,ParameterValue=1,ApplyMethod=immediate"
aws rds create-db-subnet-group --db-subnet-group-name warden-kobo-default --db-subnet-group-description "..." --subnet-ids <the default subnets>
# admin password: generate, store ONLY in SSM (/warden-kobo/aurora/MASTER_PASSWORD), pass it to the CLI from a variable
aws rds create-db-cluster --db-cluster-identifier warden-kobo --engine aurora-postgresql --engine-version 17.5 \
  --master-username wkadmin --master-user-password "$PW" --db-subnet-group-name warden-kobo-default \
  --vpc-security-group-ids <sg> --db-cluster-parameter-group-name warden-kobo-pg17 \
  --serverless-v2-scaling-configuration MinCapacity=0,MaxCapacity=2,SecondsUntilAutoPause=300 \
  --backup-retention-period 7 --storage-encrypted --deletion-protection --database-name postgres
aws rds create-db-instance --db-instance-identifier warden-kobo-1 --db-cluster-identifier warden-kobo \
  --engine aurora-postgresql --db-instance-class db.serverless --publicly-accessible --no-auto-minor-version-upgrade
```

Then, as the admin over TLS (`sslmode=require`; a plain connection is refused by `rds.force_ssl`): for each app `CREATE ROLE <db> LOGIN PASSWORD '<DB_PASSWORD from SSM>'`, `GRANT <db> TO wkadmin` (needed so the admin can name it owner), `CREATE DATABASE <db> OWNER <db>`. Databases `waybill_safe` and `input_run`, users of the same names. Engine 17.5 supports min 0 ACU with auto-pause. `max_connections` at the minimum capacity read 411.

## Secrets

`bin/deploy` creates each missing secret once and never overwrites: `APP_KEY`, `JUDGE_ACCESS_CODE` (10 characters, no look-alikes), `DB_PASSWORD` (40 letters and digits) and the sample staff passwords (console function only). Read one later: `aws ssm get-parameter --with-decryption --region us-east-1 --name /warden-kobo/<app>/prod/<NAME> --query Parameter.Value --output text`. Keep the judge code and staff logins in `.secrets/judge-access.md` only (git-ignored; prove it with `git check-ignore -v`).

## Lessons from the first live deploy (each one cost a 500 or a 404)

1. Symlinked path repo gives views that cannot be found at runtime (step 2 above). Symptom: `tempnam(): file created in the system's temporary directory (View: .../icon.blade.php)`.
2. The compiled-views directory must be writable. Livewire renders a full page through `Blade::render(string)`, which writes a view file on the first request, so the read-only `bootstrap/cache/views` is not enough. The deploy environment sets `VIEW_COMPILED_PATH=/tmp/storage/framework/views` and `VIEW_WARM_FROM=/var/task/bootstrap/cache/views`; `WardenKobo\View\WarmViewCache` copies the build's compiled views into `/tmp` once per container.
3. Never `route:cache` for Lambda with Livewire 4: its endpoint prefix is `/livewire-<hash of APP_KEY>`, so routes cached at build time carry the build's key and `livewire.min.js` 404s on the real key. Symptom: the page renders, nothing is interactive, `GET /livewire-xxxx/livewire.min.js` returns Laravel's 404.
4. A route closure that serves a package file is frozen with the build machine's absolute path by `route:cache`; serve files from a controller (`WardenKobo\Http\Controllers\ScriptController`).
5. A template that passes `namespace="next"` to the next-step component prints the raw key `next::next.funded.seller`; the `drafted` step had no language line. Look for translation keys in the rendered HTML after every deploy.
6. `bref deploy` shells out to `npx --yes osls@3`; Bref Cloud needs no extra AWS setup beyond its own `bref-cloud-connect` role, which must be left alone.
7. Cold database: the first connection after a pause waits for the resume; the app's connector retries once and the pages show a waking-up line. Allow about 20 seconds.
8. The files bucket CORS origin is the CloudFront address; browser uploads go straight to S3 (a `PUT` to `<bucket>.s3.amazonaws.com`), and the only hosts a page may talk to are the app's own address and its own bucket.
9. Nova 2 Lite often answers a catalog search with a question ("Would you like me to draft...?"). A live check should say "draft it now, do not ask questions". The app logs `bedrock.converse` with the model, Region and AWS request id (never the conversation).

## Checking the live app (the checks that were run)

`e2e/playwright.live.config.ts` and `e2e/live/*.live.ts`: set `WK_LIVE_URL` (the CloudFront address) and `WK_LIVE_CODE` (the judge access code, read from SSM into the environment, never printed), then `cd e2e && npx playwright test -c playwright.live.config.ts <name>`. They cover: plain HTTP is 403; a judge signs up; a deal goes create, approve, dispatch with a photo PUT to S3, arrive, release; the MCP door over HTTPS (initialize, tools/list, a draft, an unknown field refused by name, no `Access-Control-Allow-*` on `OPTIONS` or `POST`, no token or a token in the URL gives 401); parallel requests overlap; members sign up and run a deal; sweep-on-read applies a passed deadline on the next page load; the sample staff sign in. Also by hand: `aws sqs send-message` of a serialised `QueuedCommand` to the jobs queue (the worker log shows `Processed job`), the hourly rule (`aws events list-rules`), and Aurora pause and resume.

## Rules that never change

- Region `us-east-1`; resources named and tagged `warden-kobo`; never touch IAM users, billing, Organizations or the `bref-cloud-connect` role.
- Reserved concurrency exactly web 20, worker 2, console 2 and no provisioned concurrency; no VPC, NAT or RDS Proxy; no secret anywhere but SSM and the private `.secrets/` file.
- A hook or a test that blocks a change is fixed in code, never edited away.

## Budgets

`bin/deploy --budgets <email>` (alone, or with `--app` after a deploy) creates two AWS Budgets in `us-east-1` if their names are missing and never changes an existing one: `warden-kobo-bedrock-monthly` (USD 10, cost filter `Service = Amazon Bedrock`) and `warden-kobo-account-monthly` (USD 25). Each emails the address at 80% actual and 100% forecast. Check with `aws budgets describe-budgets --account-id <id> --region us-east-1`.
