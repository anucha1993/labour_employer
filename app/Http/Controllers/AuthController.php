<?php

namespace App\Http\Controllers;

use App\Services\AdminApi;
use App\Services\AdminApiException;
use App\Services\EmployerSession;
use Illuminate\Cache\RateLimiter;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function __construct(
        private readonly AdminApi $api,
        private readonly EmployerSession $employer,
        private readonly RateLimiter $limiter,
    ) {
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ], [
            'email.required' => 'กรุณากรอกอีเมล',
            'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง',
            'password.required' => 'กรุณากรอกรหัสผ่าน',
        ]);

        $email = strtolower(trim($data['email']));
        $throttleKey = 'login|' . $email . '|' . $request->ip();
        if ($this->limiter->tooManyAttempts($throttleKey, 8)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'พยายามเข้าสู่ระบบบ่อยเกินไป กรุณารอ ' . $this->limiter->availableIn($throttleKey) . ' วินาที']);
        }

        try {
            $result = $this->api->login($email, $data['password'], $request->ip(), $request->userAgent());
        } catch (AdminApiException $e) {
            if (in_array($e->reason, ['invalid_credentials', 'account_locked', 'account_disabled', 'password_not_set'], true)) {
                $this->limiter->hit($throttleKey, 60);
            }

            return back()->withInput($request->only('email'))->withErrors(['email' => $e->userMessage()]);
        }

        $this->limiter->clear($throttleKey);
        if (! empty($result['two_factor'])) {
            $this->employer->startOtp($result, $email);

            return redirect()->route('login.verify');
        }
        $this->employer->login($result);

        return redirect()->intended(route('dashboard'));
    }

    public function showVerify()
    {
        $otp = $this->employer->otp();
        if (! $otp) {
            return redirect()->route('login')->with('error', 'รหัสยืนยันหมดอายุ กรุณาเข้าสู่ระบบใหม่');
        }

        return view('auth.verify', ['otp' => $otp]);
    }

    public function verify(Request $request)
    {
        $otp = $this->employer->otp();
        if (! $otp) {
            return redirect()->route('login')->with('error', 'รหัสยืนยันหมดอายุ กรุณาเข้าสู่ระบบใหม่');
        }
        $data = $request->validate(['code' => ['required', 'string', 'max:10']], ['code.required' => 'กรุณากรอกรหัสยืนยัน']);
        try {
            $result = $this->api->verifyOtp($otp['challenge'], $data['code'], $request->ip(), $request->userAgent());
        } catch (AdminApiException $e) {
            if ($e->reason === 'otp_expired') {
                $this->employer->clearOtp();

                return redirect()->route('login')->with('error', $e->userMessage());
            }

            return back()->withErrors(['code' => $e->userMessage()]);
        }
        $this->employer->login($result);

        return redirect()->intended(route('dashboard'));
    }

    public function resend(Request $request)
    {
        $otp = $this->employer->otp();
        if (! $otp) {
            return redirect()->route('login');
        }
        try {
            $sent = $this->api->resendOtp($otp['challenge'], $request->ip());
        } catch (AdminApiException $e) {
            return back()->with('error', $e->userMessage());
        }

        return back()->with($sent ? 'success' : 'info', $sent ? 'ส่งรหัสใหม่ไปที่อีเมลแล้ว' : 'เพิ่งส่งรหัสไปไม่นาน กรุณารอสักครู่แล้วตรวจสอบอีเมล');
    }

    public function showStaffLogin()
    {
        return view('auth.staff-login');
    }

    /** Admin-system users (MasterAdmin / company.portal_view) enter the staff view with their admin account. */
    public function staffLogin(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'max:200'],
        ], ['email.required' => 'กรุณากรอกอีเมล', 'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง', 'password.required' => 'กรุณากรอกรหัสผ่าน']);

        $email = strtolower(trim($data['email']));
        $throttleKey = 'staff|' . $email . '|' . $request->ip();
        if ($this->limiter->tooManyAttempts($throttleKey, 8)) {
            return back()->withInput($request->only('email'))->withErrors(['email' => 'พยายามเข้าสู่ระบบบ่อยเกินไป กรุณารอ ' . $this->limiter->availableIn($throttleKey) . ' วินาที']);
        }
        try {
            $result = $this->api->staffLogin($email, $data['password'], $request->ip(), $request->userAgent());
        } catch (AdminApiException $e) {
            if (in_array($e->reason, ['invalid_credentials', 'account_disabled', 'not_allowed'], true)) {
                $this->limiter->hit($throttleKey, 60);
            }

            return back()->withInput($request->only('email'))->withErrors(['email' => $e->userMessage()])->with('api_detail', in_array($e->reason, ['unavailable', 'bad_key', 'not_configured', 'not_migrated'], true) ? $e->technical() : null);
        }
        $this->limiter->clear($throttleKey);
        $this->employer->login($result);

        return redirect()->route('companies');
    }

    public function logout()
    {
        $token = $this->employer->token();
        $this->employer->logout();
        if ($token !== '') {
            $this->api->logout($token);
        }

        return redirect()->route('login')->with('success', 'ออกจากระบบแล้ว');
    }

    public function showForgot()
    {
        return view('auth.forgot');
    }

    public function forgot(Request $request)
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']], ['email.required' => 'กรุณากรอกอีเมล', 'email.email' => 'รูปแบบอีเมลไม่ถูกต้อง']);
        try {
            $this->api->forgot(strtolower(trim($data['email'])), $request->ip());
        } catch (AdminApiException $e) {
            return back()->withInput()->withErrors(['email' => $e->userMessage()]);
        }

        return redirect()->route('login')->with('success', 'ถ้าอีเมลนี้มีบัญชีอยู่ ระบบได้ส่งลิงก์ตั้งรหัสผ่านใหม่ให้แล้ว (ใช้ได้ 2 ชั่วโมง) กรุณาตรวจสอบกล่องจดหมายและโฟลเดอร์สแปม');
    }

    /** GET /password/set/{token} — the link from the invite / reset e-mail */
    public function showSetPassword(string $token)
    {
        return view('auth.set-password', ['token' => $token]);
    }

    public function setPassword(Request $request, string $token)
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'max:200', 'confirmed'],
        ], [
            'password.required' => 'กรุณากรอกรหัสผ่าน',
            'password.min' => 'รหัสผ่านต้องมีอย่างน้อย 8 ตัวอักษร',
            'password.confirmed' => 'ยืนยันรหัสผ่านไม่ตรงกัน',
        ]);
        try {
            $result = $this->api->setPassword($token, $data['password']);
        } catch (AdminApiException $e) {
            return back()->withErrors(['password' => $e->userMessage()]);
        }
        if (! $result) {
            return redirect()->route('login')->with('error', 'ลิงก์นี้ใช้ไม่ได้แล้ว (หมดอายุหรือถูกใช้ไปแล้ว) กรุณากด "ลืมรหัสผ่าน" เพื่อขอลิงก์ใหม่');
        }

        return redirect()->route('login')->with('success', 'ตั้งรหัสผ่านสำหรับ ' . ($result['email'] ?? '') . ' เรียบร้อย เข้าสู่ระบบได้เลย');
    }
}
