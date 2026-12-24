@extends('layouts.admin')
@section('title', 'รีเซ็ตรหัสผ่าน')
@section('content')
<form method="POST" class="panel" style="max-width:520px" action="{{ route('admins.password.update', $admin) }}">
    @csrf @method('PUT')
    <div class="panel-body">
        <p>ตั้งรหัสผ่านใหม่ให้ <strong>{{ $admin->name }}</strong> ({{ $admin->email }})</p>
        <div class="mb-3">
            <label class="form-label" for="password">รหัสผ่านใหม่ *</label>
            <input id="password" type="password" name="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="mb-0">
            <label class="form-label" for="password_confirmation">ยืนยันรหัสผ่านใหม่ *</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control">
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button type="submit" data-once class="btn btn-primary px-4">บันทึกรหัสผ่านใหม่</button>
        <a href="{{ route('admins.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
