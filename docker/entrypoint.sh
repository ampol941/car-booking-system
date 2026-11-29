#!/bin/sh
# เตรียมระบบก่อนเริ่ม PHP-FPM: ตรวจค่าตั้ง, สร้างไฟล์ฐานข้อมูล, migrate, cache config
set -e
cd /var/www/html

if [ -z "${APP_KEY:-}" ]; then
    echo "[car-booking] ERROR: ยังไม่ได้ตั้ง APP_KEY ในไฟล์ .env — ดูคู่มือ docs/DOCKER.md ขั้นตอน 'ตั้งค่า'" >&2
    exit 1
fi

# โฟลเดอร์ใน storage (volume ใหม่หรือเก่าก็ต้องมีครบ)
mkdir -p storage/app/public storage/app/private storage/framework/cache/data \
         storage/framework/sessions storage/framework/views storage/logs

DB_FILE="${DB_DATABASE:-/data/database.sqlite}"
if [ ! -s "$DB_FILE" ]; then
    echo "[car-booking] ยังไม่มีฐานข้อมูล สร้างไฟล์ใหม่ที่ $DB_FILE"
    : > "$DB_FILE"
fi

# สร้าง/อัปเดตตาราง (ไม่ลบข้อมูลเดิม และไม่ใส่ข้อมูลตัวอย่าง)
php artisan migrate --force --no-interaction

# cache ค่าตั้ง เส้นทาง และ view เพื่อความเร็ว
php artisan optimize --no-interaction >/dev/null

echo "[car-booking] พร้อมใช้งาน"
exec "$@"
