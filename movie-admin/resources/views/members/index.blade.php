@extends('layouts.admin')
@section('title', 'สมาชิก')
@section('content')
<div class="panel">
    <div class="panel-head">
        <form class="d-flex flex-wrap gap-2 flex-grow-1" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="ค้นหาชื่อ อีเมล เบอร์โทร">
            <select name="status" class="form-select" style="max-width:160px">
                <option value="">ทุกสถานะ</option>
                @foreach(\App\Models\Member::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select>
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> ค้นหา</button>
        </form>
        <a href="{{ route('members.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-download"></i> ส่งออก CSV</a>
        <a href="{{ route('members.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> เพิ่มสมาชิก</a>
    </div>
    @if($members->isEmpty())
        <div class="empty"><i class="bi bi-people"></i>ไม่พบสมาชิก</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th>ชื่อ-นามสกุล</th><th>อีเมล</th><th>เบอร์โทร</th><th class="text-end">คำสั่งซื้อ</th><th>สถานะ</th><th>สมัครเมื่อ</th><th style="width:140px"></th></tr></thead>
            <tbody>
            @foreach($members as $m)
                <tr>
                    <td><a class="fw-medium" href="{{ route('members.show', $m) }}">{{ $m->full_name }}</a></td>
                    <td>{{ $m->email }}</td>
                    <td>{{ $m->phone }}</td>
                    <td class="text-end">{{ $m->orders_count }}</td>
                    <td><x-badge :tone="$m->status === 'active' ? 'ok' : 'bad'">{{ \App\Models\Member::STATUSES[$m->status] }}</x-badge></td>
                    <td>{{ $m->created_at->format('d/m/Y') }}</td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('members.edit', $m) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="POST" action="{{ route('members.destroy', $m) }}" data-confirm="ลบสมาชิก &quot;{{ $m->full_name }}&quot; ?">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="panel-body d-flex justify-content-between flex-wrap gap-2">
        <small class="text-muted">ทั้งหมด {{ number_format($members->total()) }} คน</small>{{ $members->links() }}
    </div>
    @endif
</div>
@endsection
