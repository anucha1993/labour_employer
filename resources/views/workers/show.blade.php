@extends('layouts.app')

@section('title', $p['full_name'])
@section('crumb', 'แรงงานของบริษัท / รายละเอียด')

@section('content')
    @php
        $cards = [
            ['icon' => 'mdi-book-open-page-variant', 'title' => 'หนังสือเดินทาง', 'number' => $p['passport']['number'], 'rows' => [['วันที่ออก', $p['passport']['date_start_text']], ['วันหมดอายุ', $p['passport']['date_end_text']]], 'sec' => $p['passport']],
            ['icon' => 'mdi-airplane', 'title' => 'วีซ่า', 'number' => $p['visa']['number'], 'rows' => [['วันที่เดินทางเข้า', $p['visa']['date_in_text']], ['วันเริ่มวีซ่า', $p['visa']['date_start_text']], ['วันหมดอายุ', $p['visa']['date_end_text']]], 'sec' => $p['visa']],
            ['icon' => 'mdi-briefcase', 'title' => 'ใบอนุญาตทำงาน', 'number' => $p['work_permit']['number'], 'rows' => [['วันที่เริ่ม', $p['work_permit']['date_start_text']], ['วันสิ้นสุด', $p['work_permit']['date_end_text']]], 'sec' => $p['work_permit']],
            ['icon' => 'mdi-calendar-clock', 'title' => 'รายงานตัว 90 วัน', 'number' => $p['ninety_day']['tm_number'] ?: null, 'rows' => [['เริ่มต้น', $p['ninety_day']['date_start_text']], ['ครบกำหนด', $p['ninety_day']['date_end_text']]], 'sec' => $p['ninety_day']],
        ];
    @endphp
    <div class="page-header">
        <div><h1>{{ $p['full_name'] }}</h1><p class="lead-sm">พาสปอร์ต {{ $p['passport_number'] }} · {{ $p['nationality']['name_th'] ?? '' }} · {{ $p['sex_label'] }} · อายุ {{ $p['age_text'] }}</p></div>
        <div class="actions"><a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('workers') }}" class="btn btn-soft"><i class="mdi mdi-arrow-left"></i> กลับ</a></div>
    </div>

    @if ($p['alerts'])
        <div class="alert alert-warning"><i class="mdi mdi-bell-ring"></i><div><b>ต้องดำเนินการ:</b> @foreach ($p['alerts'] as $a){{ $a['label_th'] }} {{ days_left_text($a['days_left']) }} ({{ $a['date_end_text'] }}){{ $loop->last ? '' : ' · ' }}@endforeach</div></div>
    @endif

    <div class="card mb-3">
        <div class="card-body d-flex flex-wrap align-items-center gap-3">
            @if ($p['photo_url'])<img src="{{ $p['photo_url'] }}" alt="" class="rounded" style="width:96px;height:96px;object-fit:cover">@else<span class="avatar" style="width:96px;height:96px;font-size:40px">{{ mb_strtoupper(mb_substr($p['name'], 0, 1)) }}</span>@endif
            <div class="flex-grow-1">
                <div class="row g-2">
                    <div class="col-6 col-md-3"><div class="sub">สถานะ</div><span class="badge-soft badge-soft-{{ status_color($p['status']['job']) }}">{{ $p['status']['label_th'] }}</span></div>
                    <div class="col-6 col-md-3"><div class="sub">วันเริ่มงาน</div><div>{{ $p['status']['job_date_start_text'] }}</div></div>
                    <div class="col-6 col-md-3"><div class="sub">วันเกิด</div><div>{{ $p['birthday_text'] }}</div></div>
                    <div class="col-6 col-md-3"><div class="sub">เลขแรงงาน</div><div>{{ $p['labour_number'] ?: '-' }}</div></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        @foreach ($cards as $c)
            <div class="col-md-6 col-xl-3">
                <div class="card h-100 doc-card doc-{{ $c['sec']['level'] }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-2"><i class="mdi {{ $c['icon'] }} fs-4 text-primary"></i><div class="fw-semibold">{{ $c['title'] }}</div></div>
                        @if ($c['number'])<div class="text-mono mb-2">{{ $c['number'] }}</div>@endif
                        @foreach ($c['rows'] as [$k, $v])<div class="d-flex justify-content-between small"><span class="text-2">{{ $k }}</span><span>{{ $v }}</span></div>@endforeach
                        <div class="mt-2"><span class="pill pill-{{ $c['sec']['level'] }}"><i class="mdi {{ level_icon($c['sec']['level']) }}"></i>{{ days_left_text($c['sec']['days_left']) }}</span></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="card">
        <div class="card-header flex-wrap"><h5 class="card-title"><i class="mdi mdi-folder text-warning"></i> ไฟล์เอกสาร ({{ count($p['documents']) }})</h5><span class="text-2 small ms-auto">ลิงก์เปิดไฟล์ใช้ได้ 15 นาที การดาวน์โหลดถูกบันทึกไว้</span></div>
        @if (! $p['documents'])
            <div class="empty-state"><i class="mdi mdi-folder-outline"></i><div class="fw-semibold mt-2">ยังไม่มีไฟล์เอกสารของคนนี้</div></div>
        @else
            <div class="table-wrap"><table class="table table-modern mb-0">
                <thead><tr><th style="width:40px"></th><th>ชื่อเอกสาร</th><th>ไฟล์</th><th class="d-none d-md-table-cell">ขนาด</th><th class="d-none d-md-table-cell">อัปเดต</th><th></th></tr></thead>
                <tbody>
                @foreach ($p['documents'] as $doc)
                    <tr>
                        <td><i class="mdi {{ $doc['is_image'] ? 'mdi-file-image text-info' : 'mdi-file-pdf text-danger' }} fs-5"></i></td>
                        <td class="fw-name">{{ $doc['name'] }}</td>
                        <td class="text-2">{{ $doc['file_name'] }}</td>
                        <td class="d-none d-md-table-cell text-2">{{ $doc['size_text'] }}</td>
                        <td class="d-none d-md-table-cell text-2">{{ fmt_datetime($doc['updated_at']) }}</td>
                        <td class="td-actions"><a href="{{ route('workers.document', [$p['id'], $doc['key']]) }}" class="btn btn-soft btn-sm" target="_blank" rel="noopener" data-no-loader><i class="mdi mdi-open-in-new"></i> เปิด / ดาวน์โหลด</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
        @endif
    </div>
@endsection
