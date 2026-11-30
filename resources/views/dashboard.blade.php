@extends('layouts.app')

@section('title', 'ภาพรวม')
@section('crumb', $d['company']['name'] ?? '')

@section('content')
    @php
        $s = $d['summary'];
        $colors = ['visa' => '#2563eb', 'passport' => '#7c3aed', 'work' => '#ea580c', 'ninety' => '#16a34a'];
        $tl = $d['timeline'];
    @endphp
    <div class="page-header">
        <div>
            <h1>{{ $d['company']['name'] }}</h1>
            <p class="lead-sm">{{ $d['company']['name_en'] ?: '' }} ข้อมูล ณ {{ fmt_datetime($d['generated_at']) }}</p>
        </div>
        <div class="actions"><a href="{{ route('workers') }}" class="btn btn-primary"><i class="mdi mdi-account-multiple"></i> ดูรายชื่อแรงงาน</a></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3"><a href="{{ route('workers', ['status' => 'job']) }}" class="card stat-card text-reset h-100"><span class="ic ic-success"><i class="mdi mdi-briefcase"></i></span><div><div class="v">{{ number_format($s['job']) }}</div><div class="l">กำลังทำงาน</div></div></a></div>
        <div class="col-6 col-md-3"><a href="#expiring" class="card stat-card text-reset h-100"><span class="ic ic-warning"><i class="mdi mdi-clock-alert"></i></span><div><div class="v">{{ number_format($d['expiring_total']) }}</div><div class="l">เอกสารใกล้หมดอายุ</div></div></a></div>
        <div class="col-6 col-md-3"><a href="#overdue" class="card stat-card text-reset h-100"><span class="ic ic-{{ $d['overdue_total'] > 0 ? 'danger' : 'success' }}"><i class="mdi mdi-alert-octagon"></i></span><div><div class="v">{{ number_format($d['overdue_total']) }}</div><div class="l">เอกสารเลยกำหนดแล้ว</div></div></a></div>
        <div class="col-6 col-md-3"><a href="{{ route('workers', ['status' => 'all']) }}" class="card stat-card text-reset h-100"><span class="ic ic-info"><i class="mdi mdi-account-multiple"></i></span><div><div class="v">{{ number_format($s['total']) }}</div><div class="l">ทั้งหมด (ลาออก {{ number_format($s['resign']) }} · หลบหนี {{ number_format($s['escape']) }})</div></div></a></div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-6" id="expiring">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-clock-alert text-warning"></i> ใกล้หมดอายุ (คนที่ทำงานอยู่)</h5></div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach ($d['expiring'] as $type => $e)
                            <div class="col-6">
                                <a href="{{ route('workers', ['expiring' => $type, 'within' => $e['within_days'], 'sort' => $type . '_end']) }}" class="card text-reset h-100 p-3 {{ $e['count'] > 0 ? 'border-warning' : '' }}" style="border-left-width:4px">
                                    <div class="sub">{{ $e['label']['th'] }} · ภายใน {{ $e['within_days'] }} วัน</div>
                                    <div class="fs-3 fw-bold {{ $e['count'] > 0 ? 'text-warning' : 'text-success' }}">{{ number_format($e['count']) }}</div>
                                    <div class="sub">{{ $e['count'] > 0 ? 'กดเพื่อดูรายชื่อ' : 'ไม่มีรายการ' }}</div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6" id="overdue">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title"><i class="mdi mdi-alert-octagon text-danger"></i> เลยกำหนดแล้วแต่ยังทำงานอยู่</h5></div>
                <div class="card-body">
                    <div class="row g-2">
                        @foreach ($d['overdue'] as $type => $o)
                            <div class="col-6">
                                <a href="{{ route('workers', ['expired' => $type, 'sort' => $type . '_end']) }}" class="card text-reset h-100 p-3 {{ $o['count'] > 0 ? 'border-danger' : '' }}" style="border-left-width:4px">
                                    <div class="sub">{{ $o['label']['th'] }}</div>
                                    <div class="fs-3 fw-bold {{ $o['count'] > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($o['count']) }}</div>
                                    <div class="sub">{{ $o['count'] > 0 ? 'ต้องรีบดำเนินการ' : 'ไม่มีรายการค้าง' }}</div>
                                </a>
                            </div>
                        @endforeach
                    </div>
                    <div class="text-2 small mt-2"><i class="mdi mdi-information-outline"></i> ถ้าคนไหนพ้นสภาพแล้ว แจ้ง The Importer 168 เพื่อปรับสถานะ ตัวเลขจะลดลงเอง</div>
                </div>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header flex-wrap"><h5 class="card-title"><i class="mdi mdi-chart-bar text-primary"></i> งานต่ออายุล่วงหน้า 6 เดือน</h5><span class="text-2 small ms-auto">รวม {{ number_format(array_sum($tl['totals'])) }} รายการ · กดที่แท่งเพื่อดูรายชื่อ</span></div>
                <div class="card-body">
                    @if (array_sum($tl['totals']) === 0)
                        <div class="empty-state"><i class="mdi mdi-calendar-check"></i><div class="fw-semibold mt-2">ไม่มีเอกสารครบกำหนดใน 6 เดือนข้างหน้า</div></div>
                    @else
                        <div style="height:280px"><canvas id="chTimeline"></canvas></div>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.min.js"></script>
<script>
(function () {
    var el = document.getElementById('chTimeline'); if (!el || typeof Chart === 'undefined') return;
    var tl = @json($tl), LABELS = @json(collect($d['expiring'])->map(fn ($e) => $e['label']['th'])), COLORS = @json($colors), LIST = @json(route('workers'));
    var css = getComputedStyle(document.documentElement), v = function (n, f) { return css.getPropertyValue(n).trim() || f; };
    Chart.defaults.color = v('--text-2', '#64748b'); Chart.defaults.borderColor = v('--border', '#e2e8f0'); Chart.defaults.font.family = v('--font-sans', 'sans-serif');
    function monthRange(key) { var y = +key.slice(0, 4), m = +key.slice(5, 7), last = new Date(y, m, 0).getDate(); return [key + '-01', key + '-' + String(last).padStart(2, '0')]; }
    new Chart(el, { type: 'bar',
        data: { labels: tl.labels, datasets: Object.keys(COLORS).map(function (t) { return { label: LABELS[t], data: tl.series[t], backgroundColor: COLORS[t], borderRadius: 3, stack: 'a', _type: t }; }) },
        options: { maintainAspectRatio: false, responsive: true,
            scales: { x: { stacked: true, grid: { display: false } }, y: { stacked: true, beginAtZero: true, ticks: { precision: 0 } } },
            plugins: { legend: { labels: { boxWidth: 12, usePointStyle: true } }, tooltip: { callbacks: { footer: function (items) { return 'รวม ' + tl.totals[items[0].dataIndex] + ' รายการ'; } } } },
            onClick: function (e, els) { if (!els.length) return; var ds = this.data.datasets[els[0].datasetIndex], r = monthRange(tl.keys[els[0].index]);
                var within = Math.max(1, Math.round((new Date(r[1]) - new Date()) / 86400000)); location.href = LIST + '?expiring=' + ds._type + '&within=' + within + '&sort=' + ds._type + '_end'; },
            onHover: function (e, els) { e.native.target.style.cursor = els.length ? 'pointer' : 'default'; } } });
})();
</script>
@endpush
