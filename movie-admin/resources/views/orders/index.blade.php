@extends('layouts.admin')
@section('title', 'คำสั่งซื้อ')
@section('content')
<div class="d-flex flex-wrap gap-2 mb-3">
    <a href="{{ route('orders.index') }}" class="btn btn-sm {{ request('status') ? 'btn-outline-secondary' : 'btn-dark' }}">ทั้งหมด</a>
    @foreach(\App\Models\Order::STATUSES as $k => $v)
        <a href="{{ route('orders.index', ['status' => $k]) }}" class="btn btn-sm {{ request('status') === $k ? 'btn-dark' : 'btn-outline-secondary' }}">{{ $v }} <span class="ms-1 opacity-75">{{ $counts[$k] ?? 0 }}</span></a>
    @endforeach
</div>
<div class="panel">
    <div class="panel-head">
        <form class="d-flex flex-wrap gap-2 flex-grow-1" method="GET">
            <input type="hidden" name="status" value="{{ request('status') }}">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:240px" placeholder="เลขที่ สมาชิก หรือชื่อหนัง">
            <input type="date" name="from" value="{{ request('from') }}" class="form-control" style="max-width:160px" aria-label="ตั้งแต่วันที่">
            <input type="date" name="to" value="{{ request('to') }}" class="form-control" style="max-width:160px" aria-label="ถึงวันที่">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> ค้นหา</button>
        </form>
        <a href="{{ route('orders.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-download"></i> ส่งออก CSV</a>
        <a href="{{ route('orders.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> สร้างคำสั่งซื้อ</a>
    </div>
    @if($orders->isEmpty())
        <div class="empty"><i class="bi bi-receipt"></i>ไม่พบคำสั่งซื้อ</div>
    @else
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>เลขที่</th><th>สมาชิก</th><th>หนัง</th><th>ประเภท</th><th class="text-end">ยอดเงิน</th><th>สถานะ</th><th>สร้างเมื่อ</th><th></th></tr></thead>
        <tbody>
        @foreach($orders as $o)
            <tr>
                <td><a class="fw-medium" href="{{ route('orders.show', $o) }}">{{ $o->order_no }}</a></td>
                <td>{{ $o->member?->full_name }}</td>
                <td>{{ $o->movie?->title }}</td>
                <td>{{ \App\Models\Order::TYPES[$o->type] ?? $o->type }}</td>
                <td class="text-end">฿{{ number_format($o->amount, 2) }}</td>
                <td>@include('orders._status', ['status' => $o->status])</td>
                <td>{{ $o->created_at->format('d/m/Y H:i') }}</td>
                <td class="text-end"><a href="{{ route('orders.show', $o) }}" class="btn btn-sm btn-outline-secondary">เปิด</a></td>
            </tr>
        @endforeach
        </tbody></table></div>
    <div class="panel-body d-flex justify-content-between flex-wrap gap-2"><small class="text-muted">ทั้งหมด {{ number_format($orders->total()) }} รายการ</small>{{ $orders->links() }}</div>
    @endif
</div>
@endsection
