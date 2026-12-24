@extends('layouts.admin')
@php $isEdit = $item->exists; @endphp
@section('title', $isEdit ? 'แก้ไขข่าว' : 'เพิ่มข่าว')
@section('content')
<form method="POST" enctype="multipart/form-data" class="panel" style="max-width:860px" action="{{ $isEdit ? route('news.update', $item) : route('news.store') }}">
    @csrf @if($isEdit) @method('PUT') @endif
    <div class="panel-body row g-3">
        <div class="col-12">
            <label class="form-label" for="title">หัวข้อ *</label>
            <input id="title" name="title" required maxlength="255" value="{{ old('title', $item->title) }}" class="form-control @error('title') is-invalid @enderror">
            @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="excerpt">คำโปรย</label>
            <input id="excerpt" name="excerpt" maxlength="300" value="{{ old('excerpt', $item->excerpt) }}" class="form-control @error('excerpt') is-invalid @enderror">
            @error('excerpt')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="body">เนื้อหา *</label>
            <textarea id="body" name="body" rows="10" required class="form-control @error('body') is-invalid @enderror">{{ old('body', $item->body) }}</textarea>
            <div class="form-text">ใช้แท็ก HTML พื้นฐานได้ เช่น &lt;p&gt; &lt;b&gt; &lt;a&gt; &lt;ul&gt; แท็กอื่นจะถูกตัดออกอัตโนมัติ</div>
            @error('body')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-6">
            <label class="form-label" for="image">รูปประกอบ</label>
            @if($item->image_url)<div class="mb-2"><img src="{{ $item->image_url }}" style="max-height:120px" class="rounded" alt="รูปประกอบปัจจุบัน"></div>@endif
            <input id="image" type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
            @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if($item->image)<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_image" id="ri" value="1"><label class="form-check-label" for="ri">ลบรูปเดิม</label></div>@endif
        </div>
        <div class="col-md-6">
            <label class="form-label" for="published_at">กำหนดวันเผยแพร่</label>
            <input id="published_at" type="datetime-local" name="published_at" value="{{ old('published_at', optional($item->published_at)->format('Y-m-d\TH:i')) }}" class="form-control mb-3">
            <div class="form-check form-switch">
                <input class="form-check-input" type="checkbox" role="switch" id="is_published" name="is_published" value="1" @checked(old('is_published', $item->is_published))>
                <label class="form-check-label" for="is_published">เผยแพร่ข่าวนี้</label>
            </div>
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button type="submit" data-once class="btn btn-primary px-4">บันทึก</button>
        <a href="{{ route('news.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
