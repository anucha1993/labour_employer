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
        <div><h1>แรงงานของบริษัท</h1><p class="lead-sm">พบ {{ number_format($list['total']) }} คน{{ $f['expiring'] ? ' · ' . ($f['expiring'] === 'all' ? 'เอกสารใดก็ตาม' : $types[$f['expiring']]) . 'ใกล้หมดอายุ' . ($f['within'] ? 'ภายใน ' . $f['within'] . ' วัน' : ($f['expiring'] === 'all' ? 'ตามระยะเตือน' : 'ภายใน ' . ($list['thresholds'][$f['expiring']] ?? 30) . ' วัน')) : '' }}{{ $f['expired'] ? ' · ' . ($f['expired'] === 'all' ? 'เอกสารใดก็ตาม' : $types[$f['expired']]) . 'หมดอายุแล้ว' : '' }}</p></div>
    </div>

    @php
        $facets = $list['facets'] ?? ['nationalities' => [], 'status_counts' => [], 'date_fields' => []];
        $counts = $facets['status_counts'] ?? [];
        $docOptions = ['' => 'ไม่กรอง', 'all' => 'ทุกประเภท'] + $types;
        $chips = [];
        if ($f['q']) { $chips[] = 'ค้นหา: ' . $f['q']; }
        if ($f['nationality']) { $names = collect($facets['nationalities'])->keyBy('code'); $chips[] = 'สัญชาติ: ' . collect($f['nationality'])->map(fn ($c) => $names[$c]['name'] ?? $c)->implode(', '); }
        if ($f['sex']) { $chips[] = 'เพศ: ' . ($f['sex'] === 'male' ? 'ชาย' : 'หญิง'); }
        if ($f['date_field'] && ($f['date_from'] || $f['date_to'])) { $chips[] = ($facets['date_fields'][$f['date_field']] ?? $f['date_field']) . ' ' . ($f['date_from'] ? fmt_date($f['date_from']) : '…') . ' – ' . ($f['date_to'] ? fmt_date($f['date_to']) : '…'); }
        if ($f['expiring']) { $chips[] = 'ใกล้หมดอายุ: ' . ($f['expiring'] === 'all' ? 'ทุกประเภท' : $types[$f['expiring']]) . ($f['within'] ? ' ภายใน ' . $f['within'] . ' วัน' : ' ตามระยะเตือน'); }
        if ($f['expired']) { $chips[] = 'หมดอายุแล้ว: ' . ($f['expired'] === 'all' ? 'ทุกประเภท' : $types[$f['expired']]); }
        // the same conditions as a report-builder spec, so the list can be exported as-is
        $exportFilters = array_filter([
            'status' => $f['status'] === 'all' ? [] : [$f['status']],
            'nationality' => $f['nationality'], 'sex' => $f['sex'], 'keyword' => $f['q'],
            'date_field' => $f['date_field'], 'date_from' => $f['date_from'], 'date_to' => $f['date_to'],
            'expiring' => $f['expiring'] ? array_filter(['doc' => $f['expiring'], 'within' => $f['within']]) : null,
            'expired' => $f['expired'] ? ['doc' => $f['expired']] : null,
        ], fn ($v) => $v !== '' && $v !== null && $v !== []);
        $sortMap = ['name' => 'fullname', 'passport_end' => 'passport_end', 'visa_end' => 'visa_end', 'work_end' => 'work_end', 'ninety_end' => 'ninety_end', 'job_start' => 'job_start'];
    @endphp
    <div class="card">
        <form method="GET" action="{{ route('workers') }}" class="card-body pb-0" id="wkFilter">
            <div class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label" for="q">ค้นหา</label>
                    <div class="input-group"><span class="input-group-text bg-transparent border-end-0"><i class="mdi mdi-magnify"></i></span><input type="search" name="q" id="q" class="form-control border-start-0" placeholder="ชื่อ เลขพาสปอร์ต เลขใบอนุญาต รหัสพนักงาน" value="{{ $f['q'] }}"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="expiring">เอกสารใกล้หมดอายุ</label>
                    <select name="expiring" id="expiring" class="form-select" data-autosubmit>
                        @foreach ($docOptions as $k => $v)<option value="{{ $k }}" {{ $f['expiring'] === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="within">ภายใน (วัน)</label>
                    <select name="within" id="within" class="form-select" data-autosubmit>
                        <option value="">ตามระยะเตือน</option>
                        @foreach ([15, 30, 60, 90, 180] as $d)<option value="{{ $d }}" {{ (int) $f['within'] === $d ? 'selected' : '' }}>{{ $d }} วัน</option>@endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary"><i class="mdi mdi-magnify"></i> ค้นหา</button>
                    <button type="button" class="btn btn-soft" data-bs-toggle="collapse" data-bs-target="#wkAdvanced" aria-expanded="{{ $advanced ? 'true' : 'false' }}" aria-controls="wkAdvanced"><i class="mdi mdi-filter"></i> ขั้นสูง @if ($chips)<span class="badge-soft badge-soft-primary">{{ count($chips) }}</span>@endif</button>
                    @if ($chips)<a href="{{ route('workers', ['status' => $f['status']]) }}" class="btn btn-soft" title="ล้างตัวกรอง"><i class="mdi mdi-refresh"></i></a>@endif
                </div>
            </div>

            <div class="collapse {{ $advanced ? 'show' : '' }} mt-3" id="wkAdvanced">
                <div class="p-3 rounded" style="background:var(--surface-2)">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">สัญชาติ <span class="text-3">(ไม่ติ๊ก = ทั้งหมด)</span></label>
                            <div class="d-flex flex-wrap gap-3">
                                @forelse ($facets['nationalities'] as $n)
                                    <div class="form-check"><input class="form-check-input" type="checkbox" name="nationality[]" value="{{ $n['code'] }}" id="nat_{{ $loop->index }}" {{ in_array($n['code'], $f['nationality'], true) ? 'checked' : '' }}><label class="form-check-label" for="nat_{{ $loop->index }}">{{ $n['name'] }} <span class="text-3">({{ number_format($n['count']) }})</span></label></div>
                                @empty
                                    <span class="text-3 small">{{ isset($list['facets']) ? 'ไม่มีข้อมูลสัญชาติ' : 'ระบบหลักยังไม่ได้อัปเดตเป็นเวอร์ชันล่าสุด จึงยังไม่มีรายการสัญชาติ' }}</span>
                                @endforelse
                            </div>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="sex">เพศ</label>
                            <select name="sex" id="sex" class="form-select"><option value="">ทั้งหมด</option><option value="male" {{ $f['sex'] === 'male' ? 'selected' : '' }}>ชาย</option><option value="female" {{ $f['sex'] === 'female' ? 'selected' : '' }}>หญิง</option></select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="expired">เอกสารหมดอายุแล้ว</label>
                            <select name="expired" id="expired" class="form-select">
                                @foreach ($docOptions as $k => $v)<option value="{{ $k }}" {{ $f['expired'] === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="per_page">แสดงต่อหน้า</label>
                            <select name="per_page" id="per_page" class="form-select">@foreach ([25, 50, 100] as $n)<option value="{{ $n }}" {{ $f['per_page'] === $n ? 'selected' : '' }}>{{ $n }} คน</option>@endforeach</select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="date_field">ช่วงวันที่ของ</label>
                            <select name="date_field" id="date_field" class="form-select"><option value="">ไม่กรองตามวันที่</option>@foreach ($facets['date_fields'] as $k => $v)<option value="{{ $k }}" {{ $f['date_field'] === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-2"><label class="form-label" for="date_from">ตั้งแต่</label><input type="date" class="form-control" name="date_from" id="date_from" value="{{ $f['date_from'] }}"></div>
                        <div class="col-md-2"><label class="form-label" for="date_to">ถึง</label><input type="date" class="form-control" name="date_to" id="date_to" value="{{ $f['date_to'] }}"></div>
                        <div class="col-md-4">
                            <label class="form-label" for="sort">เรียงตาม</label>
                            <div class="input-group">
                                <select name="sort" id="sort" class="form-select">@foreach ($sorts as $k => $v)<option value="{{ $k }}" {{ $f['sort'] === $k ? 'selected' : '' }}>{{ $v }}</option>@endforeach</select>
                                <select name="dir" class="form-select" style="max-width:130px" aria-label="ทิศทาง"><option value="asc" {{ $f['dir'] === 'asc' ? 'selected' : '' }}>น้อย → มาก</option><option value="desc" {{ $f['dir'] === 'desc' ? 'selected' : '' }}>มาก → น้อย</option></select>
                            </div>
                        </div>
                        <div class="col-12 d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="mdi mdi-filter"></i> ใช้ตัวกรอง</button>
                            <a href="{{ route('workers', ['status' => $f['status']]) }}" class="btn btn-soft">ล้างทั้งหมด</a>
                        </div>
                    </div>
                </div>
            </div>

            <ul class="nav nav-tabs mt-3">
                @foreach ($statusTabs as $k => $label)
                    <li class="nav-item"><a class="nav-link {{ $f['status'] === $k ? 'active' : '' }}" href="{{ $query(['status' => $k, 'page' => 1]) }}">{{ $label }}@if (isset($counts[$k])) <span class="text-3 small">({{ number_format($counts[$k]) }})</span>@endif</a></li>
                @endforeach
            </ul>
        </form>

        @if ($chips)
            <div class="px-3 pt-3 d-flex flex-wrap align-items-center gap-2">
                @foreach ($chips as $chip)<span class="badge-soft badge-soft-primary">{{ $chip }}</span>@endforeach
                <form method="POST" action="{{ route('reports.make') }}" target="_blank" data-no-loader class="ms-auto d-flex gap-1" id="wkExport">
                    @csrf
                    <input type="hidden" name="title" value="รายชื่อแรงงาน (จากตัวกรอง)">
                    <input type="hidden" name="sort" value="{{ $sortMap[$f['sort']] ?? 'fullname' }}"><input type="hidden" name="dir" value="{{ $f['dir'] }}">
                    @foreach (\Illuminate\Support\Arr::dot(['filters' => $exportFilters]) as $k => $v)
                        <input type="hidden" name="{{ preg_replace('/\.(\d+)/', '[$1]', preg_replace('/\.([a-z_]+)/', '[$1]', $k)) }}" value="{{ $v }}">
                    @endforeach
                    <button type="submit" name="format" value="xlsx" class="btn btn-soft btn-sm"><i class="mdi mdi-file-excel"></i> Excel จากเงื่อนไขนี้</button>
                    <button type="submit" name="format" value="pdf" class="btn btn-soft btn-sm"><i class="mdi mdi-file-pdf"></i> PDF</button>
                </form>
            </div>
        @else
            <div class="px-3 pt-3 d-flex justify-content-end">
                <form method="POST" action="{{ route('reports.make') }}" target="_blank" data-no-loader class="d-flex gap-1">
                    @csrf
                    <input type="hidden" name="title" value="รายชื่อแรงงาน"><input type="hidden" name="sort" value="{{ $sortMap[$f['sort']] ?? 'fullname' }}"><input type="hidden" name="dir" value="{{ $f['dir'] }}">
                    @if ($f['status'] !== 'all')<input type="hidden" name="filters[status][]" value="{{ $f['status'] }}">@endif
                    <button type="submit" name="format" value="xlsx" class="btn btn-soft btn-sm"><i class="mdi mdi-file-excel"></i> Excel รายการนี้</button>
                    <button type="submit" name="format" value="pdf" class="btn btn-soft btn-sm"><i class="mdi mdi-file-pdf"></i> PDF</button>
                </form>
            </div>
        @endif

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
