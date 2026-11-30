# Importer 168 – Employer portal (customer.importer168.com)

เว็บสำหรับ **นายจ้าง** เข้าดูข้อมูลแรงงานต่างด้าวของบริษัทตัวเอง (เน้นเดสก์ท็อป) แยกจาก portal แรงงาน (`labour_portal`, มือถือ)
และระบบ Admin (`labour_tip`, admin.importer168.com) ซึ่งเป็นระบบหลัก

- **ไม่มีฐานข้อมูลของตัวเอง** ทุกอย่างอ่านจาก Admin ผ่าน `/api/portal/employer/*` (session/cache เป็นไฟล์)
- บัญชีนายจ้างสร้างและจัดการได้เฉพาะในระบบ Admin (เมนู บริษัท → บัญชีนายจ้าง) ที่นี่ทำได้แค่ login, ลืมรหัสผ่าน, ตั้งรหัสผ่านจากลิงก์ในอีเมล, เปลี่ยนรหัสผ่านตัวเอง
- Login = อีเมล + รหัสผ่าน; ล็อกชั่วคราว 15 นาทีเมื่อผิด 5 ครั้ง (ฝั่ง Admin) + throttle ฝั่งนี้; token หมดอายุ 12 ชม.
- ทุกการดู/ดาวน์โหลดถูกบันทึกที่ Admin (`employer_access_logs`) และแสดงในหน้า บัญชีนายจ้าง

## หน้า
| URL | หน้า |
|---|---|
| `/login`, `/password/forgot`, `/password/set/{token}` | เข้าสู่ระบบ, ลืมรหัสผ่าน, ตั้งรหัสผ่านจากลิงก์เชิญ/รีเซ็ต |
| `/` | ภาพรวม: กำลังทำงาน, ใกล้หมดอายุแยกประเภท (ตาม threshold ที่ Admin ตั้ง), เลยกำหนด, กราฟงานต่ออายุ 6 เดือน (Chart.js) |
| `/workers` | รายชื่อ: ค้นหา, แท็บสถานะ (พร้อมจำนวน), แผง "ขั้นสูง": สัญชาติ เพศ ช่วงวันที่ของฟิลด์ใดก็ได้ เอกสารใกล้หมด (ทุกประเภท/รายประเภท + ภายใน) หมดแล้ว เรียง จำนวนต่อหน้า; ชิปสรุปตัวกรอง และปุ่ม Excel/PDF จากเงื่อนไขเดียวกัน (ส่ง spec ไปตัวสร้างรายงาน) |
| `POST /workers/{id}/zip` | ติ๊กไฟล์ในหน้าแรงงานแล้วดาวน์โหลดรวมเป็น zip (Admin stream ผ่านลิงก์ signed 15 นาที) |
| `/workers/{id}` | รายละเอียด: การ์ดพาสปอร์ต/วีซ่า/ใบอนุญาต/90 วัน + ไฟล์เอกสาร (`/workers/{id}/documents/{key}` redirect ไปลิงก์ signed 15 นาทีบนโดเมน Admin) |
| `/login/verify`, `POST /login/resend` | ขั้นที่ 2 ของการเข้าสู่ระบบ (รหัส OTP ทางอีเมล) เมื่อบัญชีเปิดยืนยัน 2 ขั้น |
| `/reports`, `POST /reports/count`, `POST /reports` | ตัวสร้างรายงาน: ปุ่ม preset 6 แบบเติมฟอร์ม, กรองสถานะ/เพศ/สัญชาติ/ช่วงวันที่ของฟิลด์ใดก็ได้/เอกสารใกล้หมด+ภายใน/หมดแล้ว/คำค้น, เลือกคอลัมน์ (32 คอลัมน์), เรียง, นับจำนวนแถวสดก่อนออก, Excel/PDF (ไฟล์มาจาก Admin ผ่านลิงก์ signed 15 นาที) |
| `/documents`, `/documents/{id}`, `/documents/search`, `POST /documents/zip` | **คลังเอกสาร**: โฟลเดอร์ต่อแรงงาน (คลิกโฟลเดอร์ = เปิดรายการไฟล์ของคนนั้นทันที การ์ดไฟล์แสดงภาพย่อ (รูป = ตรง ๆ, PDF = หน้าแรกวาดด้วย pdf.js 3.11.174 ที่วางไว้ใน `public/vendor/pdfjs/` ผ่าน `preview_url` ที่ Admin เซ็นมาให้ใน profile ต้องมี CORS จาก Admin ซึ่ง Admin ใส่ `Access-Control-Allow-Origin` = `EMPLOYER_PORTAL_URL` ให้แล้ว) คลิกไฟล์ = ดูตัวอย่าง PDF/รูปในแผงด้านขวา มีปุ่มไปหน้าข้อมูลแรงงานแยก) (รูป/ชื่อ/พาสปอร์ต/จำนวนไฟล์) สลับตาราง-รายการ ค้นหาโฟลเดอร์ แท็บสถานะ เฉพาะที่มีไฟล์ เรียงชื่อ/จำนวนไฟล์; สถิติไฟล์ทั้งบริษัท + ชิปประเภทเอกสาร; ค้นหาไฟล์ทั้งบริษัท (ชื่อเอกสาร/ชื่อไฟล์/ชื่อคน/พาสปอร์ต, กรองประเภท); ติ๊กเลือกหลายโฟลเดอร์หรือหลายไฟล์แล้วดาวน์โหลด zip เดียว (Admin stream ผ่านลิงก์ signed 15 นาที, จำกัด 500 ไฟล์/1 GB) |
| `/tickets`, `/tickets/create`, `/tickets/{id}`, `POST /tickets/{id}/reply`, `POST /tickets/{id}/close` | **แจ้งเรื่อง (Ticket)**: ขอแก้ไขข้อมูลแรงงาน / แจ้งข้อมูลผิด / เอกสาร / ปัญหาการใช้งาน / อื่น ๆ เลือกแรงงานที่เกี่ยวข้อง ความเร่งด่วน แนบไฟล์ได้ 3 ไฟล์ (10 MB) ติดตามสถานะและสนทนากับเจ้าหน้าที่ในเรื่องเดียวกัน ปิดเรื่องเองได้ ข้อมูลทั้งหมดอยู่ที่ Admin (`employer_tickets*`) เจ้าหน้าที่ตอบที่เมนู "เรื่องแจ้งจากนายจ้าง" ของ Admin; ปุ่ม "แจ้งแก้ไขข้อมูล" ในหน้าแรงงานเปิดฟอร์มพร้อมเลือกคนนั้นไว้ |
| `/account` | แก้ชื่อ, เปิด/ปิดยืนยัน 2 ขั้น (ต้องใส่รหัสผ่าน), เปลี่ยนรหัสผ่าน (เจ้าหน้าที่เห็นแบบอ่านอย่างเดียว) |
| `/staff/login`, `/companies`, `POST /companies/{id}` | **มุมมองเจ้าหน้าที่**: MasterAdmin (หรือสิทธิ์ `company.portal_view`) ของระบบ Admin เข้าด้วยบัญชี Admin แล้วเลือก/สลับบริษัทที่ต้องการดู แถบส้ม "มุมมองเจ้าหน้าที่" + เมนู "เปลี่ยนบริษัท" ทุกการดูบันทึกในชื่อเจ้าหน้าที่ |

