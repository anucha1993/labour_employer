@extends('layouts.auth')

@section('title', 'เข้าสู่ระบบ')

@section('content')
    <span class="auth-badge"><i class="mdi mdi-domain"></i> สำหรับนายจ้าง / บริษัท</span>
    <h1>เข้าสู่ระบบนายจ้าง</h1>
    <p class="hint">ใช้อีเมลและรหัสผ่านที่ได้รับจาก The Importer 168</p>

    @foreach (['error' => 'alert-danger', 'success' => 'alert-success', 'info' => 'alert-info'] as $k => $cls)
        @if (session($k))<div class="alert {{ $cls }}" role="alert"><i class="mdi mdi-information"></i><div>{{ session($k) }}</div></div>@endif
    @endforeach

    <form method="POST" action="{{ route('login.post') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">อีเมล</label>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus placeholder="name@company.com">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-3">
            <label for="password" class="form-label">รหัสผ่าน</label>
            <div class="input-group">
                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password" placeholder="••••••••">
                <button class="btn btn-soft" type="button" data-toggle-password="#password" aria-label="แสดง/ซ่อนรหัสผ่าน"><i class="mdi mdi-eye"></i></button>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="d-flex justify-content-end mb-4"><a href="{{ route('password.forgot') }}" class="small">ลืมรหัสผ่าน?</a></div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="mdi mdi-login"></i> เข้าสู่ระบบ</button>
    </form>

    <p class="text-3 small text-center mt-4 mb-0">ยังไม่มีบัญชี? ติดต่อ The Importer 168 เพื่อขอเปิดบัญชีให้บริษัทของคุณ</p>
    <p class="text-3 small text-center mt-2 mb-0"><a href="{{ route('staff.login') }}" class="text-3"><i class="mdi mdi-account-key"></i> เจ้าหน้าที่ The Importer 168 เข้าที่นี่</a></p>
@endsection
