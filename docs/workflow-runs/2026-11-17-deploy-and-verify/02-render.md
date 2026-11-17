# 02 Render (no AWS call)

Command: `DB_DATABASE=wk_s20w_ws php bin/deploy --app all --render`
Exit code: 0
Result: RENDER CLEAN

Both apps rendered the same resource set (stage prod, us-east-1):

| Resource type | waybill-safe | input-run |
|---|---|---|
| AWS::CloudFront::Distribution | 1 | 1 |
| AWS::CloudFront::Function | 1 | 1 |
| AWS::CloudFront::OriginAccessControl | 1 | 1 |
| AWS::Events::Rule | 1 | 1 |
| AWS::IAM::Role | 1 | 1 |
| AWS::Lambda::EventSourceMapping | 1 | 1 |
| AWS::Lambda::Function | 3 | 3 |
| AWS::Lambda::Permission | 3 | 3 |
| AWS::Lambda::Url | 1 | 1 |
| AWS::Lambda::Version | 3 | 3 |
| AWS::Logs::LogGroup | 3 | 3 |
| AWS::S3::Bucket | 3 | 3 |
| AWS::S3::BucketPolicy | 3 | 3 |
| AWS::SQS::Queue | 2 | 2 |

- waybill-safe: package zip 13.5 MB (limit 50 MB zipped, 250 MB unzipped). Lint line: `Lint of the rendered template: clean.`
- input-run: package zip 13.6 MB (limit 50 MB zipped, 250 MB unzipped). Lint line: `Lint of the rendered template: clean.`

Note: the input-run build printed a composer warning that the lock file is not up to date with composer.json. It did not affect the exit code.
