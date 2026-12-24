<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'ภาพรวม') · {{ config('app.name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans+Thai:wght@400;500;600&family=Prompt:wght@500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/admin.css') }}" rel="stylesheet">
    @stack('head')
</head>
<body>
@php
    $me = auth()->user();
    $nav = function (string $pattern) { return request()->routeIs($pattern) ? 'active' : ''; };
    $pendingOrders = \App\Models\Order::where('status', 'pending')->count();
@endphp

<aside class="sidebar" id="sidebar">
    <a href="{{ route('dashboard') }}" class="brand"><i class="bi bi-film"></i> Movie Admin</a>
    <nav class="nav flex-column pb-3">
        <a class="nav-link {{ $nav('dashboard') }}" href="{{ route('dashboard') }}"><i class="bi bi-speedometer2"></i> ภาพรวม</a>

        <div class="nav-group">เนื้อหา</div>
        <a class="nav-link {{ $nav('movies.*') }}" href="{{ route('movies.index') }}"><i class="bi bi-camera-reels"></i> หนัง</a>
        <a class="nav-link {{ $nav('genres.*') }}" href="{{ route('genres.index') }}"><i class="bi bi-tags"></i> หมวดหมู่</a>
        <a class="nav-link {{ $nav('news.*') }}" href="{{ route('news.index') }}"><i class="bi bi-megaphone"></i> ข่าวและประกาศ</a>

        <div class="nav-group">ลูกค้าและการเงิน</div>
        <a class="nav-link {{ $nav('members.*') }}" href="{{ route('members.index') }}"><i class="bi bi-people"></i> สมาชิก</a>
        <a class="nav-link {{ $nav('orders.*') }}" href="{{ route('orders.index') }}"><i class="bi bi-receipt"></i> คำสั่งซื้อ
            @if($pendingOrders)<span class="badge text-bg-danger">{{ $pendingOrders }}</span>@endif
        </a>
        <a class="nav-link {{ $nav('banks.*') }}" href="{{ route('banks.index') }}"><i class="bi bi-bank"></i> บัญชีธนาคาร</a>

        @if($me->isSuperAdmin())
            <div class="nav-group">ระบบ</div>
            <a class="nav-link {{ $nav('admins.*') }}" href="{{ route('admins.index') }}"><i class="bi bi-shield-lock"></i> ผู้ดูแลระบบ</a>
            <a class="nav-link {{ $nav('logs.*') }}" href="{{ route('logs.index') }}"><i class="bi bi-clock-history"></i> บันทึกกิจกรรม</a>
        @endif
    </nav>
</aside>

<div class="main">
    <header class="topbar">
        <button class="btn btn-light d-lg-none" id="sidebarToggle" aria-label="เปิดเมนู"><i class="bi bi-list"></i></button>
        <h1 class="page-title">@yield('title', 'ภาพรวม')</h1>
        <div class="ms-auto dropdown">
            <button class="btn btn-light d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="bi bi-person-circle"></i>
                <span class="d-none d-sm-inline">{{ $me->name }}</span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li><span class="dropdown-item-text small text-muted">{{ $me->role_label }}</span></li>
                <li><a class="dropdown-item" href="{{ route('profile') }}"><i class="bi bi-person me-2"></i>โปรไฟล์และรหัสผ่าน</a></li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>ออกจากระบบ</button>
                    </form>
                </li>
            </ul>
        </div>
    </header>

    <main class="content">
        @yield('content')
    </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.14.5/dist/sweetalert2.all.min.js"></script>
<script>
    window.__flash = @json(['success' => session('success'), 'error' => session('error')]);
    window.__dupUrl = @json(route('check-duplicate'));
</script>
<script src="{{ asset('js/admin.js') }}"></script>
@stack('scripts')
</body>
</html>
