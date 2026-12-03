# Warden + Kobo

A Laravel escrow skeleton where money only moves when the exact thing you agreed to actually happens — built from three real trust headaches in one year of my life in Nigeria: buying an Xbox from a stranger in Lagos and waybilling it to Kaduna, sourcing feed for my livestock startup from distant mills, and house-hunting after getting married.

Kiroween 2026 · Skeleton Crew · MIT licence.

- `packages/warden-kobo/` shared package (**Kobo** integer double-entry ledger, **Warden** approval gate, **Escrow** 18-row state machine, **MCP** draft-only kit, **Heist** harness)
- `waybill-safe/` **App 1 (live):** buying from strangers over WhatsApp with a motor-park driver carrying the box; release/reject codes split vendor, driver, and 1.5% fee
- `input-run/` **App 2 (live):** an AI buying agent drafts farm-inputs orders from a labelled "Sample Feed Mill Catalog"; the farmer approves the exact payload hash (fee 0)
- `mai-gida/` **App 3 (live, Laravel + 23-screen Flutter web/Android client):** annual rent handover escrow with state rule packs (Kaduna, FCT, Lagos), 3-path property proof, WhatsApp quote checker, and Row 18 (`reject_no_return`: 100% refund to tenant, ₦0 to agent)
- `.kiro/` the 5 specs, 8 steering docs, 17 blocking hooks, 7 custom agents, skills, workflows, and MCP settings the whole repo was built with
- `powers/warden-kobo/` an Agent Plugins power (5 skills) proven in a pre-registered A/B test (`p = 0.024`)

Three apps share one neutral package and know nothing about each other.

**Ops control panel (`/ops`, live in all three apps):** one shared, extensible panel in the package (`WardenKobo\Ops`). It has six sections: Overview (KPIs, a live ledger integrity card that re-runs `LedgerVerifier` on every deal and shows BALANCED or DRIFT, and an attention queue), Escrows, Ledger (with CSV export), Warden (drafts, approvals, MCP calls, heist attempts), People (desk access, logged to the party log) and System (webhooks, simulated SMS, a manual deadline sweep). Each app adds only a profile and one tab: Carriers & Links (WaybillSafe), Suppliers & Catalog (InputRun), Listings, KYC & Refunds (MaiGida). Judges open it from the **Ops panel** button on the console; staff with a desk grant open `/ops` directly. Plain members, guests and any Bearer or MCP token are refused.

**Try it live:**
- WaybillSafe: https://dxbgjfmwujnbl.cloudfront.net
- InputRun: https://d3862plf5z5uoi.cloudfront.net
- MaiGida: https://d1ss7755fxbn4f.cloudfront.net/app/

