@extends('layouts.app')

@section('title', $p['full_name'])
@section('crumb', 'แรงงานของบริษัท / รายละเอียด')

@section('content')
    @php
        $st = $p['status'];
        $tenure = '-';
        if (! empty($st['job_date_start'])) {
            $end = $st['job'] === 'resign' && ! empty($st['resign_date']) ? $st['resign_date'] : ($st['job'] === 'escape' && ! empty($st['escape_date']) ? $st['escape_date'] : null);
            $d = \Carbon\Carbon::parse($st['job_date_start'])->diff($end ? \Carbon\Carbon::parse($end) : \Carbon\Carbon::today());
            $tenure = $d->y . ' ปี ' . $d->m . ' เดือน';
        }
        $cards = [
            ['icon' => 'mdi-book-open-page-variant', 'title' => 'หนังสือเดินทาง', 'rows' => [['เลขที่', $p['passport']['number'] ?: '-'], ['วันที่ออก', $p['passport']['date_start_text']], ['วันหมดอายุ', $p['passport']['date_end_text']]], 'sec' => $p['passport']],
            ['icon' => 'mdi-airplane', 'title' => 'วีซ่า', 'rows' => [['เลขที่', $p['visa']['number'] ?: '-'], ['วันที่เดินทางเข้า', $p['visa']['date_in_text']], ['วันเริ่มวีซ่า', $p['visa']['date_start_text']], ['วันหมดอายุ', $p['visa']['date_end_text']]], 'sec' => $p['visa']],
            ['icon' => 'mdi-briefcase', 'title' => 'ใบอนุญาตทำงาน', 'rows' => [['เลขที่', $p['work_permit']['number'] ?: '-'], ['วันที่เริ่ม', $p['work_permit']['date_start_text']], ['วันสิ้นสุด', $p['work_permit']['date_end_text']]], 'sec' => $p['work_permit']],
            ['icon' => 'mdi-calendar-clock', 'title' => 'รายงานตัว 90 วัน', 'rows' => [['เลขที่ ตม.', $p['ninety_day']['tm_number'] ?: '-'], ['เริ่มต้น', $p['ninety_day']['date_start_text']], ['ครบกำหนด', $p['ninety_day']['date_end_text']]], 'sec' => $p['ninety_day']],
        ];
        $general = [
            ['คำนำหน้า', $p['prefix'] ?: '-'], ['ชื่อ-สกุล', $p['name']], ['เพศ', $p['sex_label']], ['สัญชาติ', ($p['nationality']['name_th'] ?? '-') . (!empty($p['nationality']['name_en']) ? ' / ' . $p['nationality']['name_en'] : '')],
            ['วันเกิด', $p['birthday_text']], ['อายุ', $p['age_text']], ['เลขที่หนังสือเดินทาง', $p['passport_number'] ?: '-'],
            ['รหัสแรงงาน (The Importer 168)', $p['labour_number'] ?: '-'], ['รหัสพนักงานที่นายจ้าง', $p['work_permit']['labour_number'] ?: '-'],
        ];
        $work = [
            ['สถานะ', $st['label_th']], ['วันเริ่มงาน', $st['job_date_start_text']], ['อายุงาน', $tenure],
        ];
        if ($st['job'] === 'resign') { $work[] = ['วันที่ลาออก', fmt_date($st['resign_date'] ?? null)]; }
        if ($st['job'] === 'escape') { $work[] = ['วันที่หลบหนี', fmt_date($st['escape_date'] ?? null)]; }
        $emp = $p['employer'] ?? [];
    @endphp
    <div class="page-header">
        <div><h1>{{ $p['full_name'] }}</h1><p class="lead-sm">พาสปอร์ต {{ $p['passport_number'] }} · {{ $p['nationality']['name_th'] ?? '' }} · {{ $p['sex_label'] }} · อายุ {{ $p['age_text'] }} · <span class="badge-soft badge-soft-{{ status_color($st['job']) }}">{{ $st['label_th'] }}</span></p></div>
        <div class="actions"><a href="{{ route('tickets.create', ['labour_id' => $p['id'], 'category' => 'data_fix']) }}" class="btn btn-soft" title="แจ้งขอแก้ไขข้อมูลของแรงงานคนนี้"><i class="mdi mdi-ticket"></i> แจ้งแก้ไขข้อมูล</a><a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('workers') }}" class="btn btn-soft"><i class="mdi mdi-arrow-left"></i> กลับ</a></div>
    </div>

    @if ($p['alerts'])
        <div class="alert alert-warning"><i class="mdi mdi-bell-ring"></i><div><b>ต้องดำเนินการ:</b> @foreach ($p['alerts'] as $a){{ $a['label_th'] }} {{ days_left_text($a['days_left']) }} ({{ $a['date_end_text'] }}){{ $loop->last ? '' : ' · ' }}@endforeach</div></div>
    @endif

    <div class="row g-3 mb-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body text-center">
                    @if ($p['photo_url'])<img src="{{ $p['photo_url'] }}" alt="" class="rounded mb-2" style="width:160px;height:200px;object-fit:cover">@else<span class="avatar mx-auto mb-2" style="width:120px;height:120px;font-size:48px">{{ mb_strtoupper(mb_substr($p['name'], 0, 1)) }}</span>@endif
                    <div class="fw-semibold">{{ $p['full_name'] }}</div>
                    <div class="text-2 small text-mono">{{ $p['passport_number'] }}</div>
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-account text-primary"></i> ข้อมูลทั่วไป</h5></div>
                <div class="card-body py-2">
                    @foreach ($general as [$k, $v])<div class="d-flex justify-content-between gap-3 py-1 border-bottom small"><span class="text-2">{{ $k }}</span><span class="fw-semibold text-end">{{ $v }}</span></div>@endforeach
                </div>
            </div>
        </div>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-briefcase text-success"></i> การทำงาน</h5></div>
                <div class="card-body py-2">
                    @foreach ($work as [$k, $v])<div class="d-flex justify-content-between gap-3 py-1 border-bottom small"><span class="text-2">{{ $k }}</span><span class="fw-semibold text-end">{{ $v }}</span></div>@endforeach
                    <div class="d-flex justify-content-between gap-3 py-1 border-bottom small"><span class="text-2">นายจ้าง</span><span class="fw-semibold text-end">{{ $emp['name'] ?? '-' }}</span></div>
                    @if (! empty($emp['contact_sale']))<div class="d-flex justify-content-between gap-3 py-1 small"><span class="text-2">ผู้ประสานงาน The Importer 168</span><span class="fw-semibold text-end">{{ $emp['contact_sale'] }}</span></div>@endif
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
                        @foreach ($c['rows'] as [$k, $v])<div class="d-flex justify-content-between small py-1"><span class="text-2">{{ $k }}</span><span class="{{ $k === 'เลขที่' || $k === 'เลขที่ ตม.' ? 'text-mono' : '' }}">{{ $v }}</span></div>@endforeach
                        <div class="mt-2"><span class="pill pill-{{ $c['sec']['level'] }}"><i class="mdi {{ level_icon($c['sec']['level']) }}"></i>{{ days_left_text($c['sec']['days_left']) }}</span></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <form method="POST" action="{{ route('workers.zip', $p['id']) }}" class="card" id="docZipForm" target="_blank" data-no-loader>
        @csrf
        <div class="card-header flex-wrap gap-2">
            <h5 class="card-title"><i class="mdi mdi-folder text-warning"></i> ไฟล์เอกสาร ({{ count($p['documents']) }})</h5>
            @if ($p['documents'])
                <div class="ms-auto d-flex align-items-center gap-2 flex-wrap">
                    <span class="text-2 small" id="docZipCount">เลือกไฟล์เพื่อดาวน์โหลดรวมเป็น zip</span>
                    <button type="button" class="btn btn-soft btn-sm" id="docZipAll"><i class="mdi mdi-check-all"></i> เลือกทั้งหมด</button>
                    <button type="submit" class="btn btn-primary btn-sm" id="docZipBtn" disabled><i class="mdi mdi-zip-box"></i> ดาวน์โหลด zip</button>
                </div>
            @else
                <span class="text-2 small ms-auto">ลิงก์เปิดไฟล์ใช้ได้ 15 นาที การดาวน์โหลดถูกบันทึกไว้</span>
            @endif
        </div>
        @if (! $p['documents'])
            <div class="empty-state"><i class="mdi mdi-folder-outline"></i><div class="fw-semibold mt-2">ยังไม่มีไฟล์เอกสารของคนนี้</div></div>
        @else
            <div class="table-wrap"><table class="table table-modern mb-0">
                <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" id="docZipHead" aria-label="เลือกทั้งหมด"></th><th style="width:40px"></th><th>ชื่อเอกสาร</th><th>ไฟล์</th><th class="d-none d-md-table-cell">ขนาด</th><th class="d-none d-md-table-cell">อัปเดต</th><th></th></tr></thead>
                <tbody>
                @foreach ($p['documents'] as $doc)
                    <tr>
                        <td><input type="checkbox" class="form-check-input doc-sel" name="keys[]" value="{{ $doc['key'] }}" aria-label="เลือก {{ $doc['name'] }}"></td>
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
            <div class="card-footer text-2 small">ลิงก์เปิดไฟล์และไฟล์ zip ใช้ได้ 15 นาที การดาวน์โหลดถูกบันทึกไว้</div>
        @endif
    </form>
@endsection

@push('scripts')
<script>
(function () {
    var boxes = Array.prototype.slice.call(document.querySelectorAll('.doc-sel')); if (!boxes.length) return;
    var head = document.getElementById('docZipHead'), btn = document.getElementById('docZipBtn'), count = document.getElementById('docZipCount');
    function sync() {
        var n = boxes.filter(function (b) { return b.checked; }).length;
        btn.disabled = n === 0;
        count.textContent = n ? 'เลือกแล้ว ' + n + ' ไฟล์' : 'เลือกไฟล์เพื่อดาวน์โหลดรวมเป็น zip';
        head.checked = n === boxes.length; head.indeterminate = n > 0 && n < boxes.length;
    }
    boxes.forEach(function (b) { b.addEventListener('change', sync); });
    head.addEventListener('change', function () { boxes.forEach(function (b) { b.checked = head.checked; }); sync(); });
    document.getElementById('docZipAll').addEventListener('click', function () { boxes.forEach(function (b) { b.checked = true; }); sync(); });
    document.getElementById('docZipForm').addEventListener('submit', function () { setTimeout(function () { btn.disabled = false; btn.classList.remove('disabled'); }, 3000); });
})();
</script>
@endpush
