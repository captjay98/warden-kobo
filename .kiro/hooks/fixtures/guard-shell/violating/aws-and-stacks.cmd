aws rds delete-db-cluster --db-cluster-identifier wk
aws rds delete-db-instance --db-instance-identifier wk
aws --profile wk --region eu-west-1 rds delete-db-cluster --db-cluster-identifier x
aws cloudformation delete-stack --stack-name wk
aws s3 rb s3://wk-bucket --force
aws s3 rm s3://wk-bucket --recursive
aws s3 sync . s3://wk-bucket --delete
aws s3api delete-bucket --bucket wk
aws lambda delete-function --function-name x
aws cloudfront delete-distribution --id X
bref remove
vendor/bin/bref remove
osls remove
osls remove --stage prod
serverless remove
sls remove
npx osls remove
npx serverless remove --stage prod
