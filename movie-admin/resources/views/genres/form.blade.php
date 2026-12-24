@extends('layouts.admin')
@php $isEdit = $genre->exists; @endphp
@section('title', $isEdit ? 'แก้ไขหมวดหมู่' : 'เพิ่มหมวดหมู่')
@section('content')
<form method="POST" enctype="multipart/form-data" class="panel" style="max-width:720px"
      action="{{ $isEdit ? route('genres.update', $genre) : route('genres.store') }}">
    @csrf @if($isEdit) @method('PUT') @endif
    <div class="panel-body row g-3">
        <div class="col-md-8">
            <label class="form-label" for="name">ชื่อหมวดหมู่ *</label>
            <input id="name" name="name" required maxlength="100" value="{{ old('name', $genre->name) }}"
                   data-dup="genre.name" data-ignore="{{ $genre->id }}" class="form-control @error('name') is-invalid @enderror">
            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-md-4">
            <label class="form-label" for="sort_order">ลำดับแสดงผล</label>
            <input id="sort_order" type="number" min="0" name="sort_order" value="{{ old('sort_order', $genre->sort_order) }}" class="form-control @error('sort_order') is-invalid @enderror">
            @error('sort_order')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="description">คำอธิบาย</label>
            <textarea id="description" name="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $genre->description) }}</textarea>
            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>
        <div class="col-12">
            <label class="form-label" for="image">รูปหมวดหมู่</label>
            @if($genre->image_url)<div class="mb-2"><img src="{{ $genre->image_url }}" style="max-height:110px" class="rounded" alt="รูปหมวดหมู่ปัจจุบัน"></div>@endif
            <input id="image" type="file" name="image" accept="image/*" class="form-control @error('image') is-invalid @enderror">
            @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
            @if($genre->image)<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_image" id="ri" value="1"><label class="form-check-label" for="ri">ลบรูปเดิม</label></div>@endif
        </div>
    </div>
    <div class="panel-body border-top d-flex gap-2">
        <button type="submit" data-once class="btn btn-primary px-4">บันทึก</button>
        <a href="{{ route('genres.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
