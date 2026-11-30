<?php

namespace App\Services;

use RuntimeException;

class AdminApiException extends RuntimeException
{
    public function __construct(public readonly string $reason, int $status = 503, ?\Throwable $previous = null, public readonly ?string $detail = null)
    {
        parent::__construct($reason, $status, $previous);
    }

    /** Technical detail for staff (never shown to employers): cURL error, HTTP status + body excerpt. */
    public function technical(): string
    {
        return $this->detail ?: ($this->getPrevious() ? get_class($this->getPrevious()) . ': ' . $this->getPrevious()->getMessage() : $this->reason);
    }

    /** Message shown to the employer. */
    public function userMessage(): string
    {
        return match ($this->reason) {
            'invalid_credentials' => 'อีเมลหรือรหัสผ่านไม่ถูกต้อง',
            'password_not_set' => 'บัญชีนี้ยังไม่ได้ตั้งรหัสผ่าน กรุณาใช้ลิงก์ในอีเมลเชิญ หรือกด "ลืมรหัสผ่าน" เพื่อขอลิงก์ใหม่',
            'account_disabled' => 'บัญชีนี้ถูกปิดใช้งาน กรุณาติดต่อ The Importer 168',
            'account_locked' => 'ใส่รหัสผ่านผิดหลายครั้ง บัญชีถูกล็อกชั่วคราว 15 นาที',
            'throttled' => 'พยายามเข้าสู่ระบบบ่อยเกินไป กรุณารอสักครู่',
            'session_expired' => 'หมดเวลาการใช้งาน กรุณาเข้าสู่ระบบใหม่',
            'not_allowed' => 'บัญชีนี้ไม่มีสิทธิ์ใช้มุมมองนายจ้าง (ต้องเป็น MasterAdmin หรือมีสิทธิ์ "มุมมองนายจ้าง")',
            'company_not_selected' => 'กรุณาเลือกบริษัทที่ต้องการดูก่อน',
            'bad_report' => 'เงื่อนไขรายงานไม่ถูกต้อง กรุณาตรวจสอบแล้วลองใหม่',
            'bad_ticket' => 'ข้อมูลที่ส่งไม่ถูกต้อง (แรงงานที่เลือกไม่ใช่ของบริษัท หรือไฟล์ไม่ถูกต้อง) กรุณาตรวจสอบแล้วลองใหม่',
            'ticket_closed' => 'เรื่องนี้ปิดแล้ว ตอบกลับไม่ได้ กรุณาแจ้งเรื่องใหม่',
            'otp_invalid' => 'รหัสยืนยันไม่ถูกต้อง',
            'otp_expired' => 'รหัสยืนยันหมดอายุหรือใส่ผิดหลายครั้ง กรุณาเข้าสู่ระบบใหม่',
            'two_factor_required' => 'ผู้ดูแลระบบกำหนดให้บัญชีนี้ต้องยืนยัน 2 ขั้น ปิดเองไม่ได้',
            'not_configured', 'bad_key' => 'ระบบยังไม่ได้ตั้งค่าการเชื่อมต่อ กรุณาติดต่อผู้ดูแลระบบ',
            'not_migrated' => 'ระบบหลักยังไม่ได้รัน migration ของฟีเจอร์นี้ (php artisan migrate --force บน Admin) กรุณาติดต่อผู้ดูแลระบบ',
            'admin_outdated' => 'ระบบหลัก (Admin) ยังไม่ได้อัปเดตเป็นเวอร์ชันที่รองรับหน้านี้ กรุณาติดต่อผู้ดูแลระบบ',
            default => 'ไม่สามารถเชื่อมต่อกับระบบหลักได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง',
        };
    }
}
