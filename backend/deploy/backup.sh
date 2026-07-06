#!/bin/sh
# بکاپ شبانه — PostgreSQL + MinIO → دیسک محلی/سرور دوم داخل ایران
# crontab: 30 2 * * * /opt/carepath/deploy/backup.sh
set -e
STAMP=$(date +%Y%m%d_%H%M)
DEST=/var/backups/carepath
mkdir -p "$DEST"

docker compose exec -T postgres pg_dump -U carepath carepath | gzip > "$DEST/db_$STAMP.sql.gz"

# MinIO: mirror باکت (نیاز به mc client)
mc mirror --overwrite local-minio/carepath "$DEST/minio_$STAMP" || true

# نگهداری ۱۴ روز
find "$DEST" -name "db_*.sql.gz" -mtime +14 -delete
echo "backup done: $STAMP"
