@extends('layouts.app')

@section('title', 'เลือกบริษัท')
@section('crumb', 'มุมมองเจ้าหน้าที่')

@section('content')
    <div class="page-header">
        <div><h1>เลือกบริษัทที่ต้องการดู</h1><p class="lead-sm">คุณกำลังใช้มุมมองนายจ้างในฐานะเจ้าหน้าที่ The Importer 168 ทุกการดู/ดาวน์โหลดถูกบันทึกในชื่อของคุณ</p></div>
    </div>
    <div class="card">
        <form method="GET" action="{{ route('companies') }}" class="card-body pb-0">
            <div class="row g-2">
                <div class="col-md-6"><div class="input-group"><span class="input-group-text bg-transparent border-end-0"><i class="mdi mdi-magnify"></i></span><input type="search" name="q" class="form-control border-start-0" placeholder="ค้นหาชื่อบริษัท" value="{{ $q }}" autofocus></div></div>
                <div class="col-md-3 d-flex gap-2"><button type="submit" class="btn btn-primary"><i class="mdi mdi-magnify"></i> ค้นหา</button>@if ($q)<a href="{{ route('companies') }}" class="btn btn-soft"><i class="mdi mdi-refresh"></i></a>@endif</div>
            </div>
        </form>
        @if (! $companies)
            <div class="empty-state"><i class="mdi mdi-domain"></i><div class="fw-semibold mt-2">ไม่พบบริษัท</div></div>
        @else
            <div class="table-wrap mt-3"><table class="table table-modern mb-0">
                <thead><tr><th>บริษัท</th><th class="text-end">ทำงานอยู่</th><th class="text-end d-none d-md-table-cell">ทั้งหมด</th><th>สถานะ</th><th></th></tr></thead>
                <tbody>
                @foreach ($companies as $c)
                    <tr>
                        <td class="fw-name">{{ $c['name'] }}@if ($c['name_en'])<div class="sub">{{ $c['name_en'] }}</div>@endif</td>
                        <td class="text-end">{{ number_format($c['working']) }}</td>
                        <td class="text-end d-none d-md-table-cell text-2">{{ number_format($c['total']) }}</td>
                        <td><span class="badge-soft badge-soft-{{ $c['status'] === 'disable' ? 'secondary' : 'success' }}">{{ $c['status'] === 'disable' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}</span></td>
                        <td class="td-actions"><form method="POST" action="{{ route('companies.select', $c['id']) }}">@csrf<button type="submit" class="btn btn-primary btn-sm"><i class="mdi mdi-eye"></i> ดูบริษัทนี้</button></form></td>
                    </tr>
                @endforeach
                </tbody>
            </table></div>
            <div class="table-footer text-2 small">แสดง {{ count($companies) }} บริษัท{{ count($companies) >= 50 ? ' (50 รายการแรก พิมพ์ค้นหาเพื่อหาบริษัทอื่น)' : '' }}</div>
        @endif
    </div>
@endsection
