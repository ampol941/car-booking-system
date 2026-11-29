# คู่มือติดตั้งระบบจองรถออนไลน์ด้วย Docker

ระบบจองรถออนไลน์ วิทยาลัยอาชีวศึกษาอุตรดิตถ์ รันได้ทั้งบน Windows, macOS และ Linux โดยไม่ต้องติดตั้ง PHP หรือ Node.js เพราะ Docker เตรียมทุกอย่างไว้ให้

> **ผู้ใช้ Windows:** ให้พิมพ์ทุกคำสั่งในคู่มือนี้ใน **Git Bash** เท่านั้น
> อย่าใช้ PowerShell หรือ Command Prompt เพราะบางคำสั่งใช้เครื่องหมาย `<` และ `>` ส่งไฟล์ ซึ่ง PowerShell ทำแบบนี้ไม่ได้

---

## ระบบประกอบด้วยอะไร

| ส่วน | หน้าที่ |
|---|---|
| `web` | หน้าเว็บ (nginx) รับคำขอจากผู้ใช้ทางพอร์ต **8080** |
| `app` | ตัวโปรแกรม (PHP 8.3 + Laravel 12) |
| `db-data` | ที่เก็บฐานข้อมูล (SQLite) **ข้อมูลการจองทั้งหมดอยู่ที่นี่** |
| `storage-data` | ที่เก็บไฟล์ของโปรแกรม เช่น log |

- ข้อมูลเก็บใน volume ของ Docker ปิดระบบ รีสตาร์ตเครื่อง หรืออัปเดตโค้ดแล้ว **ข้อมูลไม่หาย**
- ระบบเปิดตัวเองอัตโนมัติเมื่อเปิดเครื่อง (ถ้า Docker เปิดอยู่)

---

## 1. ติดตั้งโปรแกรมที่ต้องใช้

### Windows
1. ติดตั้ง **Git for Windows** จาก https://git-scm.com/download/win กด Next ตามค่าเริ่มต้นได้เลย จะได้โปรแกรม **Git Bash** มาด้วย
2. ติดตั้ง **Docker Desktop** จาก https://www.docker.com/products/docker-desktop/
   - ระหว่างติดตั้งให้เลือก **Use WSL 2** ถ้าโปรแกรมให้ติดตั้ง WSL เพิ่ม ให้ทำตาม แล้วรีสตาร์ตเครื่อง
3. เปิด Docker Desktop แล้วรอจนมุมล่างซ้ายขึ้นว่า **Engine running**
4. ตั้งให้ Docker Desktop เปิดเองตอนเปิดเครื่อง: Settings → General → ติ๊ก **Start Docker Desktop when you sign in**

### macOS
1. ติดตั้ง **Docker Desktop** จาก https://www.docker.com/products/docker-desktop/ (เลือกรุ่น Apple Silicon หรือ Intel ให้ตรงเครื่อง)
2. เปิด Docker Desktop แล้วรอจนขึ้น Engine running
3. ใช้โปรแกรม **Terminal** พิมพ์คำสั่ง (macOS มี git มาให้แล้ว)

### Linux (Ubuntu)
ทำตามคู่มือทางการ https://docs.docker.com/engine/install/ubuntu/ แล้วให้ผู้ใช้ปัจจุบันใช้ Docker ได้โดยไม่ต้องพิมพ์ sudo:
```bash
sudo usermod -aG docker $USER
```
จากนั้นออกจากระบบแล้วเข้าใหม่หนึ่งครั้ง

### ตรวจว่าติดตั้งสำเร็จ
เปิด Git Bash (Windows) หรือ Terminal (macOS/Linux) แล้วพิมพ์:
```bash
docker --version
docker compose version
git --version
```
ถ้าทั้งสามคำสั่งแสดงเลขเวอร์ชัน แปลว่าพร้อมแล้ว

---

## 2. ดึงโค้ดลงเครื่อง

ใช้ **git clone** เท่านั้น **อย่าดาวน์โหลดเป็นไฟล์ zip** เพราะไฟล์ใน zip อาจมีรูปแบบขึ้นบรรทัดแบบ Windows ทำให้ระบบเปิดไม่ขึ้น

```bash
cd ~
git clone https://github.com/ampol941/car-booking-system.git car-booking-system
cd car-booking-system
```
repository นี้เป็นแบบ **Private** ผู้ที่จะดึงโค้ดต้องได้รับเชิญจากเจ้าของ (ampol941) ก่อน และเมื่อ Git ถามให้ล็อกอิน ให้ใช้บัญชี GitHub ของตัวเอง

