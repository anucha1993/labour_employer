@extends('layouts.app')

@section('title', 'รายงาน')

@section('content')
    @php
        $icons = ['workers' => 'mdi-account-multiple', 'expiring' => 'mdi-clock-alert', 'expired' => 'mdi-alert-octagon', 'ninety' => 'mdi-calendar-clock', 'monthly' => 'mdi-chart-bar'];
        $colors = ['workers' => 'primary', 'expiring' => 'warning', 'expired' => 'danger', 'ninety' => 'success', 'monthly' => 'info'];
    @endphp
    <div class="page-header">
        <div><h1>รายงาน</h1><p class="lead-sm">ออกเป็น Excel หรือ PDF เฉพาะข้อมูลของบริษัทคุณ ไฟล์ดาวน์โหลดได้ภายใน 15 นาที</p></div>
    </div>
    <div class="row g-3">
        @foreach ($cat['types'] as $t)
            <div class="col-md-6 col-xl-4">
                <form method="POST" action="{{ route('reports.make') }}" class="card h-100" target="_blank" data-no-loader>
                    @csrf
                    <input type="hidden" name="type" value="{{ $t['type'] }}">
                    <div class="card-body">
                        <div class="d-flex align-items-center gap-2 mb-2"><span class="stat-card-ic ic-{{ $colors[$t['type']] }}"><i class="mdi {{ $icons[$t['type']] }} fs-4 text-{{ $colors[$t['type']] }}"></i></span><h5 class="card-title mb-0">{{ $t['label'] }}</h5></div>
                        <p class="text-2 small">{{ $t['desc'] }}</p>
                        @if (in_array('status', $t['params'], true))
                            <div class="mb-2"><label class="form-label small" for="status_{{ $t['type'] }}">สถานะ</label><select class="form-select form-select-sm" name="status" id="status_{{ $t['type'] }}"><option value="job">ทำงานอยู่</option><option value="resign">ลาออก</option><option value="escape">หลบหนี</option><option value="all">ทุกสถานะ</option></select></div>
                        @endif
                        @if (in_array('doc', $t['params'], true))
                            <div class="mb-2"><label class="form-label small" for="doc_{{ $t['type'] }}">เอกสาร</label><select class="form-select form-select-sm" name="doc" id="doc_{{ $t['type'] }}">@foreach ($cat['docs'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                        @endif
                        @if (in_array('within', $t['params'], true))
                            <div class="mb-2"><label class="form-label small" for="within_{{ $t['type'] }}">ภายใน</label><select class="form-select form-select-sm" name="within" id="within_{{ $t['type'] }}"><option value="">ตามระยะเตือนของแต่ละเอกสาร (วีซ่า {{ $cat['thresholds']['visa'] ?? 90 }} / พาสปอร์ต {{ $cat['thresholds']['passport'] ?? 90 }} / ใบอนุญาต {{ $cat['thresholds']['work'] ?? 30 }} / 90 วัน {{ $cat['thresholds']['ninety'] ?? 15 }} วัน)</option>@foreach ([30, 60, 90, 180] as $d)<option value="{{ $d }}">{{ $d }} วัน</option>@endforeach</select></div>
                        @endif
                    </div>
                    <div class="card-footer d-flex gap-2 align-items-center">
                        <select class="form-select form-select-sm" name="format" style="max-width:110px" aria-label="รูปแบบ">@foreach ($cat['formats'] as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                        <button type="submit" class="btn btn-primary btn-sm ms-auto"><i class="mdi mdi-download"></i> ออกรายงาน</button>
                    </div>
                </form>
            </div>
        @endforeach
    </div>
@endsection
