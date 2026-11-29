# ระบบจองรถออนไลน์ วิทยาลัยอาชีวศึกษาอุตรดิตถ์

Laravel 12 · SQLite · Blade + Tailwind CSS 4 · Maatwebsite Excel

## ติดตั้งด้วย Docker (แนะนำสำหรับใช้งานจริง)

ดูคู่มือทีละขั้นตอนที่ [docs/DOCKER.md](docs/DOCKER.md)

```bash
cp .env.example .env              # แล้วใส่ APP_KEY ตามคู่มือ
docker compose up -d --build      # เปิดเว็บที่ http://localhost:8080
```

## ติดตั้งสำหรับพัฒนา (ไม่ใช้ Docker)

```bash
composer install
cp .env.example .env && php artisan key:generate
touch database/database.sqlite
php artisan migrate:fresh --seed
npm install && npm run build
php artisan serve        # http://127.0.0.1:8000
```

ระหว่างพัฒนา: `composer run dev` (รัน server + vite + queue + log พร้อมกัน)
ทดสอบ: `php artisan test`

## บัญชีทดสอบ

| สิทธิ์ | อีเมล | รหัสผ่าน |
|---|---|---|
| admin (เจ้าหน้าที่ยานพาหนะ) | admin@uttvc.ac.th | password123 |
| staff (บุคลากร) | staff@uttvc.ac.th | password123 |

รหัสการจองตัวอย่าง: `20251101` (อนุมัติ), `20251102`, `20251103` (รออนุมัติ), `20251104` (ไม่อนุมัติ)

## หน้าจอ

| URL | หน้า | สิทธิ์ |
|---|---|---|
| `/` | หน้าหลัก (แบนเนอร์สไลด์) | ทุกคน |
| `/status?code=...` | เช็คสถานะด้วยรหัสการจอง | ทุกคน |
| `/bookings/create` | ฟอร์มจองรถ | staff, admin |
| `/my-bookings` | ประวัติการจองของฉัน | staff, admin |
| `/admin` | ตารางรายการจอง, อนุมัติ/ไม่อนุมัติ, ลบ, ค้นหา, Export Excel | admin |
| `/admin/bookings/{id}` | มอบหมายรถ/คนขับ | admin |
| `/admin/fleet` | จัดการรถและพนักงานขับรถ | admin |

รหัสการจองสร้างอัตโนมัติรูปแบบ `ปีเดือน + ลำดับ` เช่น `20261101`
