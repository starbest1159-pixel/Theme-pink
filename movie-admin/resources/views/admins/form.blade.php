@extends('layouts.admin')
@php $isEdit = $admin->exists; @endphp
@section('title', $isEdit ? 'แก้ไขผู้ดูแลระบบ' : 'เพิ่มผู้ดูแลระบบ')
@section('content')
<form method="POST" class="panel" style="max-width:640px" action="{{ $isEdit ? route('admins.update', $admin) : route('admins.store') }}">
    @csrf @if($isEdit) @method('PUT') @endif
    <div class="panel-body row g-3">
        <div class="col-md-6">
            <label class="form-label" for="name">ชื่อ *</label>
            <input id="name" name="name" required value="{{ old('name', $admin->name) }}" class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="phone">เบอร์โทร</label>
            <input id="phone" name="phone" value="{{ old('phone', $admin->phone) }}" class="form-control @error('phone') is-invalid @enderror">
            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="email">อีเมล (ใช้เข้าสู่ระบบ) *</label>
            <input id="email" type="email" name="email" required value="{{ old('email', $admin->email) }}"
                   data-dup="admin.email" data-ignore="{{ $admin->id }}" class="form-control @error('email') is-invalid @enderror">
            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="role">บทบาท *</label>
            <select id="role" name="role" class="form-select">
                @foreach(\App\Models\User::ROLES as $k => $v)<option value="{{ $k }}" @selected(old('role', $admin->role) === $k)>{{ $v }}</option>@endforeach
            </select>
            <div class="form-text">ผู้ดูแลเนื้อหาจะจัดการผู้ดูแลระบบและดูบันทึกกิจกรรมไม่ได้</div>
        </div>
        @unless($isEdit)
        <div class="col-md-6">
            <label class="form-label" for="password">รหัสผ่าน *</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
            <div class="form-text">อย่างน้อย 8 ตัวอักษร</div>
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        @endunless
        <div class="col-12 form-check form-switch ms-2">
            <input class="form-check-input" type="checkbox" role="switch" id="is_active" name="is_active" value="1" @checked(old('is_active', $admin->is_active))>
            <label class="form-check-label" for="is_active">เปิดใช้งานบัญชี</label>
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button type="submit" data-once class="btn btn-primary px-4">บันทึก</button>
        <a href="{{ route('admins.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
