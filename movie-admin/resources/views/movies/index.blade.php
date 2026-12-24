@extends('layouts.admin')
@section('title', 'จัดการหนัง')

@section('content')
<div class="panel">
    <div class="panel-head">
        <form class="d-flex flex-wrap gap-2 flex-grow-1" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="ค้นหาชื่อเรื่อง ผู้กำกับ นักแสดง">
            <select name="genre" class="form-select" style="max-width:170px">
                <option value="">ทุกหมวดหมู่</option>
                @foreach($genres as $g)<option value="{{ $g->id }}" @selected(request('genre') == $g->id)>{{ $g->name }}</option>@endforeach
            </select>
            <select name="status" class="form-select" style="max-width:160px">
                <option value="">ทุกสถานะ</option>
                @foreach(\App\Models\Movie::STATUSES as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach
            </select>
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> ค้นหา</button>
            @if(request()->hasAny(['q','genre','status']))<a href="{{ route('movies.index') }}" class="btn btn-link">ล้างตัวกรอง</a>@endif
        </form>
        <a href="{{ route('movies.export', request()->query()) }}" class="btn btn-outline-secondary"><i class="bi bi-download"></i> ส่งออก CSV</a>
        <a href="{{ route('movies.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> เพิ่มหนัง</a>
    </div>

    @if($movies->isEmpty())
        <div class="empty"><i class="bi bi-camera-reels"></i>ไม่พบหนังที่ตรงเงื่อนไข<br>
            <a href="{{ route('movies.create') }}" class="btn btn-primary mt-3">เพิ่มหนังเรื่องแรก</a></div>
    @else
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr>
                <th style="width:64px"></th><th>ชื่อเรื่อง</th><th>หมวดหมู่</th><th>ปี</th>
                <th class="text-end">ราคา</th><th class="text-end">ยอดดู</th><th>สถานะ</th><th style="width:110px"></th>
            </tr></thead>
            <tbody>
            @foreach($movies as $m)
                <tr>
                    <td><img class="poster poster-sm" src="{{ $m->poster_url }}" alt="" loading="lazy"></td>
                    <td>
                        <a class="fw-medium" href="{{ route('movies.edit', $m) }}">{{ $m->title }}</a>
                        @if($m->is_featured)<i class="bi bi-star-fill text-warning ms-1" title="แนะนำ"></i>@endif
                        <div class="small text-muted">{{ $m->original_title }} @if($m->age_rating)· {{ $m->age_rating }}@endif @if($m->duration_text)· {{ $m->duration_text }}@endif</div>
                    </td>
                    <td>@foreach($m->genres as $g)<x-badge tone="mute">{{ $g->name }}</x-badge> @endforeach</td>
                    <td>{{ $m->release_year }}</td>
                    <td class="text-end">{{ $m->price > 0 ? '฿'.number_format($m->price, 0) : 'ฟรี' }}</td>
                    <td class="text-end">{{ number_format($m->views) }}</td>
                    <td><x-badge :tone="['published'=>'ok','draft'=>'warn','archived'=>'mute'][$m->status]">{{ $m->status_label }}</x-badge></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('movies.edit', $m) }}" class="btn btn-sm btn-outline-secondary" title="แก้ไข"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="POST" action="{{ route('movies.destroy', $m) }}" data-confirm="ลบหนังเรื่อง &quot;{{ $m->title }}&quot; ?">
                            @csrf @method('DELETE')
                            <button class="btn btn-sm btn-outline-danger" title="ลบ"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="panel-body d-flex justify-content-between align-items-center flex-wrap gap-2">
        <small class="text-muted">แสดง {{ $movies->firstItem() }}–{{ $movies->lastItem() }} จาก {{ number_format($movies->total()) }} เรื่อง</small>
        {{ $movies->links() }}
    </div>
    @endif
</div>
@endsection
