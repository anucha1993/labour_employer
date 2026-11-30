@extends('layouts.app')

@section('title', 'บัญชีของฉัน')

@section('content')
    @php $u = $me['user']; $c = $me['company']; $inlineErrors = true; @endphp
    <div class="page-header"><div><h1>บัญชีของฉัน</h1><p class="lead-sm">ข้อมูลบัญชีและการเปลี่ยนรหัสผ่าน</p></div></div>
    <div class="row g-3">
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-account-circle text-primary"></i> ข้อมูลบัญชี</h5></div>
                <div class="card-body">
                    @foreach ([['ชื่อ', $u['name']], ['อีเมล', $u['email']], ['บทบาท', $u['role_label']], ['บริษัท', $c['name']], ['เข้าใช้ล่าสุด', fmt_datetime($u['last_login_at'] ?? null)]] as [$k, $v])
                        <div class="d-flex justify-content-between py-2 border-bottom"><span class="text-2">{{ $k }}</span><span class="fw-semibold text-end">{{ $v ?: '-' }}</span></div>
                    @endforeach
                    <div class="text-2 small mt-3"><i class="mdi mdi-information-outline"></i> ต้องการเปลี่ยนชื่อ อีเมล หรือเพิ่มผู้ใช้ของบริษัท กรุณาติดต่อ The Importer 168</div>
                </div>
            </div>
        </div>
        <div class="col-lg-7">
            <form method="POST" action="{{ route('account.password') }}" class="card h-100" novalidate>
                @csrf
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-lock-open text-warning"></i> เปลี่ยนรหัสผ่าน</h5></div>
                <div class="card-body">
                    <div class="mb-3"><label class="form-label" for="current_password">รหัสผ่านปัจจุบัน</label><input type="password" class="form-control @error('current_password') is-invalid @enderror" name="current_password" id="current_password" required autocomplete="current-password">@error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="mb-3"><label class="form-label" for="password">รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)</label><input type="password" class="form-control @error('password') is-invalid @enderror" name="password" id="password" required minlength="8" autocomplete="new-password">@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                    <div class="mb-1"><label class="form-label" for="password_confirmation">ยืนยันรหัสผ่านใหม่</label><input type="password" class="form-control" name="password_confirmation" id="password_confirmation" required minlength="8" autocomplete="new-password"></div>
                </div>
                <div class="card-footer text-end"><button type="submit" class="btn btn-primary"><i class="mdi mdi-content-save"></i> บันทึกรหัสผ่านใหม่</button></div>
            </form>
        </div>
    </div>
@endsection
