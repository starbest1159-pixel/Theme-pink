@extends('layouts.admin')
@section('title', 'โปรไฟล์ของฉัน')
@section('content')
<div class="row g-3" style="max-width:1000px">
    <div class="col-md-6">
        <form method="POST" action="{{ route('profile.update') }}" class="panel">
            @csrf @method('PUT')
            <div class="panel-head"><h2>ข้อมูลส่วนตัว</h2></div>
            <div class="panel-body">
                <div class="mb-3"><label class="form-label" for="name">ชื่อ *</label>
                    <input id="name" name="name" required value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror">
                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="email">อีเมล *</label>
                    <input id="email" type="email" name="email" required value="{{ old('email', $user->email) }}" class="form-control @error('email') is-invalid @enderror">
                    @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="phone">เบอร์โทร</label>
                    <input id="phone" name="phone" value="{{ old('phone', $user->phone) }}" class="form-control @error('phone') is-invalid @enderror">
                    @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <button class="btn btn-primary" data-once>บันทึกโปรไฟล์</button>
            </div>
        </form>
    </div>
    <div class="col-md-6">
        <form method="POST" action="{{ route('profile.password') }}" class="panel">
            @csrf @method('PUT')
            <div class="panel-head"><h2>เปลี่ยนรหัสผ่าน</h2></div>
            <div class="panel-body">
                <div class="mb-3"><label class="form-label" for="current_password">รหัสผ่านปัจจุบัน *</label>
                    <input id="current_password" type="password" name="current_password" required autocomplete="current-password" class="form-control @error('current_password') is-invalid @enderror">
                    @error('current_password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="password">รหัสผ่านใหม่ *</label>
                    <input id="password" type="password" name="password" required autocomplete="new-password" class="form-control @error('password') is-invalid @enderror">
                    @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="mb-3"><label class="form-label" for="password_confirmation">ยืนยันรหัสผ่านใหม่ *</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password" class="form-control"></div>
                <button class="btn btn-primary" data-once>เปลี่ยนรหัสผ่าน</button>
            </div>
        </form>
    </div>
</div>
@endsection
