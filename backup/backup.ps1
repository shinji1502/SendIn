Set-Location $PSScriptRoot

$tgl = Get-Date -Format "yyyyMMdd-HHmm"
$network = "BizByte"
$bucket = "backup-sjk"
$objectName = "harian/appdb-$tgl.sql.gz"

# 1. Dump database appdb di dalam dbserver
docker exec dbserver sh -c 'mariadb-dump -uroot -p$MARIADB_ROOT_PASSWORD --single-transaction appdb | gzip > /tmp/appdb.sql.gz'

# 2. Salin file dump ke laptop
docker cp dbserver:/tmp/appdb.sql.gz .\appdb.sql.gz

# 3. Unggah file dump ke bucket Garage dengan nama bertanggal
docker run --rm --network $network -v "${PWD}:/aws" --env-file .env amazon/aws-cli --endpoint-url http://garage:3900 s3 cp appdb.sql.gz s3://$bucket/$objectName

# 4. Hapus file sementara di container dbserver dan di laptop
docker exec dbserver sh -c 'rm -f /tmp/appdb.sql.gz'
Remove-Item .\appdb.sql.gz -ErrorAction SilentlyContinue

Write-Host "Backup selesai diunggah ke s3://$bucket/$objectName"