Judges choose **"Judges: try the sandbox"**, enter the access code from the private Devpost testing field, and get an isolated workspace with a seeded deal, **Try to Rob It (The Heist)**, **Time Machine**, and **Connect your own AI**. Step-by-step instructions are in [Judge access](#judge-access) and `docs/devpost-testing.md`. Sandbox money only: no live payment processor is connected.

## Pinned versions (checked 15 Nov 2026)

| component | version |
|---|---|
| PHP | 8.4.22 |
| Composer | 2.10.1 |
| Laravel (`laravel/framework`) | 13.42.0 |
| Livewire | 4.4.8 |
| PostgreSQL | 17.5 |
| Pest | 4.7.8 (with pest-plugin-laravel 4.1.0 in the apps) |
| PHPUnit | 12.5.33 (Pest 4.7.8 conflicts with PHPUnit above 12.5.33) |
| Property testing | giorgiosironi/eris 1.3.0 |
| Package test harness | orchestra/testbench 11.3.0 |
| MCP server framework (`laravel/mcp`) | 1.2.0 |
| MCP bearer tokens (`laravel/sanctum`) | 4.4.0 (`sanctum.stateful` is empty: tokens only, no cookie auth) |
| AST scan for the draft-only rule (`nikic/php-parser`, dev) | 5.9.0 |
| AWS runtime (`bref/bref`) | 3.0.16 (PHP 8.4.27 on the Bref layer; local and CI stay on 8.4.22) |
| Laravel on Lambda (`bref/laravel-bridge`) | 3.1.8 |
| Secrets at cold start (`bref/secrets-loader`, SSM) | 1.3.0 |
| AWS SDK (`aws/aws-sdk-php`, trimmed to S3, SQS and, in InputRun, BedrockRuntime) | 3.403.6 |
| S3 filesystem (`league/flysystem-aws-s3-v3`) | 3.35.3 |
| Open-source Serverless CLI (`osls`, npm, per app) | 3.81.0 |
| Serverless Lift (npm, per app: `storage` and `queue` constructs) | 1.38.0 |

Every dependency in each `composer.json` is an exact version, never a range. Each app installs
`warden-kobo/warden-kobo` 0.1.0 through a Composer path repository (`../packages/warden-kobo`).
Neither app depends on the other.

## What it is

Money that moves only when the exact approved thing happens. Three parts in one package:

- **Kobo**, the ledger: double-entry, integer kobo (`*_minor` bigint columns, never a float), append-only, with holds, atomic N-way splits and refunds. Reversals are new postings. Every posting balances and carries an idempotency key.
- **Warden**, the approval gate: a draft is created, a person approves the exact payload hash, and `Warden::execute()` re-checks the payload, the payout accounts and any live conditions at commit time. A mismatch throws `WardenTamperException`, writes zero ledger rows and moves the deal to dispute.
- **Escrow**, the shared deal state machine: deadlines, a Release Code and a Reject Code, and a human resolver.

Three apps use the package and share nothing else: **WaybillSafe** (chat vendor, motor-park driver, buyer; fee 1.5%), **InputRun** (AI buying agent drafts a farm-inputs order from a "Sample Feed Mill Catalog"; farmer approves the exact order; fee 0), and **MaiGida** (annual rent handover with state rule packs, a 23-screen Flutter web/Android client, and Row 18 full refund on key reject).

## Architecture

```
packages/warden-kobo/   namespace WardenKobo\: Kobo, Warden, Escrow (18 rows), Clock, Mcp kit, Demo (Break It, hostile agent), Console, Ui
waybill-safe/           Laravel app: roles, fee, payout resolver, screens, its MCP server and tools (live on AWS)
input-run/              Laravel app: roles, catalog, order drafting, agent, its MCP server and tools (live on AWS)
mai-gida/               Laravel app + mobile/ (Flutter 3.50.1 web & Android): rent escrow, state rule packs, quote bot, 3-path proof, MCP server (live on AWS)
powers/warden-kobo/     Kiro Power (5 skills) for building new apps on the skeleton
e2e/                    Playwright: consoles, Break It, MCP end to end, UI walks, Connect your own AI
.kiro/                  5 specs, 8 steering docs, 17 hooks, 7 agents, 4 skills, 3 workflows, MCP settings
```

- The package knows only neutral roles (proposer, approver, buyer, seller, carrier, origin, destination, resolver). Each app maps them to labels in its own `config/roles.php`.
- Money moves only through `Warden::execute()` and `Kobo::run()`. Apps never write ledger tables; hooks and arch tests enforce it.
- Time comes from the `Clock` classes only. The Time Machine moves one judge's workspace clock and nobody else's.
- Persistence is PostgreSQL. Concurrency tests use real `SELECT ... FOR UPDATE` on Postgres, never SQLite.
- Deadlines are swept on read and hourly (R27). Every route that shows a deal runs the `SweepOnRead` middleware (also a Livewire persistent middleware), which applies the due deadlines of up to 50 deals that request can show before anything renders; a person's event sweeps its own deal first, so a release after the pickup deadline meets the auto-release. `warden:sweep` runs hourly (`->hourly()` locally, one EventBridge rule live), not every minute, so a pausing database is woken at most once an hour. The judge console sweeps its workspace on each request and the Time Machine sweeps at once. Every sweep transition carries the key `sweep:{deal}:{state}:{deadline}`, so all of these together still act once (P6).
- The ledger tape and the Warden inspector (full payload hash) live on the judge console and the ops panel only; role screens show whole naira and an 8-plus-8 character fingerprint.

## Honesty notes

- Everything runs on a deterministic **Sandbox Processor Driver**. There is no live Paystack.
- Paystack Split and Transfers do not give multi-day escrow on their own. Holding customer funds in production needs a **CBN-licensed escrow or trustee partner**. This repository is a ledger and approval-gate package, not a deposit holder.
- **Disputes are decided by a person.** The resolver allocates the held money; no code decides a dispute.
- InputRun labels its catalog **"Sample Feed Mill Catalog"** wherever prices or suppliers appear. The prices and mills are made up for this demo.
- **Release and Reject Codes are four digits.** That is 10,000 values, which is thin on its own. Here, five wrong entries lock a deal's code entry for 15 minutes, codes are stored hashed and never logged, and they are shown once. A production deployment should use longer codes or the buyer's own payment authentication.

## MCP: your AI can draft, only you can approve

**Your AI can draft. Only you can approve. Only Warden can pay.**

Each app exposes an MCP server at `/mcp/waybill-safe` and `/mcp/input-run`. A tool may read, explain, preview, or create, revise and cancel an open draft. No tool approves a draft, executes a payment, writes a ledger row, writes an escrow event, enters or reveals a code, or resolves a dispute, and none returns a code, a code hash or a bearer token. Three layers enforce it: a Kiro hook on every write, an arch test and AST scan in CI, and a registered-tools test against the reviewed list.

- **WaybillSafe:** the buyer's deal link opens the approval page, so anyone holding the link could press Approve in the sandbox. In production, approval would sit behind the buyer's own payment authentication, which no agent can perform. The token itself can never approve; the approval route refuses bearer tokens.
- **InputRun:** Your AI cannot approve, even with the link. Approving needs the farmer's own signed-in session.

### Connect your own AI

Open the console, then **Connect your own AI**. Name the connection, press **Generate token**, and copy the token: it is shown once, held in memory in the browser tab, and a reload clears it. **Regenerate token** revokes the old one at once. A judge's token expires when judge access closes (`JUDGE_ACCESS_UNTIL`); an owner's token after 30 days. Put the token in the `WK_MCP_TOKEN` environment variable, never in a file.

Endpoints: `https://<waybill-safe host>/mcp/waybill-safe` and `https://<input-run host>/mcp/input-run`. Plain HTTP is refused in production, and no CORS header is sent.

Kiro (`.kiro/settings/mcp.json`):

```json
{
  "mcpServers": {
    "waybill-safe": {
      "url": "https://<waybill-safe host>/mcp/waybill-safe",
      "headers": { "Authorization": "Bearer ${WK_MCP_TOKEN}" }
    }
  }
}
```

Claude Code:

```
claude mcp add --transport http waybill-safe https://<waybill-safe host>/mcp/waybill-safe --header "Authorization: Bearer $WK_MCP_TOKEN"
```

Any MCP client (a plain JSON-RPC check):

```
curl -s https://<waybill-safe host>/mcp/waybill-safe \
  -H "Authorization: Bearer $WK_MCP_TOKEN" \
  -H 'Content-Type: application/json' -H 'Accept: application/json, text/event-stream' \
  -d '{"jsonrpc":"2.0","id":1,"method":"tools/list"}'
```

Syntax verified on 16 Nov 2026 against the [Kiro MCP configuration page](https://kiro.dev/docs/mcp/configuration/) (remote servers take `url` and `headers`, and `${VAR}` expands in header values) and the [Claude Code MCP page](https://code.claude.com/docs/en/mcp) (`claude mcp add --transport http <name> <url> --header ...`). The drawer's copy blocks use the same shapes, and the Playwright tests run the same calls against the real HTTP door. A hand run inside Kiro itself is recorded under task 14.3.

For InputRun, replace `waybill-safe` and its URL with `input-run`. The drawer fills in the real endpoint of whichever app you are in.

### Break It and the hostile agent

The console's **Break It** drawer runs each failure on a deliberately naive wallet and on Warden + Kobo, with every figure read back from database rows: a duplicate signed webhook, a double release (two real parallel requests), a price changed after approval, a payout account swapped after approval. The fourth scenario, **Hostile agent**, connects a real MCP client with a token named "Hostile agent (Break It)" and tries to approve and pay, smuggle a `payout_account` field, change an approved order and swap the payee's account, then sends the same calls to a naive MCP server. The tokens are revoked afterwards.

## Judge access

Judges sign in with the shared access code and get their own workspace with a seeded sample deal, the judge console, the Time Machine, Break It and, optionally, their own AI over MCP. Access closes on `JUDGE_ACCESS_UNTIL` (2027-01-30T00:00:00Z), accounts are capped, and each workspace is isolated: another judge's data is simply not found.

Live URLs: WaybillSafe https://dxbgjfmwujnbl.cloudfront.net, InputRun https://d3862plf5z5uoi.cloudfront.net and MaiGida https://d1ss7755fxbn4f.cloudfront.net/app/ (AWS us-east-1; MCP at `/mcp/waybill-safe` and `/mcp/input-run`; the ops panel at `/ops` on each, last deployed 3 Dec 2026). From the console, the **Ops panel** button opens `/ops` for your own workspace. Judges need the access code from the private Devpost testing field.

## Deploying to AWS (owner)

Both apps deploy from their own `serverless.yml` to AWS Lambda behind one CloudFront distribution each, with the same file
for Bref Cloud and for the open-source Serverless CLI. Only the `bref:` block (your Bref Cloud team) is Bref Cloud's; the
open-source CLI ignores it. Minimum cost by design: no VPC, no NAT, no RDS Proxy, no provisioned concurrency, reserved
concurrency capped (web 20, worker 2, console 2 per app: 2 x 24 = 48 database connections at most, Aurora allows 411), the two hourly
sweeps fired at the same minute (`cron(0 * * * ? *)`) so Aurora wakes once an hour, CloudFront `PriceClass_100`, logs kept 14 days, `livewire-tmp/`
expires after a day, Aurora Serverless v2 from 0 ACU. This is a judging sandbox, not a production deployment.

```
bin/deploy --app all --render                                  # builds, renders CloudFormation locally, lints it; no AWS call
bin/deploy --app all --secrets-only --profile <p>              # creates the SSM secrets and prints each ONCE
bin/deploy --app all --with osls --db-host <aurora-endpoint> --profile warden-kobo   # or --with bref (needs the Bref Cloud CLI and `bref login`); the profile is the scoped IAM user warden-kobo-deployer, never root
bin/deploy --budgets you@example.com                           # AWS Budgets: Bedrock USD 10 and account USD 25 a month, skipped if present
```

`bin/deploy` creates the missing secrets (app key, judge access code, database password, sample staff passwords) as SSM
SecureStrings, never overwrites one, builds the package (`bin/build-lambda`), deploys twice on the first run (the CloudFront
address is known only after the first pass), syncs `public/` to the assets bucket and runs `migrate`, `warden:live` and
`warden:staff` on the console function. Each step is safe to repeat. Read a secret later with
`aws ssm get-parameter --with-decryption --name /warden-kobo/<app>/<stage>/<NAME>`. To remove an environment with the
open-source CLI, empty its buckets first; Bref Cloud (`bref remove`) does that for you.

### Live deployment notes (16 Nov 2026)

- Region `us-east-1`. One Aurora PostgreSQL Serverless v2 cluster `warden-kobo` (engine 17.5, 0 to 2 ACU, auto-pause after 300 s, TLS required through `rds.force_ssl`, 7 days of automated backups, encrypted, deletion protection on), two databases (`waybill_safe`, `input_run`) with a login each. Deployed with Bref Cloud (`bin/deploy --with bref`), both apps, stage `prod`.
- The first request after a pause took 16.7 s and answered 200; later ones about 1 s. A `warden-kobo` stack per app (`warden-kobo-<app>-prod`) holds the functions, queue, buckets and CloudFront distribution; the cluster is outside those stacks (no CloudFormation) and is removed by hand.
- InputRun's agent is Amazon Nova 2 Lite on Bedrock (`us.amazon.nova-2-lite-v1:0`, `us-east-1`) through the function's IAM role. Nova 2 Lite's end of life is no sooner than 2 Dec 2026, with a legacy period of at least 6 months.
- Cost guards (18 Nov 2026): reserved concurrency web 20 / worker 2 / console 2 per app; both hourly sweeps at minute 0; two AWS Budgets, `warden-kobo-bedrock-monthly` (USD 10, Amazon Bedrock only) and `warden-kobo-account-monthly` (USD 25), each alerting at 80% actual and 100% forecast (`bin/deploy --budgets <email>`).
- Problems the first deploy found and their fixes are listed under "Lessons from the first live deploy" in the power's `deploy-to-aws` skill (`powers/warden-kobo/skills/deploy-to-aws/SKILL.md`).

## Third-party code and assets

Everything in this repository was written after 30 Oct 2026 except the items below, which are shipped unchanged under their own licences. Composer and npm dependencies are not copied in; they are pinned in each `composer.json` and `package.json` and keep their own licences.

| What | Where | Licence | Licence file |
|---|---|---|---|
| Lucide icons (lucide-static 1.73.0, a dev dependency of the package) | `packages/warden-kobo/package.json`; the icons in use are built into each app's `resources/views/partials/icons.blade.php` by `bin/build-sprite` | ISC | `node_modules/lucide-static/LICENSE` (installed by `npm ci` in `packages/warden-kobo`) |
| Barlow and Barlow Condensed (Latin subset, WOFF2) | `waybill-safe/public/fonts/` | SIL Open Font License 1.1 | `waybill-safe/public/fonts/OFL-Barlow.txt` |
| IBM Plex Mono (Latin subset, WOFF2) | `waybill-safe/public/fonts/` | SIL Open Font License 1.1 | `waybill-safe/public/fonts/OFL-IBMPlexMono.txt` |
| Hanken Grotesk (Latin subset, WOFF2) | `input-run/public/fonts/` | SIL Open Font License 1.1 | `input-run/public/fonts/OFL-HankenGrotesk.txt` |
| JetBrains Mono (Latin subset, WOFF2) | `input-run/public/fonts/` | SIL Open Font License 1.1 | `input-run/public/fonts/OFL-JetBrainsMono.txt` |

The fonts are self-hosted (`font-src 'self'`); no font or icon is fetched from a third-party host at runtime. Bank and wallet names in the sample data ("Sample Bank", "Demo Wallet" and the like) are fictional.

## Built with Kiro

See `docs/kiro-writeup.md` and `docs/kiro-usage-tracker.md` for what Kiro did, with the log of real hook blocks, and `docs/devlog.md` for the day-by-day record, failures included.

## Running the tests

```
docker compose up -d postgres      # PostgreSQL 17.5 on 127.0.0.1:5432 (or use any local Postgres)
cd packages/warden-kobo && composer test
cd waybill-safe && composer test
cd input-run && composer test
cd mai-gida && composer test
cd mai-gida/mobile && flutter test
```

Last full run (3 Dec 2026, each suite on its own database): 2,188 Pest tests (package 1,109, WaybillSafe 368, InputRun 387, MaiGida 324; 3 Dec) plus 473 Flutter widget tests.

`composer test` first runs `tests/pgsql-guard.php`, which fails the run unless the driver is `pgsql`.
Each project reads `.env.testing`; any variable can be overridden from the shell, for example
`DB_DATABASE=wk_my_task composer test`.

## WaybillSafe staff and resolver accounts (owner commands)

Park staff and the dispute resolver are never self-serve: the owner creates the member, then the grant. A grant for a park matches deals whose origin or destination is that park key (see `waybill-safe/config/parks.php`). No screen creates a grant.

```bash
php artisan warden:member 08031234567 "Jibowu Park Staff"          # prints the password once
php artisan warden:grant 08031234567 origin --scope=jibowu         # sees returns at Jibowu
php artisan warden:grant 08037654321 destination --scope=kawo      # sees arrivals at Kawo
php artisan warden:grant 08039998888 resolver                      # decides disputes, unscoped
php artisan warden:grants                                          # lists every grant
```

Vendors and buyers sign up themselves. A driver is added by a vendor by phone and must accept in their inbox before the vendor can name them on a deal.

## InputRun mills, depot staff and arbiter (owner commands)

Farmers sign up themselves (sign-up gives them a farm and the farm-gate grant). A feed mill is never self-serve: the owner creates the mill member, then ties it to one supplier of the Sample Feed Mill Catalog. A mill is offered to farmers only when its member has a payout account and a haulage driver who accepted the mill's invite in their inbox. Run `php artisan inputrun:live` once per environment (idempotent); it creates the live workspace, seeds the catalog and prints each `supplier:{id}`.

```bash
php artisan inputrun:live                                           # live workspace + catalog; lists supplier ids
php artisan warden:member 08031234567 "Kano Mill Staff"             # prints the password once
php artisan warden:grant 08031234567 seller --scope=supplier:1      # the mill member for Kano Feed Mill
php artisan warden:grant 08035556666 origin --scope=depot:1         # depot staff who log returns
php artisan warden:grant 08039998888 resolver                       # the Platform Arbiter, unscoped
```

The mill signs in, saves its payout account, and invites its haulage driver by phone under My drivers; the driver accepts in My orders. No screen creates a grant.

## Return-fee rule (WaybillSafe)

<!-- RETURN-FEE:START (generated by bin/readme-return-fee from the WaybillSafe partial) -->
> To keep deal creation frictionless (no upfront deposit from the seller), the ₦5,000 return haulage fee on a rejected parcel is taken from the ₦150,000 item hold (₦145,000 refunded to the buyer, ₦5,000 to the carrier on return to origin). In production with vetted merchants, sellers would lock a ₦5,000 return bond at deal creation so the buyer gets the full ₦150,000 back.
<!-- RETURN-FEE:END -->

## Return-fee rule (InputRun)

<!-- INPUTRUN-RETURN-FEE:START (generated by bin/readme-return-fee from the InputRun partial) -->
> To keep ordering frictionless (no upfront deposit from the feed mill), the ₦5,000 return haulage fee on a rejected load is taken from the ₦182,000 feed hold (₦177,000 refunded to the farmer, ₦5,000 to the driver on return to the depot). In production with vetted mills, mills would lock a ₦5,000 return bond so the farmer gets the full ₦182,000 back.
<!-- INPUTRUN-RETURN-FEE:END -->
