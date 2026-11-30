@extends('layouts.app')

@section('title', 'แจ้งเรื่อง')

@section('content')
    @php
        $c = $list['counts'];
        $tabs = ['active' => 'ยังไม่จบ', 'waiting' => 'รอคุณตอบ', 'resolved' => 'แก้ไขแล้ว', 'closed' => 'ปิดเรื่อง', 'all' => 'ทั้งหมด'];
        $link = fn (array $over) => route('tickets', array_filter(array_merge($f, $over), fn ($v) => $v !== '' && $v !== null && $v !== 0));
        $cats = ['data_fix' => 'ขอแก้ไขข้อมูลแรงงาน', 'data_wrong' => 'แจ้งข้อมูลผิด / ไม่ตรง', 'document' => 'เอกสาร / ไฟล์', 'usage' => 'ปัญหาการใช้งานระบบ', 'other' => 'อื่น ๆ'];
    @endphp
    <div class="page-header">
        <div><h1>แจ้งเรื่อง</h1><p class="lead-sm">ขอแก้ไขข้อมูลแรงงาน แจ้งข้อมูลผิด ปัญหาการใช้งาน หรือเรื่องอื่น ๆ ถึง The Importer 168 ติดตามคำตอบได้ที่นี่</p></div>
        <div class="actions"><a href="{{ route('tickets.create') }}" class="btn btn-primary"><i class="mdi mdi-plus"></i> แจ้งเรื่องใหม่</a></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><a href="{{ $link(['status' => 'active', 'page' => 1]) }}" class="card stat-card text-reset h-100"><span class="ic ic-primary"><i class="mdi mdi-ticket"></i></span><div><div class="v">{{ number_format($c['active']) }}</div><div class="l">ยังไม่จบ</div></div></a></div>
        <div class="col-6 col-md-3"><a href="{{ $link(['status' => 'active', 'page' => 1]) }}" class="card stat-card text-reset h-100"><span class="ic ic-{{ $c['unread'] > 0 ? 'danger' : 'secondary' }}"><i class="mdi mdi-bell-ring"></i></span><div><div class="v">{{ number_format($c['unread']) }}</div><div class="l">คำตอบใหม่จากเจ้าหน้าที่</div></div></a></div>
        <div class="col-6 col-md-3"><a href="{{ $link(['status' => 'waiting', 'page' => 1]) }}" class="card stat-card text-reset h-100"><span class="ic ic-warning"><i class="mdi mdi-reply"></i></span><div><div class="v">{{ number_format($c['waiting']) }}</div><div class="l">รอคุณตอบ</div></div></a></div>
        <div class="col-6 col-md-3"><a href="{{ $link(['status' => 'resolved', 'page' => 1]) }}" class="card stat-card text-reset h-100"><span class="ic ic-success"><i class="mdi mdi-check-all"></i></span><div><div class="v">{{ number_format($c['resolved'] + $c['closed']) }}</div><div class="l">แก้ไขแล้ว / ปิดเรื่อง</div></div></a></div>
    </div>

    <div class="card mb-3">
        <form method="GET" action="{{ route('tickets') }}" class="card-body pb-0">
            <input type="hidden" name="status" value="{{ $f['status'] }}">
            <div class="row g-2 align-items-end">
                <div class="col-md-6"><label class="form-label" for="q">ค้นหา</label><div class="input-group"><span class="input-group-text bg-transparent border-end-0"><i class="mdi mdi-magnify"></i></span><input type="search" name="q" id="q" class="form-control border-start-0" value="{{ $f['q'] }}" placeholder="เลขที่ หรือหัวเรื่อง"></div></div>
                <div class="col-md-4"><label class="form-label" for="category">ประเภท</label><select name="category" id="category" class="form-select" data-autosubmit><option value="">ทุกประเภท</option>@foreach ($cats as $k => $l)<option value="{{ $k }}" {{ $f['category'] === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select></div>
                <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary"><i class="mdi mdi-magnify"></i></button>@if ($f['q'] || $f['category'])<a href="{{ route('tickets', ['status' => $f['status']]) }}" class="btn btn-soft"><i class="mdi mdi-refresh"></i></a>@endif</div>
            </div>
            <ul class="nav nav-tabs mt-3">
                @foreach ($tabs as $k => $label)
                    <li class="nav-item"><a class="nav-link {{ $f['status'] === $k ? 'active' : '' }}" href="{{ $link(['status' => $k, 'page' => 1]) }}">{{ $label }} <span class="text-3">{{ number_format($c[$k] ?? 0) }}</span></a></li>
                @endforeach
            </ul>
        </form>
    </div>

    <div class="card">
        @if (! $list['tickets'])
            <div class="empty-state"><i class="mdi mdi-ticket"></i><div class="fw-semibold mt-2">ยังไม่มีเรื่องแจ้งในหมวดนี้</div><a href="{{ route('tickets.create') }}" class="btn btn-primary btn-sm mt-3"><i class="mdi mdi-plus"></i> แจ้งเรื่องใหม่</a></div>
        @else
            <div class="table-wrap"><table class="table table-modern mb-0">
                <thead><tr><th>เรื่อง</th><th class="d-none d-md-table-cell">แรงงาน</th><th>สถานะ</th><th class="d-none d-md-table-cell">ล่าสุด</th><th></th></tr></thead>
                <tbody>
                @foreach ($list['tickets'] as $t)
                    <tr class="{{ $t['unread'] ? 'fw-semibold' : '' }}">
                        <td class="fw-name"><a href="{{ route('tickets.show', $t['id']) }}" class="text-reset">@if ($t['unread'])<span class="badge-soft badge-soft-danger me-1">ตอบแล้ว</span>@endif{{ $t['subject'] }}</a><div class="sub"><span class="text-mono">{{ $t['number'] }}</span> · {{ $t['category_label'] }}@if ($t['priority'] === 'high') · <span class="badge-soft badge-soft-danger">ด่วน</span>@endif</div></td>
                        <td class="d-none d-md-table-cell">@php $ls = $t['labours'] ?? ($t['labour'] ? [$t['labour']] : []); @endphp@if ($ls)<a href="{{ route('workers.show', $ls[0]['id']) }}" class="text-reset">{{ $ls[0]['full_name'] }}</a>@if (count($ls) > 1) <span class="badge-soft badge-soft-secondary" title="{{ collect($ls)->pluck('full_name')->implode(', ') }}">+{{ count($ls) - 1 }}</span>@endif<div class="sub text-mono">{{ $ls[0]['passport_number'] }}</div>@else<span class="text-3">-</span>@endif</td>
                        <td><span class="badge-soft badge-soft-{{ $t['status_color'] }}">{{ $t['status_label'] }}</span></td>
                        <td class="d-none d-md-table-cell text-2">{{ fmt_datetime($t['last_message_at']) }}<div class="sub">{{ $t['last_reply_by'] === 'staff' ? 'เจ้าหน้าที่ตอบ' : 'คุณส่ง' }}</div></td>
                        <td class="td-actions"><a href="{{ route('tickets.show', $t['id']) }}" class="btn btn-soft btn-sm"><i class="mdi mdi-open-in-new"></i> เปิด</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            @if ($list['last_page'] > 1)
                <div class="card-footer d-flex gap-1 justify-content-end">
                    @if ($list['page'] > 1)<a href="{{ $link(['page' => $list['page'] - 1]) }}" class="btn btn-soft btn-sm"><i class="mdi mdi-chevron-left"></i> ก่อนหน้า</a>@endif
                    <span class="btn btn-soft btn-sm disabled">หน้า {{ $list['page'] }} / {{ $list['last_page'] }}</span>
                    @if ($list['page'] < $list['last_page'])<a href="{{ $link(['page' => $list['page'] + 1]) }}" class="btn btn-soft btn-sm">ถัดไป <i class="mdi mdi-chevron-right"></i></a>@endif
                </div>
            @endif
        @endif
    </div>
@endsection
