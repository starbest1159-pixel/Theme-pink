@extends('layouts.admin')
@section('title', 'คำสั่งซื้อ '.$order->order_no)
@section('content')
<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel">
            <div class="panel-head"><h2>รายละเอียด</h2><span class="ms-auto">@include('orders._status', ['status' => $order->status])</span></div>
            <div class="panel-body d-flex gap-3">
                <img class="poster poster-md flex-shrink-0" src="{{ $order->movie?->poster_url }}" alt="">
                <dl class="mb-0 flex-grow-1">
                    <dt class="text-muted fw-normal">หนัง</dt><dd class="fw-medium">{{ $order->movie?->title }}</dd>
                    <dt class="text-muted fw-normal">สมาชิก</dt><dd><a href="{{ route('members.show', $order->member) }}">{{ $order->member->full_name }}</a></dd>
                    <dt class="text-muted fw-normal">ประเภท / ยอดเงิน</dt><dd>{{ \App\Models\Order::TYPES[$order->type] }} · ฿{{ number_format($order->amount, 2) }}</dd>
                    <dt class="text-muted fw-normal">บัญชีรับโอน</dt><dd>{{ $order->bank ? $order->bank->bank_name.' '.$order->bank->account_no : '—' }}</dd>
                    <dt class="text-muted fw-normal">สร้างเมื่อ</dt><dd>{{ $order->created_at->format('d/m/Y H:i') }}</dd>
                    <dt class="text-muted fw-normal">ชำระเมื่อ</dt><dd>{{ optional($order->paid_at)->format('d/m/Y H:i') ?: '—' }}</dd>
                    <dt class="text-muted fw-normal">หมดสิทธิ์ดู</dt><dd>{{ optional($order->expires_at)->format('d/m/Y H:i') ?: '—' }}</dd>
                    <dt class="text-muted fw-normal">หมายเหตุ</dt><dd class="mb-0">{{ $order->note ?: '—' }}</dd>
                </dl>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <form method="POST" action="{{ route('orders.status', $order) }}" class="panel mb-3">
            @csrf @method('PATCH')
            <div class="panel-head"><h2>อัปเดตสถานะ</h2></div>
            <div class="panel-body">
                <label class="form-label" for="status">สถานะ</label>
                <select id="status" name="status" class="form-select mb-3">
                    @foreach(\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected($order->status === $k)>{{ $v }}</option>@endforeach
                </select>
                <label class="form-label" for="note">หมายเหตุ</label>
                <textarea id="note" name="note" rows="3" class="form-control mb-3">{{ old('note', $order->note) }}</textarea>
                <button class="btn btn-primary" data-once>บันทึกสถานะ</button>
            </div>
        </form>
        @if($order->status !== 'paid')
        <form method="POST" action="{{ route('orders.destroy', $order) }}" data-confirm="ลบคำสั่งซื้อ {{ $order->order_no }} ?">
            @csrf @method('DELETE')<button class="btn btn-outline-danger"><i class="bi bi-trash"></i> ลบคำสั่งซื้อ</button>
        </form>
        @endif
    </div>
</div>
@endsection
