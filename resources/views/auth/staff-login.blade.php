@extends('layouts.auth')

@section('title', 'เจ้าหน้าที่เข้าสู่ระบบ')

@section('content')
    <span class="auth-badge auth-badge-staff"><i class="mdi mdi-account-key"></i> สำหรับเจ้าหน้าที่ The Importer 168</span>
    <h1>มุมมองนายจ้าง (เจ้าหน้าที่)</h1>
    <p class="hint">ใช้อีเมลและรหัสผ่านของบัญชีระบบ Admin (MasterAdmin หรือผู้ที่ได้รับสิทธิ์ "มุมมองนายจ้าง") แล้วเลือกบริษัทที่ต้องการดู</p>

    @foreach (['error' => 'alert-danger', 'success' => 'alert-success', 'info' => 'alert-info'] as $k => $cls)
        @if (session($k))<div class="alert {{ $cls }}" role="alert"><i class="mdi mdi-information"></i><div>{{ session($k) }}</div></div>@endif
    @endforeach

    <form method="POST" action="{{ route('staff.login.post') }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="email" class="form-label">อีเมลบัญชี Admin</label>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if (session('api_detail'))<div class="form-text text-danger" style="word-break:break-all"><i class="mdi mdi-bug"></i> รายละเอียด (เฉพาะเจ้าหน้าที่): {{ session('api_detail') }}</div>@endif
        </div>
        <div class="mb-4">
            <label for="password" class="form-label">รหัสผ่าน</label>
            <div class="input-group">
                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
                <button class="btn btn-soft" type="button" data-toggle-password="#password" aria-label="แสดง/ซ่อนรหัสผ่าน"><i class="mdi mdi-eye"></i></button>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="mdi mdi-login"></i> เข้าสู่ระบบในฐานะเจ้าหน้าที่</button>
    </form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}" class="small"><i class="mdi mdi-arrow-left"></i> นายจ้างเข้าสู่ระบบที่นี่</a></p>
@endsection
