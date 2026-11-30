@extends('layouts.app')

@section('title', 'รายงาน')

@section('content')
    @php
        $f = $cat['filters'];
        $presetIcons = ['workers' => 'mdi-account-multiple', 'expiring' => 'mdi-clock-alert', 'expired' => 'mdi-alert-octagon', 'ninety' => 'mdi-calendar-clock', 'resigned' => 'mdi-logout', 'monthly' => 'mdi-chart-bar'];
    @endphp
    <div class="page-header">
        <div><h1>รายงาน</h1><p class="lead-sm">เลือกรายงานสำเร็จรูป หรือกำหนดเงื่อนไข คอลัมน์ และการเรียงเอง แล้วออกเป็น Excel / PDF (เฉพาะข้อมูลบริษัทคุณ ลิงก์ไฟล์ใช้ได้ 15 นาที)</p></div>
    </div>

    <div class="card mb-3">
        <div class="card-header"><h5 class="card-title"><i class="mdi mdi-star text-warning"></i> รายงานสำเร็จรูป</h5><span class="text-2 small ms-auto">กดเพื่อเติมเงื่อนไขลงในแบบฟอร์มด้านล่าง แล้วปรับต่อได้</span></div>
        <div class="card-body d-flex flex-wrap gap-2">
            @foreach ($cat['presets'] as $p)
                <button type="button" class="btn btn-soft preset-btn" data-preset="{{ $p['key'] }}" title="{{ $p['desc'] }}"><i class="mdi {{ $presetIcons[$p['key']] ?? 'mdi-file' }}"></i> {{ $p['label'] }}</button>
            @endforeach
        </div>
    </div>

    <form method="POST" action="{{ route('reports.make') }}" id="rptForm" target="_blank" data-no-loader>
        @csrf
        <input type="hidden" name="type" id="rptType" value="">
        <input type="hidden" name="preset" id="rptPreset" value="">
        <div class="row g-3">
            <div class="col-xl-7">
                <div class="card h-100" id="filterCard">
                    <div class="card-header"><h5 class="card-title"><i class="mdi mdi-filter text-primary"></i> เงื่อนไข</h5><span class="ms-auto badge-soft badge-soft-primary" id="rptCount">กำลังนับ…</span></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">สถานะ</label>
                                <div class="d-flex flex-wrap gap-3">
                                    @foreach ($f['statuses'] as $k => $v)
                                        <div class="form-check"><input class="form-check-input rpt" type="checkbox" name="filters[status][]" value="{{ $k }}" id="st_{{ $k }}" {{ $k === 'job' ? 'checked' : '' }}><label class="form-check-label" for="st_{{ $k }}">{{ $v }}</label></div>
                                    @endforeach
                                </div>
                                <div class="form-text">ไม่ติ๊กเลย = ทุกสถานะ</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="f_sex">เพศ</label>
                                <select class="form-select rpt" name="filters[sex]" id="f_sex"><option value="">ทั้งหมด</option>@foreach ($f['sexes'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">สัญชาติ</label>
                                <div class="d-flex flex-wrap gap-3">
                                    @forelse ($f['nationalities'] as $n)
                                        <div class="form-check"><input class="form-check-input rpt" type="checkbox" name="filters[nationality][]" value="{{ $n['code'] }}" id="nat_{{ $loop->index }}"><label class="form-check-label" for="nat_{{ $loop->index }}">{{ $n['name'] }} <span class="text-3">({{ number_format($n['count']) }})</span></label></div>
                                    @empty
                                        <span class="text-3 small">-</span>
                                    @endforelse
                                </div>
                                <div class="form-text">ไม่ติ๊กเลย = ทุกสัญชาติ</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="f_keyword">ค้นหา</label>
                                <input type="search" class="form-control rpt" name="filters[keyword]" id="f_keyword" placeholder="ชื่อ เลขพาสปอร์ต เลขใบอนุญาต รหัสพนักงาน">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="f_date_field">ช่วงวันที่ของ</label>
                                <select class="form-select rpt" name="filters[date_field]" id="f_date_field"><option value="">ไม่กรองตามวันที่</option>@foreach ($f['date_fields'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                            </div>
                            <div class="col-md-4"><label class="form-label" for="f_date_from">ตั้งแต่</label><input type="date" class="form-control rpt" name="filters[date_from]" id="f_date_from"></div>
                            <div class="col-md-4"><label class="form-label" for="f_date_to">ถึง</label><input type="date" class="form-control rpt" name="filters[date_to]" id="f_date_to"></div>
                            <div class="col-md-6">
                                <label class="form-label" for="f_exp_doc">เอกสารใกล้หมดอายุ</label>
                                <div class="input-group">
                                    <select class="form-select rpt" name="filters[expiring][doc]" id="f_exp_doc"><option value="">ไม่กรอง</option><option value="all">ทุกประเภท</option>@foreach ($f['docs'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                                    <select class="form-select rpt" name="filters[expiring][within]" id="f_exp_within" style="max-width:170px"><option value="">ตามระยะเตือน</option>@foreach ([15, 30, 60, 90, 120, 180] as $d)<option value="{{ $d }}">ภายใน {{ $d }} วัน</option>@endforeach</select>
                                </div>
                                <div class="form-text">ระยะเตือน: วีซ่า {{ $f['thresholds']['visa'] ?? 90 }} · พาสปอร์ต {{ $f['thresholds']['passport'] ?? 90 }} · ใบอนุญาต {{ $f['thresholds']['work'] ?? 30 }} · 90 วัน {{ $f['thresholds']['ninety'] ?? 15 }} วัน</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="f_expired_doc">เอกสารหมดอายุแล้ว</label>
                                <select class="form-select rpt" name="filters[expired][doc]" id="f_expired_doc"><option value="">ไม่กรอง</option><option value="all">ทุกประเภท</option>@foreach ($f['docs'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-xl-5">
                <div class="card h-100" id="columnCard">
                    <div class="card-header flex-wrap"><h5 class="card-title"><i class="mdi mdi-view-column text-info"></i> คอลัมน์</h5><span class="ms-auto d-flex gap-1"><button type="button" class="btn btn-soft btn-sm" id="colAll">ทั้งหมด</button><button type="button" class="btn btn-soft btn-sm" id="colDefault">ค่าเริ่มต้น</button><button type="button" class="btn btn-soft btn-sm" id="colNone">ล้าง</button></span></div>
                    <div class="card-body">
                        <div class="row g-1" id="colList">
                            @foreach ($cat['columns'] as $c)
                                <div class="col-6"><div class="form-check"><input class="form-check-input col" type="checkbox" name="columns[]" value="{{ $c['key'] }}" id="col_{{ $c['key'] }}" {{ in_array($c['key'], $cat['default_columns'], true) ? 'checked' : '' }}><label class="form-check-label small" for="col_{{ $c['key'] }}">{{ $c['label'] }}</label></div></div>
                            @endforeach
                        </div>
                        <div class="form-text mt-2">ลำดับคอลัมน์ในไฟล์เป็นไปตามลำดับในรายการนี้ "ลำดับ" ใส่ให้เสมอ</div>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card">
                    <div class="card-body d-flex flex-wrap align-items-end gap-3">
                        <div><label class="form-label" for="rptTitle">ชื่อรายงาน</label><input type="text" class="form-control" name="title" id="rptTitle" maxlength="80" placeholder="รายงานแรงงาน" style="min-width:240px"></div>
                        <div><label class="form-label" for="rptSort">เรียงตาม</label><div class="input-group"><select class="form-select" name="sort" id="rptSort">@foreach ($cat['sorts'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select><select class="form-select" name="dir" id="rptDir" style="max-width:120px"><option value="asc">น้อย → มาก</option><option value="desc">มาก → น้อย</option></select></div></div>
                        <div><label class="form-label" for="rptFormat">รูปแบบ</label><select class="form-select" name="format" id="rptFormat">@foreach ($cat['formats'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        <div class="ms-auto d-flex gap-2 align-items-center">
                            <span class="text-2 small" id="rptMonthlyNote" style="display:none"><i class="mdi mdi-information-outline"></i> ตารางสรุปรายเดือน ไม่ใช้เงื่อนไข/คอลัมน์</span>
                            <button type="submit" class="btn btn-primary btn-lg" id="rptSubmit"><i class="mdi mdi-download"></i> ออกรายงาน</button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    var PRESETS = @json(collect($cat['presets'])->keyBy('key'));
    var DEFAULT_COLS = @json($cat['default_columns']), MAX = {{ (int) $cat['max_rows'] }};
    var form = document.getElementById('rptForm'), countEl = document.getElementById('rptCount');
    var $$ = function (s, r) { return Array.prototype.slice.call((r || document).querySelectorAll(s)); };
    var timer = null;

    function setChecks(name, values) { $$('input[name="' + name + '"]').forEach(function (b) { b.checked = values.indexOf(b.value) >= 0; }); }
    function setVal(id, v) { var el = document.getElementById(id); if (el) el.value = v == null ? '' : v; }
    function applyPreset(key) {
        var p = PRESETS[key]; if (!p) return;
        var spec = p.spec || {}, f = spec.filters || {};
        var monthly = spec.type === 'monthly';
        document.getElementById('rptType').value = monthly ? 'monthly' : '';
        document.getElementById('rptPreset').value = key;
        document.getElementById('rptTitle').value = p.label;
        document.getElementById('filterCard').classList.toggle('opacity-50', monthly);
        document.getElementById('columnCard').classList.toggle('opacity-50', monthly);
        document.getElementById('rptMonthlyNote').style.display = monthly ? '' : 'none';
        $$('.preset-btn').forEach(function (b) { b.classList.toggle('btn-primary', b.dataset.preset === key); b.classList.toggle('btn-soft', b.dataset.preset !== key); });
        if (monthly) { countEl.textContent = '13 แถว (ตารางสรุป)'; return; }
        setChecks('filters[status][]', f.status || []);
        setChecks('filters[nationality][]', f.nationality || []);
        setVal('f_sex', f.sex); setVal('f_keyword', f.keyword);
        setVal('f_date_field', f.date_field); setVal('f_date_from', f.date_from); setVal('f_date_to', f.date_to);
        setVal('f_exp_doc', f.expiring ? f.expiring.doc : ''); setVal('f_exp_within', f.expiring && f.expiring.within ? f.expiring.within : '');
        setVal('f_expired_doc', f.expired ? f.expired.doc : '');
        setChecks('columns[]', spec.columns || DEFAULT_COLS);
        setVal('rptSort', spec.sort || 'fullname'); setVal('rptDir', spec.dir || 'asc');
        count();
    }
    function count() {
        if (document.getElementById('rptType').value === 'monthly') return;
        countEl.textContent = 'กำลังนับ…';
        clearTimeout(timer);
        timer = setTimeout(function () {
            var fd = new FormData(form);
            fetch(@json(route('reports.count')), { method: 'POST', body: fd, headers: { 'Accept': 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (d) {
                    if (typeof d.rows !== 'number') { countEl.textContent = 'นับไม่ได้'; return; }
                    countEl.textContent = 'พบ ' + d.rows.toLocaleString('th-TH') + ' คน' + (d.rows >= MAX ? ' (ไฟล์จะตัดที่ ' + MAX.toLocaleString('th-TH') + ')' : '');
                    countEl.className = 'ms-auto badge-soft badge-soft-' + (d.rows === 0 ? 'secondary' : 'primary');
                })
                .catch(function () { countEl.textContent = 'นับไม่ได้'; });
        }, 350);
    }
    // editing any filter manually = a custom report
    form.addEventListener('change', function (e) {
        if (e.target.classList.contains('rpt') || e.target.classList.contains('col')) {
            document.getElementById('rptType').value = ''; document.getElementById('rptPreset').value = '';
            document.getElementById('rptMonthlyNote').style.display = 'none';
            document.getElementById('filterCard').classList.remove('opacity-50'); document.getElementById('columnCard').classList.remove('opacity-50');
            $$('.preset-btn').forEach(function (b) { b.classList.remove('btn-primary'); b.classList.add('btn-soft'); });
            if (e.target.classList.contains('rpt')) count();
        }
    });
    document.getElementById('f_keyword').addEventListener('input', count);
    $$('.preset-btn').forEach(function (b) { b.addEventListener('click', function () { applyPreset(b.dataset.preset); }); });
    document.getElementById('colAll').addEventListener('click', function () { $$('input.col').forEach(function (b) { b.checked = true; }); });
    document.getElementById('colDefault').addEventListener('click', function () { setChecks('columns[]', DEFAULT_COLS); });
    document.getElementById('colNone').addEventListener('click', function () { $$('input.col').forEach(function (b) { b.checked = b.value === 'no'; }); });
    form.addEventListener('submit', function () { var btn = document.getElementById('rptSubmit'); setTimeout(function () { btn.disabled = false; btn.classList.remove('disabled'); }, 3000); });
    applyPreset('workers');
})();
</script>
@endpush