## โครง
`app/Services/AdminApi.php` (ตัวเรียก API: X-Portal-Key + X-Employer-Token + X-Client-Ip, retry เฉพาะ network/5xx),
`AdminApiException.php` (รหัส → ข้อความไทย), `EmployerSession.php` (token/user/company ใน session),
middleware `employer` / `employer.guest` (`bootstrap/app.php`), `app/Http/Controllers/{AuthController,PortalController}.php`,
views ใน `resources/views` ใช้ดีไซน์เดียวกับ Admin (`public/css/labour.css`, `js/labour.js`, bootstrap, mdi คัดลอกมาจาก labour_tip) + `public/css/employer.css`

## ตั้งค่า
```
ADMIN_API_URL=https://admin.importer168.com
ADMIN_API_KEY=   # ต้องเท่ากับ PORTAL_API_KEY ใน .env ของ Admin
SESSION_DRIVER=file  CACHE_STORE=file  QUEUE_CONNECTION=sync
```
ฝั่ง Admin ตั้ง `EMPLOYER_PORTAL_URL=https://customer.importer168.com` (ลิงก์ในอีเมลเชิญ) และรัน migration `2026_11_30_000001_create_company_users_tables`

## ทดสอบ
`php artisan test` (API ของ Admin ถูก fake ด้วย `Http::fake`) · ทดสอบจริงบนเครื่อง: Admin `php artisan serve --port=8765`, ที่นี่ `php artisan serve --port=8767` โดย `ADMIN_API_URL=http://127.0.0.1:8765`
