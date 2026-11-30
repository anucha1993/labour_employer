@extends('layouts.app')

@section('title', 'ค้นหาไฟล์')
@section('crumb', 'คลังเอกสาร / ค้นหาไฟล์')

@section('content')
    <div class="page-header">
        <div><h1>ค้นหาไฟล์ในบริษัท</h1><p class="lead-sm">ค้นจากชื่อเอกสาร ชื่อไฟล์ ชื่อแรงงาน หรือเลขพาสปอร์ต แล้วติ๊กเลือกไฟล์ที่ต้องการดาวน์โหลดรวมเป็น zip</p></div>
        <div class="actions"><a href="{{ route('documents') }}" class="btn btn-soft"><i class="mdi mdi-arrow-left"></i> กลับคลังเอกสาร</a></div>
    </div>

    <div class="card mb-3">
        <form method="GET" action="{{ route('documents.search') }}" class="card-body">
            <div class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label" for="q">คำค้น</label>
                    <div class="input-group"><span class="input-group-text bg-transparent border-end-0"><i class="mdi mdi-magnify"></i></span><input type="search" name="q" id="q" class="form-control border-start-0" value="{{ $q }}" placeholder="เช่น passport, MK204208, KAY THI" autofocus></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="type">ประเภทเอกสาร</label>
                    <select name="type" id="type" class="form-select" data-autosubmit><option value="">ทุกประเภท</option>@foreach ($types as $t)<option value="{{ $t['name'] }}" {{ $type === $t['name'] ? 'selected' : '' }}>{{ $t['name'] }} ({{ number_format($t['count']) }})</option>@endforeach</select>
                </div>
                <div class="col-md-3 d-flex gap-2"><button type="submit" class="btn btn-primary"><i class="mdi mdi-magnify"></i> ค้นหา</button>@if ($q || $type)<a href="{{ route('documents.search') }}" class="btn btn-soft"><i class="mdi mdi-refresh"></i></a>@endif</div>
            </div>
        </form>
    </div>

    @if (! $r['files'])
        <div class="card"><div class="empty-state"><i class="mdi mdi-file-find"></i><div class="fw-semibold mt-2">ไม่พบไฟล์ที่ตรงกับคำค้น</div></div></div>
    @else
        <div class="text-2 small mb-2">พบ {{ number_format($r['total']) }} ไฟล์{{ $r['total'] > count($r['files']) ? ' (แสดง ' . count($r['files']) . ' ไฟล์แรก พิมพ์ให้เจาะจงขึ้น)' : '' }}</div>
        <div class="card"><div class="table-wrap"><table class="table table-modern mb-0">
            <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" id="dxSearchAll" aria-label="เลือกทั้งหมด"></th><th style="width:40px"></th><th>ชื่อเอกสาร</th><th>แรงงาน</th><th class="d-none d-md-table-cell">ไฟล์</th><th class="d-none d-md-table-cell text-end">ขนาด</th><th class="d-none d-lg-table-cell">อัปเดต</th><th></th></tr></thead>
            <tbody>
            @foreach ($r['files'] as $doc)
                <tr>
                    <td><label class="dx-check static"><input type="checkbox" class="dx-sel" data-kind="document" value="{{ $doc['id'] }}" data-files="1" data-bytes="{{ $doc['size'] }}" aria-label="เลือก {{ $doc['name'] }}"></label></td>
                    <td><i class="mdi {{ $doc['is_image'] ? 'mdi-file-image text-info' : 'mdi-file-pdf text-danger' }} fs-5"></i></td>
                    <td class="fw-name">{{ $doc['name'] }}</td>
                    <td><a href="{{ route('workers.show', $doc['labour']['id']) }}" class="text-reset">{{ $doc['labour']['full_name'] }}</a><div class="sub text-mono">{{ $doc['labour']['passport_number'] }}</div></td>
                    <td class="d-none d-md-table-cell text-2">{{ $doc['file_name'] }}</td>
                    <td class="d-none d-md-table-cell text-2 text-end">{{ $doc['size_text'] }}</td>
                    <td class="d-none d-lg-table-cell text-2">{{ fmt_datetime($doc['updated_at']) }}</td>
                    <td class="td-actions"><a href="{{ route('workers.document', [$doc['labour']['id'], $doc['key']]) }}" class="btn btn-soft btn-sm" target="_blank" rel="noopener" data-no-loader><i class="mdi mdi-open-in-new"></i> เปิด</a></td>
                </tr>
            @endforeach
            </tbody>
        </table></div></div>
    @endif

    @include('documents._select-bar', ['action' => route('documents.zip'), 'maxFiles' => $zipMaxFiles, 'maxBytes' => $zipMaxBytes])
@endsection

@push('scripts')
<script>
(function () {
    var all = document.getElementById('dxSearchAll'); if (!all) return;
    all.addEventListener('change', function () {
        document.querySelectorAll('.dx-sel').forEach(function (b) { b.checked = all.checked; b.dispatchEvent(new Event('change', { bubbles: true })); });
    });
})();
</script>
@endpush
