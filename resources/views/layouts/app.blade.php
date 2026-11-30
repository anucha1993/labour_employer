@php
    $employer = app(\App\Services\EmployerSession::class);
    $user = $employer->user();
    $company = $employer->company();
    $initial = mb_strtoupper(mb_substr(trim($user['name'] ?? '?') ?: '?', 0, 1));
    $isStaff = $employer->isStaff();
    $ticketUnread = app(\App\Services\TicketBadge::class)->count();
@endphp
<!DOCTYPE html>
<html lang="th" data-bs-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title')@yield('title') · @endif{{ config('app.name') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('assets/images/logo168.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('vendor/bootstrap/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('dist/css/icons/material-design-iconic-font/css/materialdesignicons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('css/labour.css') }}?v={{ filemtime(public_path('css/labour.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/employer.css') }}?v={{ filemtime(public_path('css/employer.css')) }}">
    <script>
        try {
            var t = localStorage.getItem('labour-theme'); if (t === 'dark') document.documentElement.setAttribute('data-bs-theme', 'dark');
            if (localStorage.getItem('labour-sidebar') === 'collapsed') document.documentElement.classList.add('sidebar-collapsed');
        } catch (e) {}
    </script>
    @stack('head')
</head>
<body>
<div class="page-progress" id="pageProgress"></div>
<div class="app-shell">
    <aside class="app-sidebar" id="appSidebar" aria-label="เมนูหลัก">
        <a href="{{ route('dashboard') }}" class="sb-brand">
            <img src="{{ asset('assets/images/logo168.png') }}" alt="The Importer 168">
            <span class="text">
                <span class="name d-block">ระบบนายจ้าง</span>
                <span class="sub">The Importer 168 Co., Ltd.</span>
            </span>
        </a>
        <nav class="sb-nav">
            <div class="sb-section text-truncate" title="{{ $company['name'] ?? '' }}">{{ $company['name'] ?? '' }}</div>
            @if ($isStaff)
            <a href="{{ route('companies') }}" class="sb-link sb-link-staff {{ request()->routeIs('companies*') ? 'active' : '' }}"><i class="mdi mdi-swap-horizontal"></i><span class="label">{{ $employer->hasCompany() ? 'เปลี่ยนบริษัท' : 'เลือกบริษัท' }}</span></a>
            @endif
            @if ($employer->hasCompany())
            <a href="{{ route('dashboard') }}" class="sb-link {{ request()->routeIs('dashboard') ? 'active' : '' }}"><i class="mdi mdi-view-dashboard"></i><span class="label">ภาพรวม</span></a>
            <a href="{{ route('workers') }}" class="sb-link {{ request()->routeIs('workers*') ? 'active' : '' }}"><i class="mdi mdi-account-multiple"></i><span class="label">แรงงานของบริษัท</span></a>
            <a href="{{ route('workers', ['expiring' => 'visa']) }}" class="sb-link {{ request()->routeIs('workers') && request('expiring') ? 'active' : '' }}"><i class="mdi mdi-bell-ring"></i><span class="label">เอกสารใกล้หมดอายุ</span></a>
            <a href="{{ route('documents') }}" class="sb-link {{ request()->routeIs('documents*') ? 'active' : '' }}"><i class="mdi mdi-folder"></i><span class="label">คลังเอกสาร</span></a>
            <a href="{{ route('reports') }}" class="sb-link {{ request()->routeIs('reports*') ? 'active' : '' }}"><i class="mdi mdi-file-chart"></i><span class="label">รายงาน</span></a>
            <a href="{{ route('tickets') }}" class="sb-link {{ request()->routeIs('tickets*') ? 'active' : '' }}"><i class="mdi mdi-ticket"></i><span class="label">แจ้งเรื่อง</span>@if ($ticketUnread > 0)<span class="sb-badge" title="เจ้าหน้าที่ตอบกลับแล้ว {{ $ticketUnread }} เรื่อง">{{ $ticketUnread > 99 ? '99+' : $ticketUnread }}</span>@endif</a>
            @endif
            <div class="sb-section">บัญชี</div>
            <a href="{{ route('account') }}" class="sb-link {{ request()->routeIs('account*') ? 'active' : '' }}"><i class="mdi mdi-account-circle"></i><span class="label">บัญชีของฉัน</span></a>
        </nav>
        <div class="sb-user">
            <span class="avatar" style="width:36px;height:36px;font-size:15px">{{ $initial }}</span>
            <div class="meta">
                <div class="n" title="{{ $user['name'] ?? '' }}">{{ $user['name'] ?? '' }}</div>
                <div class="r">{{ $user['role_label'] ?? '' }}</div>
            </div>
        </div>
    </aside>
    <div class="app-backdrop" id="sidebarBackdrop"></div>

    <div class="app-main">
        <header class="app-topbar">
            <button type="button" class="icon-btn" data-sidebar-toggle aria-label="เปิด/ปิดเมนู"><i class="mdi mdi-menu"></i></button>
            <div class="flex-grow-1 min-w-0">
                <div class="topbar-crumb d-none d-sm-block">@yield('crumb', $company['name'] ?? '')</div>
                <h2 class="topbar-title">@yield('title', 'ระบบนายจ้าง')</h2>
            </div>
            <button type="button" class="icon-btn" data-theme-toggle title="สลับโหมดสว่าง/มืด"><i class="mdi mdi-weather-night"></i></button>
            <div class="dropdown">
                <button class="btn btn-soft d-flex align-items-center gap-2 py-1 px-2" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="avatar" style="width:30px;height:30px;font-size:13px">{{ $initial }}</span>
                    <span class="d-none d-md-inline" style="max-width:160px;overflow:hidden;text-overflow:ellipsis">{{ $user['name'] ?? '' }}</span>
                    <i class="mdi mdi-chevron-down"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li class="px-3 py-2">
                        <div class="fw-semibold">{{ $user['name'] ?? '' }}</div>
                        <div class="small text-3">{{ $user['email'] ?? '' }}</div>
                        <span class="badge-soft badge-soft-primary mt-1 d-inline-block">{{ $company['name'] ?? '' }}</span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    @if ($isStaff)<li><a class="dropdown-item" href="{{ route('companies') }}"><i class="mdi mdi-swap-horizontal"></i> เปลี่ยนบริษัท</a></li>@endif
                    <li><a class="dropdown-item" href="{{ route('account') }}"><i class="mdi mdi-account-circle"></i> บัญชีของฉัน</a></li>
                    <li>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger"><i class="mdi mdi-logout text-danger"></i> ออกจากระบบ</button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        @if ($isStaff)
            <div class="emp-ribbon emp-ribbon-staff"><i class="mdi mdi-account-key"></i> <b>มุมมองเจ้าหน้าที่</b> · {{ $employer->hasCompany() ? 'กำลังดูในฐานะบริษัท ' . ($company['name'] ?? '') : 'ยังไม่ได้เลือกบริษัท' }} · <a href="{{ route('companies') }}">เปลี่ยนบริษัท</a> · ทุกการดูถูกบันทึกในชื่อ {{ $user['name'] ?? '' }}</div>
        @else
            <div class="emp-ribbon"><i class="mdi mdi-domain"></i> <b>ระบบนายจ้าง</b> · ข้อมูลแรงงานของ {{ $company['name'] ?? '' }} เท่านั้น · ไม่ใช่ระบบ Admin ของ The Importer 168</div>
        @endif
        <main class="app-content">
            @include('partials.flash')
            @yield('content')
        </main>

        <footer class="app-footer">
            <span>© {{ date('Y') }} The Importer 168 Co., Ltd. — ระบบนายจ้าง</span>
            <span class="text-3">ข้อมูลแรงงานเป็นข้อมูลส่วนบุคคล การเข้าดูและดาวน์โหลดถูกบันทึกไว้</span>
        </footer>
    </div>
</div>

<script src="{{ asset('vendor/bootstrap/bootstrap.bundle.min.js') }}"></script>
<script src="{{ asset('js/labour.js') }}?v={{ filemtime(public_path('js/labour.js')) }}"></script>
@stack('scripts')
</body>
</html>
