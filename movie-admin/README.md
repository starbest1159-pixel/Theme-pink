# Movie Admin — ระบบหลังบ้านเว็บหนัง (Laravel 12)

รวมจุดเด่นจาก 6 โปรเจกต์เดิมให้เป็นระบบเดียว ใช้ Laravel 12 + Bootstrap 5 (โหลดผ่าน CDN ไม่ต้อง build ด้วย npm)

## ติดตั้ง (XAMPP / MySQL)

```bash
composer install
cp .env.example .env          # แก้ DB_* ให้ตรงกับเครื่อง (สร้างฐานข้อมูล movie_admin ไว้ก่อน)
php artisan key:generate
php artisan migrate --seed    # สร้างตาราง + แอดมินเริ่มต้น + หมวดหมู่ (+ ข้อมูลตัวอย่างเมื่อ APP_ENV=local)
php artisan storage:link      # ให้เปิดรูปโปสเตอร์ที่อัปโหลดได้
php artisan serve
```

เข้าที่ http://localhost:8000 → ล็อกอินด้วย `ADMIN_SEED_EMAIL` / `ADMIN_SEED_PASSWORD` ใน `.env`
**เปลี่ยนรหัสผ่านทันที** ที่เมนูมุมขวาบน → โปรไฟล์และรหัสผ่าน

ต้องใช้ PHP 8.2+ และ Composer

## ฟีเจอร์ และที่มาจากโปรเจกต์เดิม

| ฟีเจอร์ | ที่มา |
|---|---|
| จัดการหนัง (เพิ่ม/แก้ไข/ลบ, อัปโหลดโปสเตอร์, ค้นหา, กรอง, แบ่งหน้า, ส่งออก CSV) | productControllerModelView, prd_ci / Codeigniter_product_management (`img`), myshop (`tbl_product`) |
| หมวดหมู่หนัง | CI `imgtype`, myshop `tbl_type` |
| สมาชิก (ระงับบัญชี, ประวัติสั่งซื้อ) | CI `userdetail`, myshop member |
| คำสั่งซื้อ/เช่าหนัง + เปลี่ยนสถานะ | CI `booksdetail` (booking), myshop order |
| บัญชีธนาคารรับชำระ | myshop `add_bank / list_bank` |
| ข่าวและประกาศ | myshop `add_news / list_news` |
| ผู้ดูแลระบบ + รีเซ็ตรหัสผ่าน + บทบาท | laravel12crudAdmin, CI `tb_admin`, myshop `tbl_admin` |
| ล็อกอิน/ล็อกเอาต์ | myshop `access.php` (session guard) — ของเดิมใน Laravel/CI ไม่มีล็อกอิน |
| แดชบอร์ด: ตัวเลขสรุป, 10 อันดับยอดดู, กราฟรายได้, สัดส่วนหมวดหมู่ | CI `topten`, `line_chart`, std-management dashboard (group by) |
| ตรวจค่าซ้ำแบบ AJAX | std-management `check_student_duplicate.php` |
| ยืนยันก่อนลบด้วย SweetAlert | laravel12crudAdmin, productControllerModelView |
| บันทึกกิจกรรม (ใครเพิ่ม/แก้/ลบอะไร) | ใหม่ |

## บทบาท
- `super_admin` — ทุกเมนู รวมถึงผู้ดูแลระบบและบันทึกกิจกรรม
- `editor` — จัดการหนัง หมวดหมู่ ข่าว สมาชิก คำสั่งซื้อ ธนาคาร

## สิ่งที่แก้จากโค้ดเดิม (เรื่องความปลอดภัย)
- รหัสผ่านทั้งหมดเก็บแบบ bcrypt (ของเดิม CI/myshop เป็น plain text/md5, ความยาวคอลัมน์ 20–50 ตัวอักษรเก็บ hash ไม่ได้)
- ทุกหน้าต้องล็อกอิน (ของ laravel12crudAdmin และ CI เดิมเปิดให้ใครก็เข้าได้)
- ลบด้วย POST/DELETE + CSRF แทนลิงก์ GET (`del_product.php?id=` ของ myshop)
- ใช้ Eloquent/Query Builder (ไม่ต่อสตริง SQL), ตรวจชนิดและขนาดไฟล์ที่อัปโหลด, `strip_tags` ข้อความที่กรอก
- ลบหนังแบบ soft delete, ลบสมาชิกที่เคยชำระเงินไม่ได้ (ให้ระงับแทน)

## โครงสร้าง
```
app/Http/Controllers   AuthController, DashboardController, Movie/Genre/Member/Order/Bank/News/AdminUser/ActivityLog ...
app/Models             Movie, Genre, Member, Order, Bank, News, ActivityLog, User (+ Concerns: HasUniqueSlug, Loggable)
database/migrations    ตารางทั้งหมด     database/seeders  ข้อมูลเริ่มต้น/ตัวอย่าง
resources/views        layouts/admin + หน้าของแต่ละโมดูล
public/css/admin.css, public/js/admin.js
```

## ต่อยอด
เพิ่มหน้าบ้านให้อ่านจากตาราง `movies` (สถานะ `published`) และบวก `views` เมื่อมีคนเปิดดู
