@extends('layouts.app')

@section('title', $p['full_name'])
@section('crumb', 'คลังเอกสาร / ' . $p['full_name'])

@section('content')
    @php $docs = $p['documents']; $bytes = array_sum(array_column($docs, 'size')); @endphp
    <div class="page-header">
        <div class="d-flex align-items-center gap-3">
            <span class="dx-folder person m-0 p-0 border-0 bg-transparent" style="width:56px;height:56px"><span class="ic" style="width:56px;height:56px">@if ($p['photo_url'])<img src="{{ $p['photo_url'] }}" alt="">@else<i class="mdi mdi-account"></i>@endif</span></span>
            <div>
                <h1><i class="mdi mdi-folder text-warning"></i> {{ $p['full_name'] }}</h1>
                <p class="lead-sm mb-0"><span class="text-mono">{{ $p['passport_number'] ?: '-' }}</span> · {{ count($docs) }} ไฟล์ · {{ $bytes >= 1048576 ? number_format($bytes / 1048576, 1) . ' MB' : number_format(max(1, $bytes / 1024)) . ' KB' }} · <span class="badge-soft badge-soft-{{ status_color($p['status']['job'] ?? '') }}">{{ $p['status']['label_th'] ?? '-' }}</span></p>
            </div>
        </div>
        <div class="actions">
            <a href="{{ route('documents') }}" class="btn btn-soft"><i class="mdi mdi-arrow-left"></i> คลังเอกสาร</a>
            <a href="{{ route('workers.show', $p['id']) }}" class="btn btn-soft"><i class="mdi mdi-account"></i> ข้อมูลแรงงาน</a>
            <div class="btn-group" role="group" aria-label="มุมมอง">
                <button type="button" class="btn btn-soft" data-dx-view="grid" title="ตาราง"><i class="mdi mdi-view-grid"></i></button>
                <button type="button" class="btn btn-soft" data-dx-view="list" title="รายการ"><i class="mdi mdi-view-list"></i></button>
            </div>
        </div>
    </div>

    @if (! $docs)
        <div class="card"><div class="empty-state"><i class="mdi mdi-folder-outline"></i><div class="fw-semibold mt-2">ยังไม่มีไฟล์เอกสารของคนนี้</div></div></div>
    @else
        <div class="text-2 small mb-2">คลิกไฟล์เพื่อเปิด (ลิงก์ใช้ได้ 15 นาที) · เอาเมาส์ชี้ที่ไฟล์เพื่อติ๊กเลือกแล้วดาวน์โหลดรวมเป็น zip</div>
        <div class="dx-grid files mb-3">
            @foreach ($docs as $doc)
                <div class="dx-file" title="{{ $doc['file_name'] }}">
                    <a href="{{ route('workers.document', [$p['id'], $doc['key']]) }}" class="stretched-link" target="_blank" rel="noopener" data-no-loader aria-label="เปิด {{ $doc['name'] }}"></a>
                    <label class="dx-check" title="เลือกไฟล์นี้"><input type="checkbox" class="dx-sel" data-kind="document" value="{{ $doc['key'] }}" data-files="1" data-bytes="{{ (int) $doc['size'] }}" aria-label="เลือก {{ $doc['name'] }}"></label>
                    <div class="thumb"><i class="mdi {{ $doc['is_image'] ? 'mdi-file-image' : 'mdi-file-pdf' }}"></i><span class="ext">{{ $doc['ext'] ?: 'file' }}</span></div>
                    <div class="body"><div class="t">{{ $doc['name'] }}</div><div class="m">{{ $doc['size_text'] }} · {{ fmt_date($doc['updated_at']) }}</div></div>
                </div>
            @endforeach
        </div>
        <div class="dx-list d-none mb-3">
            <div class="card"><div class="table-wrap"><table class="table table-modern mb-0">
                <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" id="dxSearchAll" aria-label="เลือกทั้งหมด"></th><th style="width:40px"></th><th>ชื่อเอกสาร</th><th>ไฟล์</th><th class="d-none d-md-table-cell text-end">ขนาด</th><th class="d-none d-md-table-cell">อัปเดต</th><th></th></tr></thead>
                <tbody>
                @foreach ($docs as $doc)
                    <tr>
                        <td><label class="dx-check static"><input type="checkbox" class="dx-sel" data-kind="document" value="{{ $doc['key'] }}" data-files="1" data-bytes="{{ (int) $doc['size'] }}" aria-label="เลือก {{ $doc['name'] }}"></label></td>
                        <td><i class="mdi {{ $doc['is_image'] ? 'mdi-file-image text-info' : 'mdi-file-pdf text-danger' }} fs-5"></i></td>
                        <td class="fw-name">{{ $doc['name'] }}</td>
                        <td class="text-2">{{ $doc['file_name'] }}</td>
                        <td class="d-none d-md-table-cell text-2 text-end">{{ $doc['size_text'] }}</td>
                        <td class="d-none d-md-table-cell text-2">{{ fmt_datetime($doc['updated_at']) }}</td>
                        <td class="td-actions"><a href="{{ route('workers.document', [$p['id'], $doc['key']]) }}" class="btn btn-soft btn-sm" target="_blank" rel="noopener" data-no-loader><i class="mdi mdi-open-in-new"></i> เปิด</a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div></div>
        </div>
    @endif

    @include('documents._select-bar', ['action' => route('workers.zip', $p['id']), 'documentField' => 'keys', 'maxFiles' => $zipMaxFiles, 'maxBytes' => $zipMaxBytes])
@endsection

@push('scripts')
<script>
(function () {
    var $$ = function (s) { return Array.prototype.slice.call(document.querySelectorAll(s)); };
    var view = 'grid';
    try { view = localStorage.getItem('emp_dx_view') || 'grid'; } catch (e) {}
    function apply(v) {
        $$('.dx-grid').forEach(function (el) { el.classList.toggle('d-none', v === 'list'); });
        $$('.dx-list').forEach(function (el) { el.classList.toggle('d-none', v !== 'list'); });
        $$('[data-dx-view]').forEach(function (b) { b.classList.toggle('btn-primary', b.dataset.dxView === v); b.classList.toggle('btn-soft', b.dataset.dxView !== v); });
        try { localStorage.setItem('emp_dx_view', v); } catch (e) {}
    }
    $$('[data-dx-view]').forEach(function (b) { b.addEventListener('click', function () { apply(b.dataset.dxView); }); });
    apply(view);
    var all = document.getElementById('dxSearchAll');
    if (all) all.addEventListener('change', function () { $$('.dx-sel').forEach(function (b) { b.checked = all.checked; b.dispatchEvent(new Event('change', { bubbles: true })); }); });
})();
</script>
@endpush
