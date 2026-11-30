@extends('layouts.app')

@section('title', $p['full_name'])
@section('crumb', 'คลังเอกสาร / ' . $p['full_name'])

@section('content')
    @php
        $docs = $p['documents'];
        $bytes = array_sum(array_column($docs, 'size'));
        $attrs = fn (array $doc) => 'data-key="' . e($doc['key']) . '" data-name="' . e($doc['name']) . '" data-file="' . e($doc['file_name']) . '" data-kind="' . ($doc['is_image'] ? 'image' : 'pdf') . '" data-size="' . e($doc['size_text']) . '" data-date="' . e(fmt_datetime($doc['updated_at'])) . '" data-url="' . e(route('workers.document', [$p['id'], $doc['key']])) . '" data-preview="' . e($doc['preview_url'] ?? '') . '"';
    @endphp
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

    <div class="dx-layout" id="dxLayout">
    <div class="dx-main">
    @if (! $docs)
        <div class="card"><div class="empty-state"><i class="mdi mdi-folder-outline"></i><div class="fw-semibold mt-2">ยังไม่มีไฟล์เอกสารของคนนี้</div></div></div>
    @else
        <div class="text-2 small mb-2">คลิกไฟล์เพื่อดูตัวอย่างด้านขวา · เอาเมาส์ชี้ที่ไฟล์เพื่อติ๊กเลือกแล้วดาวน์โหลดรวมเป็น zip</div>
        <div class="dx-grid files mb-3">
            @foreach ($docs as $doc)
                <div class="dx-file" {!! $attrs($doc) !!} role="button" tabindex="0" title="{{ $doc['file_name'] }}">
                    <label class="dx-check" title="เลือกไฟล์นี้"><input type="checkbox" class="dx-sel" data-kind="document" value="{{ $doc['key'] }}" data-files="1" data-bytes="{{ (int) $doc['size'] }}" aria-label="เลือก {{ $doc['name'] }}"></label>
                    <div class="thumb">@if ($doc['is_image'] && ! empty($doc['preview_url']))<img src="{{ $doc['preview_url'] }}" alt="" loading="lazy">@else<i class="mdi {{ $doc['is_image'] ? 'mdi-file-image' : 'mdi-file-pdf' }}"></i>@endif<span class="ext">{{ $doc['ext'] ?: 'file' }}</span></div>
                    <div class="body"><div class="t">{{ $doc['name'] }}</div><div class="m">{{ $doc['size_text'] }} · {{ fmt_date($doc['updated_at']) }}</div></div>
                </div>
            @endforeach
        </div>
        <div class="dx-list d-none mb-3">
            <div class="card"><div class="table-wrap"><table class="table table-modern mb-0">
                <thead><tr><th style="width:36px"><input type="checkbox" class="form-check-input" id="dxSearchAll" aria-label="เลือกทั้งหมด"></th><th style="width:40px"></th><th>ชื่อเอกสาร</th><th>ไฟล์</th><th class="d-none d-md-table-cell text-end">ขนาด</th><th class="d-none d-md-table-cell">อัปเดต</th><th></th></tr></thead>
                <tbody>
                @foreach ($docs as $doc)
                    <tr class="dx-file-row" {!! $attrs($doc) !!}>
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
    </div>

    <aside class="card dx-preview d-none" id="dxPreview" aria-live="polite">
        <div class="ph">
            <i class="mdi mdi-file-pdf text-danger fs-5" id="dxPvIcon"></i>
            <span class="t" id="dxPvTitle"></span>
            <button type="button" class="icon-btn" id="dxPvClose" aria-label="ปิดตัวอย่าง"><i class="mdi mdi-close"></i></button>
        </div>
        <div class="pv" id="dxPvBody"></div>
        <div class="pm">
            <dl class="kv mb-0">
                <dt>ไฟล์</dt><dd id="dxPvFile" class="text-break"></dd>
                <dt>ขนาด</dt><dd id="dxPvSize"></dd>
                <dt>อัปเดต</dt><dd id="dxPvDate"></dd>
            </dl>
        </div>
        <div class="pa">
            <a href="#" class="btn btn-primary btn-sm" id="dxPvOpen" target="_blank" rel="noopener" data-no-loader><i class="mdi mdi-open-in-new"></i> เปิดเต็มจอ</a>
            <span class="text-2 small align-self-center">ลิงก์ใช้ได้ 15 นาที · การเปิดถูกบันทึกไว้</span>
        </div>
    </aside>
    </div>

    @include('documents._select-bar', ['action' => route('workers.zip', $p['id']), 'documentField' => 'keys', 'maxFiles' => $zipMaxFiles, 'maxBytes' => $zipMaxBytes])
@endsection

