@extends('layouts.app')

@section('title', 'บัญชีของฉัน')

@section('content')
    @php $u = $me['user']; $c = $me['company'] ?? []; $inlineErrors = true; @endphp
    <div class="page-header"><div><h1>บัญชีของฉัน</h1><p class="lead-sm">ข้อมูลบัญชี การยืนยันตัวตน และรหัสผ่าน</p></div></div>
    @if ($errors->any())<div class="alert alert-danger"><i class="mdi mdi-alert-circle"></i><div>{{ $errors->first() }}</div></div>@endif
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-account-circle text-primary"></i> ข้อมูลบัญชี</h5></div>
                <div class="card-body">
                    @if ($isStaff)
                        <div class="alert alert-info mb-3"><i class="mdi mdi-information"></i><div>คุณเข้าใช้ด้วยบัญชีเจ้าหน้าที่ The Importer 168 ชื่อ รหัสผ่าน และสิทธิ์จัดการที่ระบบ Admin</div></div>
                        @foreach ([['ชื่อ', $u['name']], ['อีเมล', $u['email']], ['บทบาท', $u['role_label']], ['บริษัทที่กำลังดู', $c['name'] ?? '-']] as [$k, $v])
                            <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-2">{{ $k }}</span><span class="fw-semibold text-end">{{ $v ?: '-' }}</span></div>
                        @endforeach
                    @else
                        <form method="POST" action="{{ route('account.profile') }}" novalidate>
                            @csrf
                            <div class="mb-3"><label class="form-label required" for="name">ชื่อ-สกุล</label><input type="text" class="form-control @error('name') is-invalid @enderror" name="name" id="name" value="{{ old('name', $u['name']) }}" required maxlength="150">@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="mb-3"><label class="form-label" for="email">อีเมล (ใช้เข้าสู่ระบบ)</label><input type="email" class="form-control" id="email" value="{{ $u['email'] }}" readonly><div class="form-text">เปลี่ยนอีเมลหรือเพิ่มผู้ใช้ของบริษัท กรุณาติดต่อ The Importer 168</div></div>
                            @foreach ([['บทบาท', $u['role_label']], ['บริษัท', $c['name'] ?? '-'], ['เข้าใช้ล่าสุด', fmt_datetime($u['last_login_at'] ?? null)]] as [$k, $v])
                                <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-2">{{ $k }}</span><span class="fw-semibold text-end">{{ $v ?: '-' }}</span></div>
                            @endforeach
                            <div class="text-end mt-3"><button type="submit" class="btn btn-primary"><i class="mdi mdi-content-save"></i> บันทึกชื่อ</button></div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        @unless ($isStaff)
        <div class="col-lg-7">
            <div class="card mb-3">
                <div class="card-header flex-wrap"><h5 class="card-title"><i class="mdi mdi-lock text-success"></i> ยืนยันตัวตน 2 ขั้น (รหัส OTP ทางอีเมล)</h5>
                    <span class="ms-auto badge-soft badge-soft-{{ ($u['two_factor'] ?? false) || ($u['two_factor_required'] ?? false) ? 'success' : 'secondary' }}">{{ ($u['two_factor'] ?? false) || ($u['two_factor_required'] ?? false) ? 'เปิดอยู่' : 'ปิดอยู่' }}</span></div>
                <div class="card-body">
                    <p class="text-2 small mb-3">เมื่อเปิด ทุกครั้งที่เข้าสู่ระบบจะต้องกรอกรหัส 6 หลักที่ส่งไปที่ {{ $u['email'] }} เพิ่มเติมจากรหัสผ่าน ป้องกันกรณีรหัสผ่านรั่ว</p>
                    @if ($u['two_factor_required'] ?? false)
                        <div class="alert alert-info mb-0"><i class="mdi mdi-shield-outline"></i><div>The Importer 168 กำหนดให้บัญชีนี้ต้องยืนยัน 2 ขั้นเสมอ ปิดเองไม่ได้</div></div>
                    @else
                        <form method="POST" action="{{ route('account.two_factor') }}" class="row g-2 align-items-end" novalidate>
                            @csrf
                            <input type="hidden" name="enabled" value="{{ ($u['two_factor'] ?? false) ? 0 : 1 }}">
                            <div class="col-md-7"><label class="form-label" for="tfa_password">รหัสผ่านปัจจุบัน (เพื่อยืนยัน)</label><input type="password" class="form-control @error('tfa_password') is-invalid @enderror" name="current_password" id="tfa_password" required autocomplete="current-password">@error('tfa_password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-md-5"><button type="submit" class="btn {{ ($u['two_factor'] ?? false) ? 'btn-soft-danger' : 'btn-success' }} w-100"><i class="mdi {{ ($u['two_factor'] ?? false) ? 'mdi-lock-open' : 'mdi-lock' }}"></i> {{ ($u['two_factor'] ?? false) ? 'ปิดยืนยัน 2 ขั้น' : 'เปิดยืนยัน 2 ขั้น' }}</button></div>
                        </form>
                    @endif
                </div>
            </div>
            <form method="POST" action="{{ route('account.password') }}" class="card" novalidate>
                @csrf
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-key-variant text-warning"></i> เปลี่ยนรหัสผ่าน</h5></div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label" for="current_password">รหัสผ่านปัจจุบัน</label><input type="password" class="form-control @error('current_password') is-invalid @enderror" name="current_password" id="current_password" required autocomplete="current-password">@error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="mb-3"><label class="form-label" for="password">รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)</label><input type="password" class="form-control @error('password') is-invalid @enderror" name="password" id="password" required minlength="8" autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="mb-1"><label class="form-label" for="password_confirmation">ยืนยันรหัสผ่านใหม่</label><input type="password" class="form-control" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password"></div>
                </div>
                <div class="card-footer text-end"><button type="submit" class="btn btn-primary"><i class="mdi mdi-content-save"></i> บันทึกรหัสผ่านใหม่</button></div>
            </form>
        </div>
        @endunless
    </div>
@endsection
