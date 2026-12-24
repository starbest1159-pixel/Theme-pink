<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>เข้าสู่ระบบ · {{ config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600&family=Prompt:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
</head>
<body>
<div class="login-wrap">
    <section class="login-art">
        <h1>จัดการหนัง สมาชิก และยอดขาย ในที่เดียว</h1>
        <p class="mb-0">ระบบหลังบ้านสำหรับทีมงานเท่านั้น</p>
    </section>
    <section class="login-form">
        <form method="POST" action="{{ route('login.attempt') }}">
            @csrf
            <h2 class="h4 mb-1 font-display">เข้าสู่ระบบ</h2>
            <p class="text-muted mb-4">กรอกอีเมลและรหัสผ่านของผู้ดูแลระบบ</p>

            <div class="mb-3">
                <label class="form-label" for="email">อีเมล</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                       class="form-control @error('email') is-invalid @enderror">
                @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">รหัสผ่าน</label>
                <input id="password" type="password" name="password" required autocomplete="current-password"
                       class="form-control @error('password') is-invalid @enderror">
                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" value="1">
                <label class="form-check-label" for="remember">จดจำการเข้าสู่ระบบ</label>
            </div>
            <button class="btn btn-primary w-100 py-2" type="submit">เข้าสู่ระบบ</button>
        </form>
    </section>
</div>
</body>
</html>
