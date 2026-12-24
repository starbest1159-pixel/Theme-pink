@extends('layouts.admin')
@php $isEdit = $member->exists; @endphp
@section('title', $isEdit ? 'แก้ไขสมาชิก' : 'เพิ่มสมาชิก')
@section('content')
<form method="POST" class="panel" style="max-width:820px" action="{{ $isEdit ? route('members.update', $member) : route('members.store') }}">
    @csrf @if($isEdit) @method('PUT') @endif
    <div class="panel-body row g-3">
        <div class="col-md-6">
            <label class="form-label" for="first_name">ชื่อ *</label>
            <input id="first_name" name="first_name" required value="{{ old('first_name', $member->first_name) }}" class="form-control @error('first_name') is-invalid @enderror">
            @error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="last_name">นามสกุล *</label>
            <input id="last_name" name="last_name" required value="{{ old('last_name', $member->last_name) }}" class="form-control @error('last_name') is-invalid @enderror">
            @error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="email">อีเมล *</label>
            <input id="email" type="email" name="email" required value="{{ old('email', $member->email) }}"
                   data-dup="member.email" data-ignore="{{ $member->id }}" class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone">เบอร์โทร</label>
            <input id="phone" name="phone" value="{{ old('phone', $member->phone) }}" class="form-control @error('phone') is-invalid @enderror">
            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="birthday">วันเกิด</label>
            <input id="birthday" type="date" name="birthday" value="{{ old('birthday', optional($member->birthday)->format('Y-m-d')) }}" class="form-control @error('birthday') is-invalid @enderror">
            @error('birthday')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="gender">เพศ</label>
            <select id="gender" name="gender" class="form-select">
                <option value="">—</option>
                @foreach(\App\Models\Member::GENDERS as $k => $v)<option value="{{ $k }}" @selected(old('gender', $member->gender) === $k)>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label" for="status">สถานะบัญชี *</label>
            <select id="status" name="status" class="form-select">
                @foreach(\App\Models\Member::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $member->status) === $k)>{{ $v }}</option>@endforeach
            </select>
        </div>
        <div class="col-12">
            <label class="form-label" for="address">ที่อยู่</label>
            <input id="address" name="address" value="{{ old('address', $member->address) }}" class="form-control">
        </div>
        <div class="col-md-6">
            <label class="form-label" for="password">{{ $isEdit ? 'รหัสผ่านใหม่' : 'รหัสผ่าน *' }}</label>
            <input id="password" type="password" name="password" autocomplete="new-password" {{ $isEdit ? '' : 'required' }} class="form-control @error('password') is-invalid @enderror">
            <div class="form-text">{{ $isEdit ? 'เว้นว่างไว้หากไม่ต้องการเปลี่ยน · ' : '' }}อย่างน้อย 8 ตัวอักษร</div>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button type="submit" data-once class="btn btn-primary px-4">บันทึก</button>
        <a href="{{ route('members.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
