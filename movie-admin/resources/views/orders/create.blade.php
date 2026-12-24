@extends('layouts.admin')
@section('title', 'สร้างคำสั่งซื้อ')
@section('content')
<form method="POST" action="{{ route('orders.store') }}" class="panel" style="max-width:760px">
    @csrf
    <div class="panel-body row g-3">
        <div class="col-md-6">
            <label class="form-label" for="member_id">สมาชิก *</label>
            <select id="member_id" name="member_id" required class="form-select @error('member_id') is-invalid @enderror">
                <option value="">เลือกสมาชิก</option>
                @foreach($members as $m)<option value="{{ $m->id }}" @selected(old('member_id') == $m->id)>{{ $m->full_name }} ({{ $m->email }})</option>@endforeach
            </select>
            @error('member_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="movie_id">หนัง *</label>
            <select id="movie_id" name="movie_id" required class="form-select @error('movie_id') is-invalid @enderror">
                <option value="">เลือกหนัง</option>
                @foreach($movies as $m)<option value="{{ $m->id }}" data-price="{{ $m->price + 0 }}" @selected(old('movie_id') == $m->id)>{{ $m->title }} — {{ $m->price > 0 ? '฿'.number_format($m->price, 0) : 'ฟรี' }}</option>@endforeach
            </select>
            @error('movie_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="type">ประเภท *</label>
            <select id="type" name="type" class="form-select">@foreach(\App\Models\Order::TYPES as $k => $v)<option value="{{ $k }}" @selected(old('type') === $k)>{{ $v }}</option>@endforeach</select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="amount">ยอดเงิน (บาท) *</label>
            <input id="amount" type="number" min="0" step="0.01" name="amount" required value="{{ old('amount', 0) }}" class="form-control @error('amount') is-invalid @enderror">
            @error('amount')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">สถานะ *</label>
            <select id="status" name="status" class="form-select">@foreach(\App\Models\Order::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', 'pending') === $k)>{{ $v }}</option>@endforeach</select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="bank_id">โอนเข้าบัญชี</label>
            <select id="bank_id" name="bank_id" class="form-select"><option value="">—</option>
                @foreach($banks as $b)<option value="{{ $b->id }}" @selected(old('bank_id') == $b->id)>{{ $b->bank_name }} {{ $b->account_no }}</option>@endforeach</select>
        </div>
        <div class="col-md-6">
            <label class="form-label" for="expires_at">หมดสิทธิ์ดู (กรณีเช่า)</label>
            <input id="expires_at" type="datetime-local" name="expires_at" value="{{ old('expires_at') }}" class="form-control">
        </div>
        <div class="col-12">
            <label class="form-label" for="note">หมายเหตุ</label>
            <textarea id="note" name="note" rows="2" class="form-control">{{ old('note') }}</textarea>
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button type="submit" data-once class="btn btn-primary px-4">สร้างคำสั่งซื้อ</button>
        <a href="{{ route('orders.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
@push('scripts')
<script>
    // เลือกหนังแล้วเติมราคาให้อัตโนมัติ
    document.getElementById('movie_id').addEventListener('change', function () {
        var p = this.options[this.selectedIndex].dataset.price;
        if (p !== undefined) document.getElementById('amount').value = p;
    });
</script>
@endpush
