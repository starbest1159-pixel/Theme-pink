@extends('layouts.admin')
@section('title', 'ผู้ดูแลระบบ')
@section('content')
<div class="panel">
    <div class="panel-head">
        <form class="d-flex gap-2 flex-grow-1" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="ค้นหาชื่อหรืออีเมล">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> ค้นหา</button>
        </form>
        <a href="{{ route('admins.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> เพิ่มผู้ดูแล</a>
    </div>
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>ชื่อ</th><th>อีเมล</th><th>เบอร์โทร</th><th>บทบาท</th><th>สถานะ</th><th>เข้าสู่ระบบล่าสุด</th><th style="width:170px"></th></tr></thead>
        <tbody>
        @foreach($admins as $a)
            <tr>
                <td class="fw-medium">{{ $a->name }} @if($a->id === auth()->id())<x-badge tone="info">คุณ</x-badge>@endif</td>
                <td>{{ $a->email }}</td><td>{{ $a->phone }}</td>
                <td>{{ $a->role_label }}</td>
                <td><x-badge :tone="$a->is_active ? 'ok' : 'mute'">{{ $a->is_active ? 'ใช้งาน' : 'ปิดใช้งาน' }}</x-badge></td>
                <td>{{ optional($a->last_login_at)->diffForHumans() ?: '—' }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('admins.edit', $a) }}" class="btn btn-sm btn-outline-secondary" title="แก้ไข"><i class="bi bi-pencil"></i></a>
                    <a href="{{ route('admins.password', $a) }}" class="btn btn-sm btn-outline-secondary" title="รีเซ็ตรหัสผ่าน"><i class="bi bi-key"></i></a>
                    @if($a->id !== auth()->id())
                    <form class="d-inline" method="POST" action="{{ route('admins.destroy', $a) }}" data-confirm="ลบผู้ดูแล &quot;{{ $a->name }}&quot; ?">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger" title="ลบ"><i class="bi bi-trash"></i></button></form>
                    @endif
                </td>
            </tr>
        @endforeach
        </tbody></table></div>
    <div class="panel-body">{{ $admins->links() }}</div>
</div>
@endsection