> คำสั่งในขั้นต่อ ๆ ไป **ต้องพิมพ์ในโฟลเดอร์ `car-booking-system` เสมอ**
> ถ้าเปิด Git Bash ใหม่ ให้พิมพ์ `cd ~/car-booking-system` ก่อน

---

## 3. ตั้งค่า

### 3.1 สร้างไฟล์ตั้งค่า `.env`
```bash
cp .env.example .env
```
ไฟล์ `.env` เก็บค่าเฉพาะของเครื่องนี้ รวมถึงคีย์เข้ารหัส **ห้ามส่งไฟล์นี้ให้คนอื่น และห้ามอัปโหลดขึ้น git** (ระบบตั้งให้ git ไม่สนใจไฟล์นี้ไว้แล้ว)

### 3.2 สร้างคีย์เข้ารหัส (APP_KEY)
```bash
docker compose run --rm --no-deps --entrypoint php app artisan key:generate --show
```
- ครั้งแรกคำสั่งนี้ต้อง build ระบบก่อน อาจใช้เวลา 3–10 นาที
- เมื่อเสร็จจะได้ข้อความขึ้นต้นด้วย `base64:` ให้คัดลอกทั้งบรรทัด แล้วไปวางในช่อง `APP_KEY=` ในไฟล์ `.env` (ข้อ 3.3)

### 3.3 แก้ค่าในไฟล์ `.env`
เปิดไฟล์ `.env` ด้วยโปรแกรมแก้ข้อความ เช่น Notepad, VS Code หรือคำสั่ง `notepad .env` ใน Git Bash แล้วแก้เฉพาะช่องต่อไปนี้:

| ช่อง | ใส่อะไร | ตัวอย่าง |
|---|---|---|
| `APP_KEY` | คีย์จากข้อ 3.2 **ห้ามเว้นว่าง** และห้ามเปลี่ยนหลังเปิดใช้งานแล้ว (ผู้ใช้ทุกคนจะหลุดจากระบบ) | `APP_KEY=base64:Abc123...=` |
| `APP_DEBUG` | `false` เสมอเมื่อเปิดให้คนอื่นใช้ (`true` จะแสดงรายละเอียดข้อผิดพลาดของระบบให้ทุกคนเห็น) | `APP_DEBUG=false` |
| `APP_URL` | ที่อยู่เว็บที่ผู้ใช้จะพิมพ์เข้า | `APP_URL=http://192.168.1.50:8080` |
| `APP_PORT` | พอร์ตบนเครื่องนี้ที่ใช้เปิดเว็บ ปกติใช้ `8080` ถ้าพอร์ตนี้มีโปรแกรมอื่นใช้อยู่ให้เปลี่ยน เช่น `8081` | `APP_PORT=8080` |
| `APP_NAME` | ชื่อระบบ แก้ได้ตามต้องการ (ถ้ามีช่องว่างให้ใส่ในเครื่องหมาย `"..."`) | `APP_NAME="ระบบจองรถ วษท.อุตรดิตถ์"` |

ช่องอื่น ๆ **ไม่ต้องแก้** ส่วนฐานข้อมูลและ log ระบบตั้งให้อัตโนมัติใน `compose.yaml`

> **วิธีดู IP ของเครื่อง** (สำหรับใส่ใน APP_URL)
> - Windows: พิมพ์ `ipconfig` ใน Git Bash แล้วดูบรรทัด `IPv4 Address`
> - macOS/Linux: พิมพ์ `hostname -I` หรือดูใน Settings → Network

---

## 4. เปิดระบบ

```bash
docker compose up -d --build
```
รอจนเห็น `Container car-booking-web-1  Started` แล้วตรวจสถานะด้วยคำสั่ง:
```bash
docker compose ps
```
ถ้าทั้ง `app` และ `web` ขึ้นว่า **(healthy)** แปลว่าระบบพร้อมใช้งานแล้ว (ครั้งแรกอาจต้องรอประมาณ 30 วินาที)

### เปิดหน้าเว็บ
- **ที่เครื่องนี้:** http://localhost:8080
- **จากเครื่องอื่นในเครือข่ายเดียวกัน:** `http://<IP ของเครื่องนี้>:8080` เช่น http://192.168.1.50:8080
- ถ้าเปลี่ยน `APP_PORT` ให้เปลี่ยนเลข 8080 เป็นเลขที่ตั้งไว้

