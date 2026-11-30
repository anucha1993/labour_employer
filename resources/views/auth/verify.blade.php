@extends('layouts.auth')

@section('title', 'ยืนยันตัวตน')

@section('content')
    <span class="auth-badge"><i class="mdi mdi-lock"></i> ยืนยันตัวตน 2 ขั้น</span>
    <h1>กรอกรหัสจากอีเมล</h1>
    <p class="hint">เราส่งรหัส 6 หลักไปที่ <b>{{ $otp['hint'] }}</b> รหัสใช้ได้ 10 นาที</p>

    @foreach (['error' => 'alert-danger', 'success' => 'alert-success', 'info' => 'alert-info'] as $k => $cls)
        @if (session($k))<div class="alert {{ $cls }}" role="alert"><i class="mdi mdi-information"></i><div>{{ session($k) }}</div></div>@endif
    @endforeach

    <form method="POST" action="{{ route('login.verify.post') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="code" class="form-label">รหัสยืนยัน</label>
            <input id="code" type="text" inputmode="numeric" pattern="[0-9]*" maxlength="6" class="form-control form-control-lg text-center @error('code') is-invalid @enderror" name="code" required autocomplete="one-time-code" autofocus style="letter-spacing:.4em;font-size:1.6rem">
            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="mdi mdi-check"></i> ยืนยันและเข้าสู่ระบบ</button>
    </form>
    <form method="POST" action="{{ route('login.resend') }}" class="text-center mt-3">@csrf<button type="submit" class="btn btn-link btn-sm">ไม่ได้รับอีเมล? ส่งรหัสใหม่</button></form>
    <p class="text-center mb-0"><a href="{{ route('login') }}" class="small text-3"><i class="mdi mdi-arrow-left"></i> ยกเลิก กลับไปหน้าเข้าสู่ระบบ</a></p>
@endsection
