@extends('layouts.app')

@section('title', 'คลังเอกสาร')

@section('content')
    @php
        $st = $d['stats'];
        $query = fn (array $over = []) => route('documents', array_filter(array_merge($f, $over), fn ($v) => $v !== '' && $v !== null && $v !== 0));
        $statusTabs = ['all' => 'ทุกคน', 'job' => 'ทำงานอยู่', 'resign' => 'ลาออก', 'escape' => 'หลบหนี'];
    @endphp
    <div class="page-header">
        <div><h1>คลังเอกสาร</h1><p class="lead-sm">ไฟล์เอกสารของแรงงานทุกคนในบริษัท จัดเป็นโฟลเดอร์รายชื่อ ติ๊กเลือกหลายโฟลเดอร์แล้วดาวน์โหลดเป็น zip ได้</p></div>
        <div class="actions">
            <div class="btn-group" role="group" aria-label="มุมมอง">
                <button type="button" class="btn btn-soft" data-dx-view="grid" title="ตาราง"><i class="mdi mdi-view-grid"></i></button>
                <button type="button" class="btn btn-soft" data-dx-view="list" title="รายการ"><i class="mdi mdi-view-list"></i></button>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><div class="card stat-card h-100"><span class="ic ic-primary"><i class="mdi mdi-account-multiple"></i></span><div><div class="v">{{ number_format($st['workers']) }}</div><div class="l">โฟลเดอร์ (แรงงาน)</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card h-100"><span class="ic ic-warning"><i class="mdi mdi-file-document"></i></span><div><div class="v">{{ number_format($st['files']) }}</div><div class="l">ไฟล์ทั้งหมด</div></div></div></div>
        <div class="col-6 col-md-3"><div class="card stat-card h-100"><span class="ic ic-info"><i class="mdi mdi-cloud"></i></span><div><div class="v">{{ $st['bytes_text'] }}</div><div class="l">พื้นที่ใช้</div></div></div></div>
        <div class="col-6 col-md-3"><a href="{{ route('documents.search') }}" class="card stat-card text-reset h-100"><span class="ic ic-success"><i class="mdi mdi-magnify"></i></span><div><div class="v">ค้นหาไฟล์</div><div class="l">ทุกไฟล์ในบริษัท ตามชื่อเอกสาร/ชื่อไฟล์/ชื่อคน</div></div></a></div>
    </div>

    @if ($st['types'])
        <div class="d-flex flex-wrap gap-2 mb-3">
            @foreach ($st['types'] as $t)
                <a href="{{ route('documents.search', ['type' => $t['name']]) }}" class="badge-soft badge-soft-secondary"><i class="mdi mdi-file-outline"></i> {{ $t['name'] }} <b>{{ number_format($t['count']) }}</b></a>
            @endforeach
        </div>
    @endif

    <div class="card mb-3">
        <form method="GET" action="{{ route('documents') }}" class="card-body pb-0">
            <div class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label" for="q">ค้นหาโฟลเดอร์ (ชื่อ / พาสปอร์ต)</label>
                    <div class="input-group"><span class="input-group-text bg-transparent border-end-0"><i class="mdi mdi-magnify"></i></span><input type="search" name="q" id="q" class="form-control border-start-0" value="{{ $f['q'] }}" placeholder="ชื่อแรงงาน หรือเลขพาสปอร์ต"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="sort">เรียงตาม</label>
                    <select name="sort" id="sort" class="form-select" data-autosubmit><option value="name" {{ $f['sort'] === 'name' ? 'selected' : '' }}>ชื่อ</option><option value="files" {{ $f['sort'] === 'files' ? 'selected' : '' }}>จำนวนไฟล์มากสุด</option></select>
                </div>
                <div class="col-md-2">
                    <div class="form-check form-switch mb-2"><input class="form-check-input" type="checkbox" name="only_files" value="1" id="only_files" {{ $f['only_files'] ? 'checked' : '' }} data-autosubmit><label class="form-check-label" for="only_files">เฉพาะที่มีไฟล์</label></div>
                </div>
                <div class="col-md-2 d-flex gap-2"><button type="submit" class="btn btn-primary"><i class="mdi mdi-magnify"></i> ค้นหา</button>@if ($f['q'] || $f['only_files'])<a href="{{ route('documents') }}" class="btn btn-soft"><i class="mdi mdi-refresh"></i></a>@endif</div>
            </div>
            <ul class="nav nav-tabs mt-3">
                @foreach ($statusTabs as $k => $label)
                    <li class="nav-item"><a class="nav-link {{ $f['status'] === $k ? 'active' : '' }}" href="{{ $query(['status' => $k, 'page' => 1]) }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </form>
    </div>

    @if (! $d['folders'])
        <div class="card"><div class="empty-state"><i class="mdi mdi-folder-outline"></i><div class="fw-semibold mt-2">ไม่พบโฟลเดอร์ตามเงื่อนไข</div></div></div>
    @else
        <div class="text-2 small mb-2">พบ {{ number_format($d['total']) }} โฟลเดอร์ · หน้า {{ $d['page'] }} / {{ $d['last_page'] }} · เอาเมาส์ชี้ที่โฟลเดอร์เพื่อติ๊กเลือก</div>
        <div class="dx-grid folders mb-3" id="dxFolders">
            @foreach ($d['folders'] as $w)
                <div class="dx-folder person {{ $w['files'] === 0 ? 'muted' : '' }}">
                    <a href="{{ route('documents.folder', $w['id']) }}" class="stretched-link" aria-label="เปิดโฟลเดอร์ {{ $w['full_name'] }}"></a>
                    @if ($w['files'] > 0)<label class="dx-check" title="เลือกโฟลเดอร์นี้"><input type="checkbox" class="dx-sel" data-kind="labour" value="{{ $w['id'] }}" data-files="{{ $w['files'] }}" data-bytes="{{ $w['bytes'] }}" aria-label="เลือก {{ $w['full_name'] }}"></label>@endif
                    <span class="ic">@if ($w['photo_url'])<img src="{{ $w['photo_url'] }}" alt="" loading="lazy">@else<i class="mdi mdi-account"></i>@endif</span>
                    <span class="body">
                        <span class="t d-block" title="{{ $w['full_name'] }}">{{ $w['full_name'] }}</span>
                        <span class="m d-block">{{ $w['passport_number'] ?: '-' }} · {{ $w['files'] }} ไฟล์ · {{ $w['status']['label_th'] }}</span>
                    </span>
                </div>
            @endforeach
        </div>
        <div class="dx-list d-none mb-3" id="dxFoldersList">
            <div class="card"><div class="table-wrap"><table class="table table-modern mb-0">
                <thead><tr><th style="width:36px"></th><th>ชื่อ</th><th>พาสปอร์ต</th><th>สถานะ</th><th class="text-end">ไฟล์</th><th class="text-end d-none d-md-table-cell">ขนาด</th><th></th></tr></thead>
                <tbody>
                @foreach ($d['folders'] as $w)
                    <tr>
                        <td>@if ($w['files'] > 0)<label class="dx-check static"><input type="checkbox" class="dx-sel" data-kind="labour" value="{{ $w['id'] }}" data-files="{{ $w['files'] }}" data-bytes="{{ $w['bytes'] }}" aria-label="เลือก {{ $w['full_name'] }}"></label>@endif</td>
                        <td class="fw-name"><a href="{{ route('documents.folder', $w['id']) }}" class="text-reset"><i class="mdi mdi-folder text-warning"></i> {{ $w['full_name'] }}</a></td>
                        <td class="text-mono">{{ $w['passport_number'] ?: '-' }}</td>
                        <td><span class="badge-soft badge-soft-{{ status_color($w['status']['job']) }}">{{ $w['status']['label_th'] }}</span></td>
                        <td class="text-end">{{ $w['files'] }}</td>
                        <td class="text-end d-none d-md-table-cell text-2">{{ $w['bytes_text'] }}</td>
                        <td class="td-actions"><a href="{{ route('documents.folder', $w['id']) }}" class="btn btn-soft btn-sm"><i class="mdi mdi-folder"></i> เปิด</a> <a href="{{ route('workers.show', $w['id']) }}" class="btn btn-soft btn-sm" title="ข้อมูลแรงงาน"><i class="mdi mdi-account"></i></a></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div></div>
        </div>
        @if ($d['last_page'] > 1)
            <div class="d-flex gap-1 justify-content-end mb-3">
                @if ($d['page'] > 1)<a href="{{ $query(['page' => $d['page'] - 1]) }}" class="btn btn-soft btn-sm"><i class="mdi mdi-chevron-left"></i> ก่อนหน้า</a>@endif
                @if ($d['page'] < $d['last_page'])<a href="{{ $query(['page' => $d['page'] + 1]) }}" class="btn btn-soft btn-sm">ถัดไป <i class="mdi mdi-chevron-right"></i></a>@endif
            </div>
        @endif
    @endif

    @include('documents._select-bar', ['action' => route('documents.zip'), 'maxFiles' => $d['zip_max_files'], 'maxBytes' => $d['zip_max_bytes']])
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
})();
</script>
@endpush
