<?php

namespace App\Services;

use RuntimeException;

class AdminApiException extends RuntimeException
{
    public function __construct(public readonly string $reason, int $status = 503, ?\Throwable $previous = null)
    {
        parent::__construct($reason, $status, $previous);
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
            'not_configured', 'bad_key' => 'ระบบยังไม่ได้ตั้งค่าการเชื่อมต่อ กรุณาติดต่อผู้ดูแลระบบ',
            default => 'ไม่สามารถเชื่อมต่อกับระบบหลักได้ในขณะนี้ กรุณาลองใหม่อีกครั้ง',
        };
    }
}