### เปิดครั้งแรก: ฐานข้อมูลยังว่าง
ตอนเปิดครั้งแรก ระบบจะสร้างตารางให้ แต่**ยังไม่มีบัญชีผู้ใช้หรือข้อมูลใด ๆ** เลือกทำอย่างใดอย่างหนึ่ง:

- **มีข้อมูลจากเครื่องเดิม:** ทำตามข้อ 5
- **เริ่มใหม่ทั้งหมด:** สร้างบัญชีผู้ดูแลระบบ (admin) ด้วยคำสั่งด้านล่าง แล้วแก้ อีเมล / รหัสผ่าน / ชื่อ ให้เป็นของจริงก่อนกด Enter
  ```bash
  docker compose exec -T app php artisan tinker --execute="App\Models\User::create(['name'=>'เจ้าหน้าที่งานพัสดุ','email'=>'admin@uttvc.ac.th','password'=>'ตั้งรหัสผ่านที่นี่','role'=>'admin','department'=>'หน่วยเบิกงานพัสดุ']);"
  ```
  - รหัสผ่านจะถูกเข้ารหัสก่อนเก็บลงฐานข้อมูลโดยอัตโนมัติ
  - ถ้าจะสร้างบัญชีบุคลากรทั่วไป ใช้คำสั่งเดียวกัน แต่เปลี่ยน `'role'=>'admin'` เป็น `'role'=>'staff'`
  - ระบบยังไม่มีหน้าสมัครสมาชิก บัญชีทุกบัญชีจึงต้องสร้างด้วยคำสั่งนี้

  จากนั้นเข้าสู่ระบบด้วยบัญชี admin ที่สร้าง แล้วเพิ่มข้อมูลรถและพนักงานขับรถที่เมนู **ข้อมูลยานพาหนะ**

---

## 5. นำข้อมูลเดิมเข้า

ระบบนี้เก็บข้อมูลทั้งหมด (ผู้ใช้ รถ คนขับ และคำขอทั้งหมด) ไว้ใน**ไฟล์เดียว** ชื่อ `database.sqlite` ระบบยังไม่มีไฟล์อัปโหลด จึงไม่ต้องย้ายไฟล์อื่น

1. หาไฟล์ฐานข้อมูลเดิม:
   - ถ้าเครื่องเดิมรันแบบไม่ใช้ Docker ไฟล์อยู่ที่ `database/database.sqlite`
   - ถ้าเครื่องเดิมใช้ Docker ให้สำรองข้อมูลออกมาตามข้อ 6.6
2. สร้างโฟลเดอร์ `backups` ด้วยคำสั่ง `mkdir -p backups` แล้วคัดลอกไฟล์มาไว้ในโฟลเดอร์นั้น เช่น `backups/database.sqlite`
3. เปิดระบบให้ทำงานอยู่ก่อน (ข้อ 4) แล้วสั่ง:
   ```bash
   docker compose exec -T app db-import < backups/database.sqlite
   ```
4. ถ้าสำเร็จจะขึ้นข้อความประมาณนี้:
   ```
   นำเข้าข้อมูลเรียบร้อย:
     ผู้ใช้ 2 บัญชี, รถ 7 คัน, คำขอ 8 รายการ
   ```

**สิ่งที่คำสั่งนี้ทำให้อัตโนมัติ**
- ตรวจว่าไฟล์เป็นฐานข้อมูลจริงและไม่เสียหาย ถ้าใส่ไฟล์ผิด ระบบจะปฏิเสธและข้อมูลเดิมไม่ถูกแตะ
- เก็บสำรองฐานข้อมูลที่มีอยู่ก่อนนำเข้าไว้ที่ `/data/before-import-<วันเวลา>.sqlite` ใน volume
- ปรับโครงสร้างตารางให้ตรงกับโค้ดเวอร์ชันปัจจุบัน

> ⚠️ การนำเข้า**แทนที่**ข้อมูลทั้งหมดในระบบ Docker ปัจจุบัน ไม่ได้รวมข้อมูลสองชุดเข้าด้วยกัน

---

## 6. คำสั่งที่ใช้บ่อย

ทุกคำสั่งต้องพิมพ์ในโฟลเดอร์โปรเจกต์ (`cd ~/car-booking-system`)

### 6.1 ดูสถานะ
```bash
docker compose ps
```
ปกติต้องเห็นทั้ง `app` และ `web` เป็น `Up ... (healthy)`

