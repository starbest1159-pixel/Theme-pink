@extends('layouts.admin')
@section('title', $member->full_name)
@section('content')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="panel">
            <div class="panel-head"><h2>ข้อมูลสมาชิก</h2><a href="{{ route('members.edit', $member) }}" class="ms-auto btn btn-sm btn-outline-secondary">แก้ไข</a></div>
            <dl class="panel-body mb-0">
                <dt class="text-muted fw-normal">อีเมล</dt><dd>{{ $member->email }}</dd>
                <dt class="text-muted fw-normal">เบอร์โทร</dt><dd>{{ $member->phone ?: '—' }}</dd>
                <dt class="text-muted fw-normal">วันเกิด</dt><dd>{{ optional($member->birthday)->format('d/m/Y') ?: '—' }}</dd>
                <dt class="text-muted fw-normal">เพศ</dt><dd>{{ \App\Models\Member::GENDERS[$member->gender] ?? '—' }}</dd>
                <dt class="text-muted fw-normal">ที่อยู่</dt><dd>{{ $member->address ?: '—' }}</dd>
                <dt class="text-muted fw-normal">สถานะ</dt><dd class="mb-0"><x-badge :tone="$member->status === 'active' ? 'ok' : 'bad'">{{ \App\Models\Member::STATUSES[$member->status] }}</x-badge></dd>
            </dl>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="panel">
            <div class="panel-head"><h2>ประวัติคำสั่งซื้อ</h2></div>
            <div class="table-responsive"><table class="table table-hover">
                <thead><tr><th>เลขที่</th><th>หนัง</th><th class="text-end">ยอดเงิน</th><th>สถานะ</th><th>วันที่</th></tr></thead>
                <tbody>
                @forelse($orders as $o)
                    <tr><td><a href="{{ route('orders.show', $o) }}">{{ $o->order_no }}</a></td><td>{{ $o->movie?->title }}</td>
                        <td class="text-end">฿{{ number_format($o->amount, 2) }}</td><td>@include('orders._status', ['status' => $o->status])</td>
                        <td>{{ $o->created_at->format('d/m/Y') }}</td></tr>
                @empty
                    <tr><td colspan="5"><div class="empty">ยังไม่มีคำสั่งซื้อ</div></td></tr>
                @endforelse
                </tbody></table></div>
        </div>
    </div>
</div>
@endsection