@push('scripts')
<script>
(function () {
    var $ = function (s) { return document.querySelector(s); };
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

    // ---- preview panel: the <iframe>/<img> loads the portal file route, which redirects to the signed admin link
    var layout = $('#dxLayout'), panel = $('#dxPreview'), body = $('#dxPvBody'), current = null;
    function closePreview() {
        panel.classList.add('d-none'); layout.classList.remove('has-preview'); body.innerHTML = '';
        $$('.dx-file.active, .dx-file-row.active').forEach(function (el) { el.classList.remove('active'); });
        current = null;
    }
    function showPreview(el) {
        var d = el.dataset;
        $$('.dx-file.active, .dx-file-row.active').forEach(function (x) { x.classList.remove('active'); });
        $$('[data-key="' + d.key + '"]').forEach(function (x) { x.classList.add('active'); });
        current = d;
        $('#dxPvTitle').textContent = d.name;
        $('#dxPvIcon').className = 'mdi fs-5 ' + (d.kind === 'image' ? 'mdi-file-image text-info' : 'mdi-file-pdf text-danger');
        $('#dxPvFile').textContent = d.file;
        $('#dxPvSize').textContent = d.size;
        $('#dxPvDate').textContent = d.date;
        $('#dxPvOpen').href = d.url;
        body.innerHTML = '';
        var src = d.preview || d.url;
        if (d.kind === 'image') {
            var img = document.createElement('img'); img.src = src; img.alt = d.name; body.appendChild(img);
        } else {
            var fr = document.createElement('iframe'); fr.src = src + '#toolbar=0'; fr.title = d.name; body.appendChild(fr);
        }
        panel.classList.remove('d-none'); layout.classList.add('has-preview');
        if (window.innerWidth < 1200) panel.scrollIntoView({ behavior: 'smooth' });
    }
    $$('.dx-file, .dx-file-row').forEach(function (el) {
        el.addEventListener('click', function (e) { if (e.target.closest('a, button, label, input')) return; showPreview(el); });
        el.addEventListener('keydown', function (e) { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); showPreview(el); } });
    });
    $('#dxPvClose').addEventListener('click', closePreview);
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape' && current) closePreview(); });

    // ---- PDF thumbnails: page 1 drawn with pdf.js when the tile scrolls into view (2 at a time)
    var tiles = $$('.dx-file[data-kind="pdf"][data-preview]').filter(function (t) { return t.dataset.preview; });
    if (tiles.length && 'IntersectionObserver' in window) {
        var queue = [], busy = 0, lib = null;
        function loadLib() {
            if (lib) return lib;
            lib = new Promise(function (resolve, reject) {
                var s = document.createElement('script');
                s.src = @json(asset('vendor/pdfjs/pdf.min.js'));
                s.onload = function () { window.pdfjsLib.GlobalWorkerOptions.workerSrc = @json(asset('vendor/pdfjs/pdf.worker.min.js')); resolve(window.pdfjsLib); };
                s.onerror = reject; document.head.appendChild(s);
            });
            return lib;
        }
        function next() {
            if (busy >= 2 || !queue.length) return;
            var tile = queue.shift(); busy++;
            var thumb = tile.querySelector('.thumb'), icon = thumb.querySelector('.mdi');
            loadLib().then(function (pdfjs) {
                return fetch(tile.dataset.preview, { credentials: 'omit' }).then(function (r) { if (!r.ok) throw new Error(r.status); return r.arrayBuffer(); })
                    .then(function (buf) { return pdfjs.getDocument({ data: buf, disableFontFace: false }).promise; })
                    .then(function (pdf) { return pdf.getPage(1); })
                    .then(function (page) {
                        var w = thumb.clientWidth || 220, h = thumb.clientHeight || 130, dpr = Math.min(2, window.devicePixelRatio || 1);
                        var v0 = page.getViewport({ scale: 1 }), scale = Math.max(w / v0.width, h / v0.height) * dpr;
                        var vp = page.getViewport({ scale: scale });
                        var c = document.createElement('canvas'); c.width = Math.ceil(vp.width); c.height = Math.ceil(vp.height);
                        c.style.width = '100%'; c.style.height = '100%'; c.style.objectFit = 'cover'; c.style.objectPosition = 'top'; c.className = 'pdf-thumb';
                        return page.render({ canvasContext: c.getContext('2d'), viewport: vp }).promise.then(function () {
                            if (icon) icon.remove();
                            thumb.insertBefore(c, thumb.firstChild);
                        });
                    });
            }).catch(function () { /* keep the icon */ }).then(function () { busy--; next(); });
        }
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) { if (en.isIntersecting) { io.unobserve(en.target); queue.push(en.target); next(); } });
        }, { rootMargin: '200px' });
        tiles.forEach(function (t) { io.observe(t); });
    }
})();
</script>
@endpush
