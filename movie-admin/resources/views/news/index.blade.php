@extends('layouts.admin')
@section('title', 'ข่าวและประกาศ')
@section('content')
<div class="panel">
    <div class="panel-head">
        <form class="d-flex gap-2 flex-grow-1" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="ค้นหาหัวข้อข่าว">
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> ค้นหา</button>
        </form>
        <a href="{{ route('news.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg"></i> เพิ่มข่าว</a>
    </div>
    @if($news->isEmpty())
        <div class="empty"><i class="bi bi-megaphone"></i>ยังไม่มีข่าว</div>
    @else
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>หัวข้อ</th><th>สถานะ</th><th>เผยแพร่เมื่อ</th><th style="width:110px"></th></tr></thead>
        <tbody>
        @foreach($news as $n)
            <tr>
                <td><a class="fw-medium" href="{{ route('news.edit', $n) }}">{{ $n->title }}</a><div class="small text-muted">{{ $n->excerpt }}</div></td>
                <td><x-badge :tone="$n->is_published ? 'ok' : 'warn'">{{ $n->is_published ? 'เผยแพร่แล้ว' : 'ฉบับร่าง' }}</x-badge></td>
                <td>{{ optional($n->published_at)->format('d/m/Y H:i') ?: '—' }}</td>
                <td class="text-end text-nowrap">
                    <a href="{{ route('news.edit', $n) }}" class="btn btn-sm btn-outline-secondary"><i class="bi bi-pencil"></i></a>
                    <form class="d-inline" method="POST" action="{{ route('news.destroy', $n) }}" data-confirm="ลบข่าว &quot;{{ $n->title }}&quot; ?">
                        @csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form>
                </td>
            </tr>
        @endforeach
        </tbody></table></div>
    <div class="panel-body">{{ $news->links() }}</div>
    @endif
</div>
@endsection
