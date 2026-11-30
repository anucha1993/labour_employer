@extends('layouts.app')

@section('title', 'แจ้งเรื่องใหม่')
@section('crumb', 'แจ้งเรื่อง / แจ้งเรื่องใหม่')

@section('content')
    @php $inlineErrors = true; $selCat = old('category', $category ?: ''); $employer = app(\App\Services\EmployerSession::class); @endphp
    <div class="page-header">
        <div><h1>แจ้งเรื่องใหม่</h1><p class="lead-sm">เลือกประเภท อธิบายรายละเอียด แนบไฟล์ประกอบได้ เจ้าหน้าที่ The Importer 168 จะตอบกลับในระบบนี้{{ ($employer->user()['email'] ?? '') ? ' และแจ้งทางอีเมล ' . $employer->user()['email'] : '' }}</p></div>
        <div class="actions"><a href="{{ route('tickets') }}" class="btn btn-soft"><i class="mdi mdi-arrow-left"></i> กลับรายการ</a></div>
    </div>
    @if ($errors->any())<div class="alert alert-danger"><i class="mdi mdi-alert-circle"></i><div>{{ $errors->first() }}</div></div>@endif

    <form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" novalidate>
        @csrf
        <div class="row g-3">
            <div class="col-lg-8">
                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title"><i class="mdi mdi-shape text-primary"></i> 1. ประเภทเรื่อง</h5></div>
                    <div class="card-body">
                        <div class="row g-2">
                            @foreach ($meta['categories'] as $cat)
                                <div class="col-md-6">
                                    <input type="radio" class="btn-check" name="category" id="cat_{{ $cat['key'] }}" value="{{ $cat['key'] }}" {{ $selCat === $cat['key'] ? 'checked' : '' }} required>
                                    <label class="btn btn-outline-primary w-100 text-start d-flex gap-2 align-items-start py-2" for="cat_{{ $cat['key'] }}"><i class="mdi {{ $cat['icon'] }} fs-5"></i><span><span class="d-block fw-semibold">{{ $cat['label'] }}</span><span class="d-block small opacity-75">{{ $cat['hint'] }}</span></span></label>
                                </div>
                            @endforeach
                        </div>
                        @error('category')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                </div>

                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title"><i class="mdi mdi-text-box text-success"></i> 2. รายละเอียด</h5></div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-8"><label class="form-label required" for="subject">หัวเรื่อง</label><input type="text" class="form-control @error('subject') is-invalid @enderror" name="subject" id="subject" value="{{ old('subject') }}" maxlength="190" required placeholder="เช่น วันเกิดของ MYO MIN AUNG ไม่ตรงกับพาสปอร์ต">@error('subject')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                            <div class="col-md-4"><label class="form-label" for="priority">ความเร่งด่วน</label><select name="priority" id="priority" class="form-select">@foreach ($meta['priorities'] as $p)<option value="{{ $p['key'] }}" {{ old('priority', 'normal') === $p['key'] ? 'selected' : '' }}>{{ $p['label'] }}</option>@endforeach</select></div>
                            <div class="col-12">
                                <label class="form-label" for="workerSearch">เกี่ยวกับแรงงาน (ถ้ามี เลือกได้หลายคน)</label>
                                @php $selIds = array_map('intval', (array) old('labour_ids', $labourIds)); @endphp
                                <div class="wp" id="workerPicker" data-selected="{{ implode(',', $selIds) }}">
                                    <div class="wp-chips" id="wpChips"></div>
                                    <div class="input-group"><span class="input-group-text bg-transparent border-end-0"><i class="mdi mdi-magnify"></i></span><input type="search" class="form-control border-start-0" id="workerSearch" placeholder="พิมพ์ชื่อหรือเลขพาสปอร์ตเพื่อค้นหา แล้วคลิกเพื่อเลือก" autocomplete="off"></div>
                                    <div class="wp-list d-none" id="wpList" role="listbox"></div>
                                    <div id="wpInputs">@foreach ($selIds as $id)<input type="hidden" name="labour_ids[]" value="{{ $id }}">@endforeach</div>
                                </div>
                                <div class="form-text">รายชื่อแรงงานของบริษัท {{ count($meta['workers']) }} คน · เลือกแล้วลบออกได้ที่ปุ่มกากบาทบนชื่อ</div>
                            </div>
                            <div class="col-12"><label class="form-label required" for="body">อธิบายรายละเอียด</label><textarea class="form-control @error('body') is-invalid @enderror" name="body" id="body" rows="7" maxlength="5000" required placeholder="ระบุว่าข้อมูลใดผิด ที่ถูกต้องคืออะไร หรือเกิดปัญหาอะไร ขั้นตอนที่ทำ และข้อความแจ้งเตือนที่เห็น">{{ old('body') }}</textarea>@error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card mb-3">
                    <div class="card-header"><h5 class="card-title"><i class="mdi mdi-paperclip text-warning"></i> 3. ไฟล์ประกอบ (ถ้ามี)</h5></div>
                    <div class="card-body">
                        <input type="file" class="form-control @error('files.*') is-invalid @enderror" name="files[]" id="files" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.docx,.doc">
                        @error('files.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        @error('files')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        <div class="form-text">สูงสุด {{ $meta['max_files'] }} ไฟล์ ไฟล์ละไม่เกิน {{ round($meta['max_kb'] / 1024) }} MB (PDF รูปภาพ Excel Word) เช่น สำเนาพาสปอร์ตหน้าที่ถูกต้อง หรือภาพหน้าจอปัญหา</div>
                        <ul class="list-unstyled small mt-2 mb-0" id="fileList"></ul>
                    </div>
                </div>
                <div class="card">
                    <div class="card-body">
                        <div class="text-2 small mb-3"><i class="mdi mdi-information-outline"></i> เรื่องที่แจ้งจะถูกบันทึกในชื่อ {{ $employer->name() }} ({{ $employer->companyName() }}) เจ้าหน้าที่อาจตอบกลับเพื่อขอข้อมูลเพิ่มเติม คุณจะเห็นสถานะในเมนู "แจ้งเรื่อง"</div>
                        <button type="submit" class="btn btn-primary w-100 btn-lg"><i class="mdi mdi-send"></i> ส่งเรื่อง</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection

@push('scripts')
<script>
(function () {
    var input = document.getElementById('files'), list = document.getElementById('fileList');
    if (input) input.addEventListener('change', function () {
        list.innerHTML = '';
        Array.prototype.forEach.call(input.files, function (f) { var li = document.createElement('li'); li.textContent = f.name + ' (' + (f.size >= 1048576 ? (f.size / 1048576).toFixed(1) + ' MB' : Math.round(f.size / 1024) + ' KB') + ')'; list.appendChild(li); });
    });
    // ---- worker picker: type to filter, click to add, chips to remove; posts labour_ids[]
    var workers = {!! json_encode(array_map(fn ($w) => ['id' => $w['id'], 'n' => $w['full_name'], 'p' => $w['passport_number'], 'a' => $w['active']], $meta['workers']), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!};
    var picker = document.getElementById('workerPicker');
    if (picker) {
        var search = document.getElementById('workerSearch'), listEl = document.getElementById('wpList'), chips = document.getElementById('wpChips'), inputs = document.getElementById('wpInputs');
        var byId = {}; workers.forEach(function (w) { byId[w.id] = w; });
        var selected = (picker.dataset.selected || '').split(',').filter(Boolean).map(Number).filter(function (id) { return byId[id]; });
        function esc(s) { return String(s).replace(/[&<>"]/g, function (c) { return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]; }); }
        function renderChips() {
            chips.innerHTML = selected.map(function (id) { var w = byId[id]; return '<span class="wp-chip" data-id="' + id + '"><i class="mdi mdi-account"></i> ' + esc(w.n) + ' <small>' + esc(w.p) + '</small><button type="button" aria-label="เอาออก" data-remove="' + id + '">&times;</button></span>'; }).join('');
            inputs.innerHTML = selected.map(function (id) { return '<input type="hidden" name="labour_ids[]" value="' + id + '">'; }).join('');
        }
        function renderList() {
            var q = search.value.trim().toLowerCase().replace(/\s+/g, ' ');
            var rows = workers.filter(function (w) { return selected.indexOf(w.id) === -1 && (q === '' || (w.n + ' ' + w.p).toLowerCase().indexOf(q) !== -1); }).slice(0, 40);
            listEl.innerHTML = rows.length ? rows.map(function (w) { return '<div class="wp-item" role="option" data-add="' + w.id + '"><span>' + esc(w.n) + (w.a ? '' : ' <span class="text-3">(ไม่ได้ทำงานแล้ว)</span>') + '</span><span class="text-mono text-3">' + esc(w.p) + '</span></div>'; }).join('') : '<div class="wp-item text-3">ไม่พบรายชื่อ</div>';
            listEl.classList.remove('d-none');
        }
        search.addEventListener('focus', renderList); search.addEventListener('input', renderList);
        search.addEventListener('keydown', function (e) { if (e.key === 'Enter') { e.preventDefault(); var first = listEl.querySelector('[data-add]'); if (first) { selected.push(Number(first.dataset.add)); search.value = ''; renderChips(); renderList(); } } if (e.key === 'Escape') listEl.classList.add('d-none'); });
        listEl.addEventListener('mousedown', function (e) { var it = e.target.closest('[data-add]'); if (!it) return; e.preventDefault(); selected.push(Number(it.dataset.add)); search.value = ''; renderChips(); renderList(); search.focus(); });
        chips.addEventListener('click', function (e) { var b = e.target.closest('[data-remove]'); if (!b) return; selected = selected.filter(function (id) { return id !== Number(b.dataset.remove); }); renderChips(); });
        document.addEventListener('click', function (e) { if (!picker.contains(e.target)) listEl.classList.add('d-none'); });
        renderChips();
    }
})();
</script>
@endpush
