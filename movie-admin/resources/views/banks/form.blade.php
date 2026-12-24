@extends('layouts.admin')
@php $isEdit = $bank->exists; @endphp
@section('title', $isEdit ? 'แก้ไขบัญชีธนาคาร' : 'เพิ่มบัญชีธนาคาร')
@section('content')
<form method="POST" class="panel" style="max-width:640px" action="{{ $isEdit ? route('banks.update', $bank) : route('banks.store') }}">
    @csrf @if($isEdit) @method('PUT') @endif
    <div class="panel-body row g-3">
        <div class="col-md-6">
            <label class="form-label" for="bank_name">ธนาคาร *</label>
            <input id="bank_name" name="bank_name" required value="{{ old('bank_name', $bank->bank_name) }}" class="form-control @error('bank_name') is-invalid @enderror">
            @error('bank_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="branch">สาขา</label>
            <input id="branch" name="branch" value="{{ old('branch', $bank->branch) }}" class="form-control">
        </div>
        <div class="col-12">
            <label class="form-label" for="account_name">ชื่อบัญชี *</label>
            <input id="account_name" name="account_name" required value="{{ old('account_name', $bank->account_name) }}" class="form-control @error('account_name') is-invalid @enderror">
            @error('account_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="account_no">เลขที่บัญชี *</label>
            <input id="account_no" name="account_no" required inputmode="numeric" value="{{ old('account_no', $bank->account_no) }}" class="form-control @error('account_no') is-invalid @enderror">
            @error('account_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12 form-check form-switch ms-2">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $bank->is_active))>
            <label class="form-check-label" for="is_active">เปิดใช้งานบัญชีนี้</label>
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button type="submit" data-once class="btn btn-primary px-4">บันทึก</button>
        <a href="{{ route('banks.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