### 6.2 ดู log (เมื่อมีปัญหา)
```bash
docker compose logs --tail=100 app      # log ของโปรแกรม (ข้อผิดพลาดของระบบดูที่นี่)
docker compose logs --tail=100 web      # log การเข้าเว็บ
docker compose logs -f                  # ดูต่อเนื่องแบบสด กด Ctrl+C เพื่อออก
```

### 6.3 ปิดระบบ
```bash
docker compose stop
```
ระบบหยุดทำงาน ข้อมูลยังอยู่ และระบบจะไม่เปิดเองเมื่อเปิดเครื่องใหม่ จนกว่าจะสั่งเปิด

### 6.4 เปิดระบบอีกครั้ง
```bash
docker compose up -d
```

### 6.5 อัปเดตโค้ดเป็นเวอร์ชันใหม่
```bash
mkdir -p backups
docker compose exec -T app db-backup > backups/before-update-$(date +%Y%m%d-%H%M).sqlite   # สำรองก่อน
git pull
docker compose up -d --build
```
ระบบจะ build ใหม่และปรับโครงสร้างฐานข้อมูลให้อัตโนมัติ ข้อมูลเดิมไม่หาย

### 6.6 สำรองข้อมูล
```bash
mkdir -p backups
docker compose exec -T app db-backup > backups/car-booking-$(date +%Y%m%d-%H%M).sqlite
```
- จะได้ไฟล์ เช่น `backups/car-booking-20261129-1830.sqlite`
- สำรองระหว่างระบบเปิดใช้งานอยู่ได้
- **ควรคัดลอกไฟล์สำรองไปเก็บที่อื่นด้วย** เช่น Google Drive หรือ Flash Drive
- โฟลเดอร์ `backups/` ถูกตั้งให้ git ไม่สนใจแล้ว ไฟล์สำรองจะไม่หลุดขึ้น repository

### 6.7 กู้คืนข้อมูลจากไฟล์สำรอง
```bash
docker compose exec -T app db-import < backups/car-booking-20261129-1830.sqlite
```
เปลี่ยนชื่อไฟล์ให้ตรงกับไฟล์สำรองที่ต้องการ

### ⚠️ คำสั่งที่ห้ามใช้ (ข้อมูลหายถาวร)
| คำสั่ง | ผล |
|---|---|
| `docker compose down -v` | ลบ volume = **ลบฐานข้อมูลทั้งหมด** |
| `docker volume rm car-booking_db-data` | ลบฐานข้อมูลทั้งหมด |
| `docker system prune --volumes` | ลบทุกอย่างที่ไม่ได้ใช้ รวมถึงข้อมูล |

ถ้าจำเป็นต้องใช้คำสั่งเหล่านี้จริง **ต้องสำรองข้อมูลก่อน (ข้อ 6.6) ทุกครั้ง**
ส่วน `docker compose down` (ไม่มี `-v`) ใช้ได้ปกติ ข้อมูลไม่หาย

---

## 7. ปัญหาที่พบบ่อยและวิธีแก้

