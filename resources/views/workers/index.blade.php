@extends('layouts.app')

@section('title', 'แรงงานของบริษัท')

@section('content')
    @php
        $statusTabs = ['job' => 'ทำงานอยู่', 'resign' => 'ลาออก', 'escape' => 'หลบหนี', 'all' => 'ทั้งหมด'];
        $query = fn (array $over = []) => route('workers', array_filter(array_merge($f, $over), fn ($v) => $v !== '' && $v !== null && $v !== 0));
        $sortLink = function (string $key, string $label) use ($f, $query) {
            $active = $f['sort'] === $key;
            $dir = $active && $f['dir'] === 'asc' ? 'desc' : 'asc';
            return '<a href="' . $query(['sort' => $key, 'dir' => $dir, 'page' => 1]) . '" class="text-reset text-decoration-none">' . $label . ($active ? ' <i class="mdi mdi-chevron-' . ($f['dir'] === 'asc' ? 'up' : 'down') . '"></i>' : '') . '</a>';
        };
        $pill = fn (array $x) => '<span class="pill pill-' . $x['level'] . '" title="' . $x['text'] . '"><i class="mdi ' . level_icon($x['level']) . '"></i>' . days_left_text($x['days_left']) . '</span>';
    @endphp
    <div class="page-header">
        <div><h1>แรงงานของบริษัท</h1><p class="lead-sm">พบ {{ number_format($list['total']) }} คน{{ $f['expiring'] ? ' · ' . $types[$f['expiring']] . 'ใกล้หมดอายุภายใน ' . ($f['within'] ?: $list['thresholds'][$f['expiring']] ?? 30) . ' วัน' : '' }}{{ $f['expired'] ? ' · ' . $types[$f['expired']] . 'หมดอายุแล้ว' : '' }}</p></div>
    </div>

    <div class="card">
        <form method="GET" action="{{ route('workers') }}" class="card-body pb-0">
            <input type="hidden" name="sort" value="{{ $f['sort'] }}"><input type="hidden" name="dir" value="{{ $f['dir'] }}">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="q">ค้นหา</label>
                    <div class="input-group"><span class="input-group-text bg-transparent border-end-0"><i class="mdi mdi-magnify"></i></span><input type="search" name="q" id="q" class="form-control border-start-0" placeholder="ชื่อ เลขพาสปอร์ต เลขใบอนุญาต" value="{{ $f['q'] }}"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="expiring">เอกสารใกล้หมดอายุ</label>
                    <select name="expiring" id="expiring" class="form-select" data-autosubmit>
                        <option value="">ไม่กรอง</option>
                        @foreach ($types as $k => $v)<option value="{{ $k }}" {{ $f['expiring'] === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="within">ภายใน (วัน)</label>
                    <select name="within" id="within" class="form-select" data-autosubmit>
                        @foreach ([30, 60, 90, 180] as $d)<option value="{{ $d }}" {{ (int) $f['within'] === $d ? 'selected' : '' }}>{{ $d }} วัน</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="mdi mdi-magnify"></i> ค้นหา</button>
                    @if ($f['q'] || $f['expiring'] || $f['expired'])<a href="{{ route('workers', ['status' => $f['status']]) }}" class="btn btn-soft"><i class="mdi mdi-refresh"></i> ล้าง</a>@endif
                </div>
            </div>
            <ul class="nav nav-tabs mt-3">
                @foreach ($statusTabs as $k => $label)
                    <li class="nav-item"><a class="nav-link {{ $f['status'] === $k ? 'active' : '' }}" href="{{ $query(['status' => $k, 'page' => 1]) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </form>

        @if (! $list['workers'])
            <div class="empty-state"><i class="mdi mdi-account-search"></i><div class="fw-semibold mt-2">ไม่พบแรงงานตามเงื่อนไข</div><p>ลองเปลี่ยนคำค้นหรือตัวกรอง</p></div>
        @else
            <div class="table-wrap mt-3">
                <table class="table table-modern">
                    <thead><tr>
                        <th style="width:48px"></th>
                        <th>{!! $sortLink('name', 'ชื่อ-สกุล') !!}</th>
                        <th>พาสปอร์ต</th>
                        <th class="d-none d-lg-table-cell">สัญชาติ</th>
                        <th>{!! $sortLink('passport_end', 'พาสปอร์ตหมด') !!}</th>
                        <th>{!! $sortLink('visa_end', 'วีซ่าหมด') !!}</th>
                        <th>{!! $sortLink('work_end', 'ใบอนุญาตหมด') !!}</th>
                        <th>{!! $sortLink('ninety_end', '90 วัน') !!}</th>
                        <th class="d-none d-md-table-cell">สถานะ</th>
                        <th></th>
                    </tr></thead>
                    <tbody>
                    @foreach ($list['workers'] as $w)
                        <tr>
                            <td>@if ($w['photo_url'])<img src="{{ $w['photo_url'] }}" alt="" class="avatar avatar-img" style="width:36px;height:36px" loading="lazy">@else<span class="avatar" style="width:36px;height:36px;font-size:15px">{{ mb_strtoupper(mb_substr($w['name'], 0, 1)) }}</span>@endif</td>
                            <td class="fw-name"><a href="{{ route('workers.show', $w['id']) }}" class="text-reset">{{ $w['full_name'] }}</a><div class="sub">{{ $w['sex_label'] }} · เริ่มงาน {{ $w['job_date_start_text'] }}</div></td>
                            <td class="text-mono">{{ $w['passport_number'] ?: '-' }}</td>
                            <td class="d-none d-lg-table-cell">{{ $w['nationality_th'] }}</td>
                            <td><div class="small">{{ $w['passport']['text'] }}</div>{!! $pill($w['passport']) !!}</td>
                            <td><div class="small">{{ $w['visa']['text'] }}</div>{!! $pill($w['visa']) !!}</td>
                            <td><div class="small">{{ $w['work_permit']['text'] }}</div>{!! $pill($w['work_permit']) !!}</td>
                            <td><div class="small">{{ $w['ninety_day']['text'] }}</div>{!! $pill($w['ninety_day']) !!}</td>
                            <td class="d-none d-md-table-cell"><span class="badge-soft badge-soft-{{ status_color($w['status']['job']) }}">{{ $w['status']['label_th'] }}</span></td>
                            <td class="td-actions"><a href="{{ route('workers.show', $w['id']) }}" class="btn btn-soft btn-sm"><i class="mdi mdi-eye"></i> ดูข้อมูล</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="table-footer d-flex flex-wrap align-items-center gap-2">
                <span class="text-2 small">หน้า {{ $list['page'] }} / {{ $list['last_page'] }} · {{ number_format($list['total']) }} คน</span>
                <div class="ms-auto d-flex gap-1">
                    @if ($list['page'] > 1)<a href="{{ $query(['page' => $list['page'] - 1]) }}" class="btn btn-soft btn-sm"><i class="mdi mdi-chevron-left"></i> ก่อนหน้า</a>@endif
                    @if ($list['page'] < $list['last_page'])<a href="{{ $query(['page' => $list['page'] + 1]) }}" class="btn btn-soft btn-sm">ถัดไป <i class="mdi mdi-chevron-right"></i></a>@endif
                </div>
            </div>
        @endif
    </div>
@endsection
