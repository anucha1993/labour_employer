@extends('layouts.auth')

@section('title', 'ลืมรหัสผ่าน')

@section('content')
    <h1>ลืมรหัสผ่าน</h1>
    <p class="hint">กรอกอีเมลที่ใช้เข้าสู่ระบบ เราจะส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ให้ (ใช้ได้ 2 ชั่วโมง)</p>

    <form method="POST" action="{{ route('password.forgot.post') }}" novalidate>
        @csrf
        <div class="mb-4">
            <label for="email" class="form-label">อีเมล</label>
            <input id="email" type="email" class="form-control @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="mdi mdi-email"></i> ส่งลิงก์ตั้งรหัสผ่านใหม่</button>
    </form>
    <p class="text-center mt-4 mb-0"><a href="{{ route('login') }}" class="small"><i class="mdi mdi-arrow-left"></i> กลับไปหน้าเข้าสู่ระบบ</a></p>
@endsection
