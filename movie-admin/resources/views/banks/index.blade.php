@extends('layouts.admin')
@section('title', 'บัญชีธนาคาร')
@section('content')
<div class="panel">
    <div class="panel-head"><h2>บัญชีรับชำระเงิน</h2><a href="{{ route('banks.create') }}" class="btn btn-primary ms-auto"><i class="bi bi-plus-lg"></i> เพิ่มบัญชี</a></div>
    @if($banks->isEmpty())
        <div class="empty"><i class="bi bi-bank"></i>ยังไม่มีบัญชีธนาคาร</div>
    @else
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>ธนาคาร</th><th>ชื่อบัญชี</th><th>เลขที่บัญชี</th><th>สาขา</th><th>สถานะ</th><th style="width:110px"></th></tr></thead>
        <tbody>
        @foreach($banks as $b)
            <tr>
                <td class="fw-medium">{{ $b->bank_name }}</td><td>{{ $b->account_name }}</td><td>{{ $b->account_no }}</td><td>{{ $b->branch }}</td>
                <td><x-badge :tone="$b->is_active ? 'ok' : 'mute'">{{ $b->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน' }}</x-badge></td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('banks.edit', $b) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                    <form class="d-inline" method="POST" action="{{ route('banks.destroy', $b) }}" data-confirm="ลบบัญชี {{ $b->bank_name }} {{ $b->account_no }} ?">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        @endforeach
        </tbody></table></div>
    @endif
</div>
@endsection
