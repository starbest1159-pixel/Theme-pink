@extends('layouts.admin')
@section('title', 'หมวดหมู่หนัง')
@section('content')
<div class="panel">
    <div class="panel-head">
        <form class="d-flex gap-2 flex-grow-1" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="ค้นหาชื่อหมวดหมู่">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> ค้นหา</button>
        </form>
        <a href="{{ route('genres.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> เพิ่มหมวดหมู่</a>
    </div>
    @if($genres->isEmpty())
        <div class="empty"><i class="bi bi-tags"></i>ยังไม่มีหมวดหมู่</div>
    @else
    <div class="table-responsive">
        <table class="table table-hover">
            <thead><tr><th style="width:70px">ลำดับ</th><th>ชื่อหมวดหมู่</th><th>คำอธิบาย</th><th class="text-end">จำนวนหนัง</th><th style="width:110px"></th></tr></thead>
            <tbody>
            @foreach($genres as $g)
                <tr>
                    <td>{{ $g->sort_order }}</td>
                    <td class="fw-medium">{{ $g->name }}</td>
                    <td class="text-muted">{{ \Illuminate\Support\Str::limit($g->description, 70) }}</td>
                    <td class="text-end"><a href="{{ route('movies.index', ['genre' => $g->id]) }}">{{ $g->movies_count }}</a></td>
                    <td class="text-end text-nowrap">
                        <a href="{{ route('genres.edit', $g) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                        <form class="d-inline" method="POST" action="{{ route('genres.destroy', $g) }}" data-confirm="ลบหมวดหมู่ &quot;{{ $g->name }}&quot; ?">
                            @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button>
                        </form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="panel-body">{{ $genres->links() }}</div>
    @endif
</div>
@endsection