| อาการ | สาเหตุ / วิธีแก้ |
|---|---|
| `Cannot connect to the Docker daemon` หรือ `error during connect ... dockerDesktopLinuxEngine` | Docker Desktop ยังไม่เปิด ให้เปิดโปรแกรมแล้วรอจนขึ้น Engine running |
| `env file ... .env not found` | ยังไม่ได้ทำข้อ 3.1 `cp .env.example .env` |
| `docker compose ps` เห็น `app` ขึ้น `Restarting` | ดู `docker compose logs app` ถ้าเห็น `ยังไม่ได้ตั้ง APP_KEY` ให้ทำข้อ 3.2–3.3 แล้วสั่ง `docker compose up -d` |
| `Bind for 0.0.0.0:8080 failed: port is already allocated` | มีโปรแกรมอื่นใช้พอร์ต 8080 อยู่ ให้เปลี่ยน `APP_PORT=8081` ใน `.env` แล้วสั่ง `docker compose up -d` จากนั้นเปิดเว็บที่ http://localhost:8081 |
| `exec /usr/local/bin/app-entrypoint: no such file or directory` | ไฟล์มีรูปแบบขึ้นบรรทัดแบบ Windows (CRLF) มักเกิดจากดาวน์โหลดแบบ zip ให้ลบโฟลเดอร์แล้วดึงโค้ดใหม่ด้วย `git clone` (ข้อ 2) และสั่ง `docker compose up -d --build` |
| `The '<' operator is reserved for future use` | กำลังใช้ PowerShell ให้เปิด **Git Bash** แล้วพิมพ์คำสั่งใหม่ |
| `the input device is not a TTY` | ลืมใส่ `-T` ในคำสั่ง `docker compose exec -T ...` ให้พิมพ์ตามคู่มือทุกตัวอักษร |
| `ERROR: ไม่ได้รับข้อมูล` ตอนนำเข้า | ลืมใส่ `< ชื่อไฟล์` หรือชื่อไฟล์ผิด ให้ตรวจด้วยคำสั่ง `ls backups/` |
| เครื่องนี้เปิดเว็บได้ แต่เครื่องอื่นเปิดไม่ได้ | Firewall บล็อกพอร์ตอยู่ บน Windows ให้อนุญาตพอร์ต 8080 ใน Windows Defender Firewall บน Ubuntu ให้สั่ง `sudo ufw allow 8080/tcp` และตรวจว่าทั้งสองเครื่องอยู่ในเครือข่ายเดียวกัน |
| หน้าเว็บขึ้น `419 Page Expired` | หน้าเว็บเปิดค้างไว้นานจนเซสชันหมดอายุ ให้กดรีเฟรชแล้วทำรายการใหม่ |
| หน้าเว็บยังเป็นแบบเก่าหลังอัปเดต | ลืมใส่ `--build` ให้สั่ง `docker compose up -d --build` แล้วกด Ctrl+F5 ในเบราว์เซอร์ |
| Linux: `permission denied ... docker.sock` | ยังไม่ได้ทำ `sudo usermod -aG docker $USER` หรือยังไม่ได้ออกจากระบบแล้วเข้าใหม่ |
| ตอน build ขึ้น `failed to resolve` หรือ `TLS handshake timeout` | อินเทอร์เน็ตมีปัญหาตอนดาวน์โหลด ให้ตรวจการเชื่อมต่อแล้วสั่งใหม่ |
| ลืมรหัสผ่าน admin | ตั้งรหัสใหม่ด้วยคำสั่งด้านล่าง (แก้อีเมลและรหัสก่อนกด Enter) |

**คำสั่งตั้งรหัสผ่านใหม่**
```bash
docker compose exec -T app php artisan tinker --execute="App\Models\User::where('email','admin@uttvc.ac.th')->first()->update(['password'=>'รหัสผ่านใหม่']);"
```

---

## ภาคผนวก: ไฟล์ที่เกี่ยวกับ Docker

| ไฟล์ | หน้าที่ |
|---|---|
| `Dockerfile` | สูตรสร้าง image แบบ multi-stage: ติดตั้งแพ็กเกจ PHP → build หน้าเว็บด้วย Node → image สำหรับรัน (`app`) และ nginx (`web`) |
| `compose.yaml` | กำหนดบริการ `app` และ `web`, volume และพอร์ต |
| `.env.example` | ตัวอย่างไฟล์ตั้งค่า ใช้คัดลอกเป็น `.env` |
| `.dockerignore` | ไฟล์ที่ไม่ส่งเข้า image เช่น `.env`, ฐานข้อมูล, ไฟล์สำรอง |
| `docker/entrypoint.sh` | ทำงานทุกครั้งที่ `app` เริ่ม: ตรวจ APP_KEY, สร้างไฟล์ฐานข้อมูลถ้ายังไม่มี, ปรับโครงสร้างตาราง |
| `docker/bin/db-backup`, `docker/bin/db-import` | คำสั่งสำรองและนำเข้าฐานข้อมูล |
| `docker/nginx/default.conf` | ค่าตั้ง nginx |
| `docker/php/` | ค่าตั้ง PHP และ PHP-FPM |

**รายละเอียดทางเทคนิค**
- `app` รันด้วยผู้ใช้ `www-data` และ `web` รันด้วยผู้ใช้ `nginx` ทั้งสองไม่ใช่ root
- ฐานข้อมูล SQLite อยู่ที่ `/data/database.sqlite` ใน volume `car-booking_db-data`
- `app` มี healthcheck (PHP-FPM ping) และ `web` จะรอจน `app` พร้อมก่อนเริ่ม ทั้งสองบริการตั้ง `restart: unless-stopped`
- เวลาในระบบตั้งเป็น Asia/Bangkok
