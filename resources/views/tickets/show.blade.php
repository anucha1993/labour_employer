@extends('layouts.app')

@section('title', $t['number'])
@section('crumb', 'แจ้งเรื่อง / ' . $t['number'])

@section('content')
    @php $inlineErrors = true; @endphp
    <div class="page-header">
        <div><h1>{{ $t['subject'] }}</h1><p class="lead-sm"><span class="text-mono">{{ $t['number'] }}</span> · {{ $t['category_label'] }} · แจ้งโดย {{ $t['opened_by'] }} · {{ fmt_datetime($t['created_at']) }}</p></div>
        <div class="actions">
            <span class="badge-soft badge-soft-{{ $t['status_color'] }} fs-6 align-self-center">{{ $t['status_label'] }}</span>
            <a href="{{ route('tickets') }}" class="btn btn-soft"><i class="mdi mdi-arrow-left"></i> กลับรายการ</a>
        </div>
    </div>
    @if ($errors->any())<div class="alert alert-danger"><i class="mdi mdi-alert-circle"></i><div>{{ $errors->first() }}</div></div>@endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-forum text-primary"></i> การสนทนา</h5></div>
                <div class="card-body">
                    @foreach ($t['messages'] as $m)
                        @if ($m['kind'] === 'status')
                            <div class="text-center text-3 small my-2"><i class="mdi mdi-swap-vertical"></i> {{ $m['body'] }} · {{ fmt_datetime($m['created_at']) }}</div>
                            @continue
                        @endif
                        @php $staff = $m['from'] === 'staff'; @endphp
                        <div class="d-flex gap-2 mb-3 {{ $staff ? '' : 'flex-row-reverse' }}">
                            <span class="avatar flex-shrink-0 {{ $staff ? 'bg-primary text-white' : '' }}" style="width:36px;height:36px;font-size:14px">{{ $staff ? 'I' : mb_substr($m['author'], 0, 1) }}</span>
                            <div class="flex-grow-1" style="max-width:85%">
                                <div class="p-3 rounded-3 {{ $staff ? 'bg-primary bg-opacity-10' : 'bg-light border' }}">
                                    <div class="d-flex justify-content-between gap-2 small mb-1"><b>{{ $m['author'] }}</b><span class="text-3">{{ fmt_datetime($m['created_at']) }}</span></div>
                                    <div style="white-space:pre-wrap">{{ $m['body'] }}</div>
                                    @if ($m['files'])
                                        <div class="d-flex flex-wrap gap-2 mt-2">
                                            @foreach ($m['files'] as $f)
                                                <a href="{{ $f['url'] }}" target="_blank" rel="noopener" class="btn btn-soft btn-sm" data-no-loader><i class="mdi {{ $f['is_image'] ? 'mdi-file-image text-info' : 'mdi-file-document text-danger' }}"></i> {{ $f['name'] }} <span class="text-3">{{ $f['size_text'] }}</span></a>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            @if ($t['can_reply'])
                <form method="POST" action="{{ route('tickets.reply', $t['id']) }}" enctype="multipart/form-data" class="card" novalidate>
                    @csrf
                    <div class="card-header"><h5 class="card-title"><i class="mdi mdi-reply text-success"></i> ตอบกลับ / เพิ่มข้อมูล</h5></div>
                    <div class="card-body">
                        <div class="mb-3"><textarea class="form-control @error('body') is-invalid @enderror" name="body" rows="4" maxlength="5000" required placeholder="พิมพ์ข้อความถึงเจ้าหน้าที่">{{ old('body') }}</textarea>@error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                        <div class="row g-2 align-items-end">
                            <div class="col-md-8"><label class="form-label" for="files">แนบไฟล์ (สูงสุด 3 ไฟล์ ไฟล์ละไม่เกิน 10 MB)</label><input type="file" class="form-control @error('files.*') is-invalid @enderror" name="files[]" id="files" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.xlsx,.xls,.docx,.doc">@error('files.*')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                            <div class="col-md-4 text-end"><button type="submit" class="btn btn-primary w-100"><i class="mdi mdi-send"></i> ส่งข้อความ</button></div>
                        </div>
                    </div>
                </form>
            @else
                <div class="alert alert-secondary mb-0"><i class="mdi mdi-lock"></i><div>เรื่องนี้ปิดแล้ว หากยังมีปัญหา กรุณา <a href="{{ route('tickets.create', ['category' => $t['category'], 'labour_ids' => array_column($t['labours'] ?? [], 'id')]) }}">แจ้งเรื่องใหม่</a></div></div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="card mb-3">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-information text-info"></i> รายละเอียด</h5></div>
                <div class="card-body">
                    <dl class="kv mb-0">
                        <dt>เลขที่</dt><dd class="text-mono">{{ $t['number'] }}</dd>
                        <dt>ประเภท</dt><dd>{{ $t['category_label'] }}</dd>
                        <dt>ความเร่งด่วน</dt><dd>{{ $t['priority_label'] }}</dd>
                        <dt>สถานะ</dt><dd><span class="badge-soft badge-soft-{{ $t['status_color'] }}">{{ $t['status_label'] }}</span></dd>
                        @php $ls = $t['labours'] ?? ($t['labour'] ? [$t['labour']] : []); @endphp
                        <dt>แรงงาน{{ count($ls) > 1 ? ' (' . count($ls) . ')' : '' }}</dt><dd>@forelse ($ls as $l)<div class="{{ $loop->last ? '' : 'mb-1' }}"><a href="{{ route('workers.show', $l['id']) }}">{{ $l['full_name'] }}</a> <span class="text-mono text-3 small">{{ $l['passport_number'] }}</span></div>@empty<span class="text-3">ไม่ระบุ</span>@endforelse</dd>
                        <dt>ผู้รับผิดชอบ</dt><dd>{{ $t['assignee'] ?: 'รอมอบหมาย' }}</dd>
                        <dt>แจ้งเมื่อ</dt><dd>{{ fmt_datetime($t['created_at']) }}</dd>
                        <dt>ล่าสุด</dt><dd>{{ fmt_datetime($t['last_message_at']) }}</dd>
                        @if ($t['resolved_at'])<dt>แก้ไขเมื่อ</dt><dd>{{ fmt_datetime($t['resolved_at']) }}</dd>@endif
                        @if ($t['closed_at'])<dt>ปิดเมื่อ</dt><dd>{{ fmt_datetime($t['closed_at']) }}</dd>@endif
                    </dl>
                </div>
                @if ($t['can_close'])
                    <div class="card-footer">
                        <form method="POST" action="{{ route('tickets.close', $t['id']) }}" data-confirm="ปิดเรื่อง {{ $t['number'] }}? หลังปิดจะตอบกลับในเรื่องนี้ไม่ได้อีก" data-confirm-title="ยืนยันการปิดเรื่อง" data-confirm-ok="ปิดเรื่อง">
                            @csrf
                            <button type="submit" class="btn btn-soft w-100"><i class="mdi mdi-check"></i> {{ $t['status'] === 'resolved' ? 'ยืนยันว่าแก้ไขแล้ว ปิดเรื่อง' : 'ปิดเรื่อง (ไม่ต้องดำเนินการแล้ว)' }}</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
