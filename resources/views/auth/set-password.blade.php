@extends('layouts.auth')

@section('title', 'ตั้งรหัสผ่าน')

@section('content')
    <h1>ตั้งรหัสผ่าน</h1>
    <p class="hint">ตั้งรหัสผ่านสำหรับบัญชีของคุณ อย่างน้อย 8 ตัวอักษร แนะนำให้ผสมตัวอักษรและตัวเลข</p>

    <form method="POST" action="{{ route('password.set.post', $token) }}" novalidate>
        @csrf
        <div class="mb-3">
            <label for="password" class="form-label">รหัสผ่านใหม่</label>
            <div class="input-group">
                <input id="password" type="password" class="form-control @error('password') is-invalid @enderror" name="password" required autocomplete="new-password" minlength="8" autofocus>
                <button class="btn btn-soft" type="button" data-toggle-password="#password" aria-label="แสดง/ซ่อนรหัสผ่าน"><i class="mdi mdi-eye"></i></button>
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="mb-4">
            <label for="password_confirmation" class="form-label">ยืนยันรหัสผ่านใหม่</label>
            <input id="password_confirmation" type="password" class="form-control" name="password_confirmation" required autocomplete="new-password" minlength="8">
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100"><i class="mdi mdi-lock"></i> บันทึกรหัสผ่านและเข้าสู่ระบบ</button>
    </form>
@endsection
