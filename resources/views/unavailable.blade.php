@extends('layouts.app')

@section('title', 'ไม่สามารถเชื่อมต่อได้')

@section('content')
    <div class="empty-state">
        <i class="mdi mdi-cloud"></i>
        <div class="fw-semibold mt-2">{{ $message ?? 'ไม่สามารถเชื่อมต่อกับระบบหลักได้ในขณะนี้' }}</div>
        <p>กรุณาลองใหม่อีกครั้งในอีกสักครู่ หากยังไม่ได้ กรุณาติดต่อ The Importer 168</p>
        <div class="mt-3"><a href="{{ url()->current() }}" class="btn btn-primary"><i class="mdi mdi-refresh"></i> ลองใหม่</a></div>
    </div>
@endsection
