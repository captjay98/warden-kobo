bin/deploy --app all --render
bin/deploy --app waybill-safe
php bin/deploy --app all
bref deploy
vendor/bin/bref deploy --env=prod
osls deploy
osls package
npx osls deploy --stage prod
serverless deploy
aws sts get-caller-identity
aws rds describe-db-clusters
aws rds describe-db-clusters --query 'DBClusters[].Status'
aws --profile wk --region eu-west-1 rds describe-db-clusters
aws cloudformation describe-stacks --stack-name wk
aws cloudformation list-stacks
aws s3 ls
aws s3 ls s3://wk-bucket --recursive
aws s3 cp x s3://wk-bucket/x
aws s3 rm s3://wk-bucket/one-object.txt
aws s3 sync . s3://wk-bucket
aws ssm get-parameter --name /wk/APP_KEY --with-decryption
aws ssm get-parameters-by-path --path /wk
aws logs tail /aws/lambda/wk --since 1h
aws lambda list-functions
aws lambda get-function --function-name x
aws cloudfront list-distributions
