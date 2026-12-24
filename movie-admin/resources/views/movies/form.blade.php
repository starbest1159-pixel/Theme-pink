@extends('layouts.admin')
@php $isEdit = $movie->exists; @endphp
@section('title', $isEdit ? 'แก้ไขหนัง' : 'เพิ่มหนัง')

@section('content')
<form method="POST" enctype="multipart/form-data"
      action="{{ $isEdit ? route('movies.update', $movie) : route('movies.store') }}">
    @csrf
    @if($isEdit) @method('PUT') @endif

    @if($errors->any())
        <div class="alert alert-danger">ข้อมูลบางส่วนไม่ถูกต้อง กรุณาตรวจสอบช่องที่ขึ้นสีแดง</div>
    @endif

    <div class="row g-3">
        <div class="col-lg-8">
            <div class="panel mb-3">
                <div class="panel-head"><h2>ข้อมูลหนัง</h2></div>
                <div class="panel-body row g-3">
                    <div class="col-md-7">
                        <label class="form-label" for="title">ชื่อเรื่อง *</label>
                        <input id="title" name="title" required maxlength="255" value="{{ old('title', $movie->title) }}"
                               data-dup="movie.title" data-ignore="{{ $movie->id }}"
                               class="form-control @error('title') is-invalid @enderror">
                        @error('title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="original_title">ชื่อต้นฉบับ</label>
                        <input id="original_title" name="original_title" maxlength="255" value="{{ old('original_title', $movie->original_title) }}"
                               class="form-control @error('original_title') is-invalid @enderror">
                        @error('original_title')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="synopsis">เรื่องย่อ</label>
                        <textarea id="synopsis" name="synopsis" rows="4" maxlength="5000" class="form-control @error('synopsis') is-invalid @enderror">{{ old('synopsis', $movie->synopsis) }}</textarea>
                        @error('synopsis')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="release_year">ปีที่ฉาย</label>
                        <input id="release_year" type="number" name="release_year" value="{{ old('release_year', $movie->release_year) }}" class="form-control @error('release_year') is-invalid @enderror">
                        @error('release_year')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="duration_min">ความยาว (นาที)</label>
                        <input id="duration_min" type="number" name="duration_min" value="{{ old('duration_min', $movie->duration_min) }}" class="form-control @error('duration_min') is-invalid @enderror">
                        @error('duration_min')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="age_rating">เรทอายุ</label>
                        <select id="age_rating" name="age_rating" class="form-select @error('age_rating') is-invalid @enderror">
                            <option value="">—</option>
                            @foreach(\App\Models\Movie::AGE_RATINGS as $r)<option @selected(old('age_rating', $movie->age_rating) === $r)>{{ $r }}</option>@endforeach
                        </select>
                        @error('age_rating')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-6 col-md-3">
                        <label class="form-label" for="imdb_score">คะแนน (0–10)</label>
                        <input id="imdb_score" type="number" step="0.1" name="imdb_score" value="{{ old('imdb_score', $movie->imdb_score) }}" class="form-control @error('imdb_score') is-invalid @enderror">
                        @error('imdb_score')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="director">ผู้กำกับ</label>
                        <input id="director" name="director" value="{{ old('director', $movie->director) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="country">ประเทศ</label>
                        <input id="country" name="country" value="{{ old('country', $movie->country) }}" class="form-control">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="language">ภาษา</label>
                        <input id="language" name="language" value="{{ old('language', $movie->language) }}" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="cast">นักแสดง</label>
                        <textarea id="cast" name="cast" rows="2" class="form-control" placeholder="คั่นด้วยเครื่องหมายจุลภาค">{{ old('cast', $movie->cast) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="panel">
                <div class="panel-head"><h2>ลิงก์วิดีโอ</h2></div>
                <div class="panel-body row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="trailer_url">ตัวอย่างหนัง (Trailer)</label>
                        <input id="trailer_url" type="url" name="trailer_url" placeholder="https://" value="{{ old('trailer_url', $movie->trailer_url) }}" class="form-control @error('trailer_url') is-invalid @enderror">
                        @error('trailer_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="video_url">ไฟล์หนังเต็ม</label>
                        <input id="video_url" type="url" name="video_url" placeholder="https://" value="{{ old('video_url', $movie->video_url) }}" class="form-control @error('video_url') is-invalid @enderror">
                        @error('video_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="panel mb-3">
                <div class="panel-head"><h2>การเผยแพร่</h2></div>
                <div class="panel-body">
                    <label class="form-label" for="status">สถานะ *</label>
                    <select id="status" name="status" class="form-select mb-3 @error('status') is-invalid @enderror">
                        @foreach(\App\Models\Movie::STATUSES as $k => $v)<option value="{{ $k }}" @selected(old('status', $movie->status) === $k)>{{ $v }}</option>@endforeach
                    </select>
                    <label class="form-label" for="published_at">วันที่เผยแพร่</label>
                    <input id="published_at" type="datetime-local" name="published_at"
                           value="{{ old('published_at', optional($movie->published_at)->format('Y-m-d\TH:i')) }}" class="form-control mb-3">
                    <label class="form-label" for="price">ราคา (บาท)</label>
                    <input id="price" type="number" min="0" step="1" name="price" value="{{ old('price', $movie->price + 0) }}" class="form-control @error('price') is-invalid @enderror">
                    <div class="form-text mb-3">ใส่ 0 หากให้ดูฟรี</div>
                    @error('price')<div class="invalid-feedback d-block mb-2">{{ $message }}</div>@enderror
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="is_featured" name="is_featured" value="1" @checked(old('is_featured', $movie->is_featured))>
                        <label class="form-check-label" for="is_featured">แสดงเป็นหนังแนะนำ</label>
                    </div>
                </div>
            </div>

            <div class="panel mb-3">
                <div class="panel-head"><h2>หมวดหมู่</h2></div>
                <div class="panel-body" style="max-height:220px;overflow:auto">
                    @forelse($genres as $g)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="genres[]" id="g{{ $g->id }}" value="{{ $g->id }}" @checked(in_array($g->id, (array) $selected))>
                            <label class="form-check-label" for="g{{ $g->id }}">{{ $g->name }}</label>
                        </div>
                    @empty
                        <p class="text-muted mb-0">ยังไม่มีหมวดหมู่ <a href="{{ route('genres.create') }}">เพิ่มหมวดหมู่</a></p>
                    @endforelse
                </div>
            </div>

            <div class="panel mb-3">
                <div class="panel-head"><h2>โปสเตอร์และภาพพื้นหลัง</h2></div>
                <div class="panel-body">
                    <label class="form-label" for="poster">โปสเตอร์ (อัตราส่วน 2:3)</label>
                    <div class="preview-box mb-2"><img id="posterPreview" class="poster poster-lg" src="{{ $movie->poster_url ?? \App\Models\Movie::placeholder($movie->title ?? '') }}" alt="ตัวอย่างโปสเตอร์"></div>
                    <input id="poster" type="file" name="poster" accept="image/*" data-preview="#posterPreview" class="form-control @error('poster') is-invalid @enderror">
                    <div class="form-text">JPG, PNG, WEBP ไม่เกิน 5 MB</div>
                    @error('poster')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if($isEdit && $movie->poster)
                        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_poster" id="rp" value="1"><label class="form-check-label" for="rp">ลบโปสเตอร์เดิม</label></div>
                    @endif

                    <hr>
                    <label class="form-label" for="backdrop">ภาพพื้นหลัง (แนวนอน)</label>
                    @if($movie->backdrop_url)<img src="{{ $movie->backdrop_url }}" class="img-fluid rounded mb-2" alt="ภาพพื้นหลังปัจจุบัน">@endif
                    <input id="backdrop" type="file" name="backdrop" accept="image/*" class="form-control @error('backdrop') is-invalid @enderror">
                    @error('backdrop')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    @if($isEdit && $movie->backdrop)
                        <div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_backdrop" id="rb" value="1"><label class="form-check-label" for="rb">ลบภาพพื้นหลังเดิม</label></div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    <div class="d-flex gap-2 mt-3">
        <button type="submit" data-once class="btn btn-primary px-4">{{ $isEdit ? 'บันทึกการแก้ไข' : 'บันทึกหนัง' }}</button>
        <a href="{{ route('movies.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
    </div>
</form>
@endsection
