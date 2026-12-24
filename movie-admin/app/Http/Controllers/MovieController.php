<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Models\Genre;
use App\Models\Movie;
use Illuminate\Http\Request;

class MovieController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $movies = $this->filtered($request)->with('genres')
            ->latest('id')->paginate(12)->withQueryString();
        $genres = Genre::orderBy('name')->get();

        return view('movies.index', compact('movies', 'genres'));
    }

    public function create()
    {
        return view('movies.form', [
            'movie' => new Movie(['status' => 'draft', 'price' => 0, 'release_year' => date('Y')]),
            'genres' => Genre::orderBy('name')->get(),
            'selected' => old('genres', []),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Movie::makeUniqueSlug($data['original_title'] ?: $data['title']);
        $data['poster'] = $this->storeImage($request, 'poster', 'movies/posters');
        $data['backdrop'] = $this->storeImage($request, 'backdrop', 'movies/backdrops');
        $data['published_at'] = $this->publishedAt($data, null);

        $movie = Movie::create(collect($data)->except('genres')->all());
        $movie->genres()->sync($data['genres'] ?? []);

        return redirect()->route('movies.index')->with('success', 'เพิ่มหนังเรื่อง "'.$movie->title.'" เรียบร้อย');
    }

    public function show(Movie $movie)
    {
        return redirect()->route('movies.edit', $movie);
    }

    public function edit(Movie $movie)
    {
        return view('movies.form', [
            'movie' => $movie,
            'genres' => Genre::orderBy('name')->get(),
            'selected' => old('genres', $movie->genres()->pluck('genres.id')->all()),
        ]);
    }

    public function update(Request $request, Movie $movie)
    {
        $data = $this->validated($request, $movie);
        $data['slug'] = Movie::makeUniqueSlug($data['original_title'] ?: $data['title'], $movie->id);
        $data['poster'] = $this->storeImage($request, 'poster', 'movies/posters', $movie->poster);
        $data['backdrop'] = $this->storeImage($request, 'backdrop', 'movies/backdrops', $movie->backdrop);
        $data['published_at'] = $this->publishedAt($data, $movie);

        $movie->update(collect($data)->except('genres')->all());
        $movie->genres()->sync($data['genres'] ?? []);

        return redirect()->route('movies.index')->with('success', 'บันทึกการแก้ไขเรียบร้อย');
    }

    /** ลบแบบ soft delete (กู้คืนได้จากฐานข้อมูล) — ไฟล์รูปยังเก็บไว้ */
    public function destroy(Movie $movie)
    {
        $movie->delete();

        return redirect()->route('movies.index')->with('success', 'ลบหนังเรียบร้อย');
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->with('genres')->orderBy('id')->cursor()->map(fn ($m) => [
            $m->id, $m->title, $m->original_title, $m->release_year, $m->duration_min, $m->age_rating,
            $m->genres->pluck('name')->implode(', '), $m->status_label, $m->price, $m->views,
            optional($m->published_at)->format('Y-m-d H:i'),
        ]);

        return $this->csv('movies-'.now()->format('Ymd').'.csv',
            ['ID', 'ชื่อเรื่อง', 'ชื่อต้นฉบับ', 'ปี', 'ความยาว(นาที)', 'เรทอายุ', 'หมวดหมู่', 'สถานะ', 'ราคา', 'ยอดดู', 'วันที่เผยแพร่'], $rows);
    }

    private function filtered(Request $request)
    {
        return Movie::query()
            ->search($request->q)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->genre, fn ($q, $g) => $q->whereHas('genres', fn ($q) => $q->where('genres.id', $g)));
    }

    private function publishedAt(array $data, ?Movie $movie)
    {
        if (($data['status'] ?? null) !== 'published') {
            return $movie?->published_at;
        }

        return $data['published_at'] ?? $movie?->published_at ?? now();
    }

    private function validated(Request $request, ?Movie $movie = null): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'min:1', 'max:255'],
            'original_title' => ['nullable', 'string', 'max:255'],
            'synopsis' => ['nullable', 'string', 'max:5000'],
            'release_year' => ['nullable', 'integer', 'between:1888,'.(date('Y') + 2)],
            'duration_min' => ['nullable', 'integer', 'between:1,900'],
            'age_rating' => ['nullable', 'in:'.implode(',', Movie::AGE_RATINGS)],
            'imdb_score' => ['nullable', 'numeric', 'between:0,10'],
            'director' => ['nullable', 'string', 'max:255'],
            'cast' => ['nullable', 'string', 'max:2000'],
            'country' => ['nullable', 'string', 'max:80'],
            'language' => ['nullable', 'string', 'max:60'],
            'trailer_url' => ['nullable', 'url', 'max:255'],
            'video_url' => ['nullable', 'url', 'max:255'],
            'price' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'status' => ['required', 'in:'.implode(',', array_keys(Movie::STATUSES))],
            'published_at' => ['nullable', 'date'],
            'genres' => ['nullable', 'array'],
            'genres.*' => ['integer', 'exists:genres,id'],
            'poster' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
            'backdrop' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:8192'],
        ]);

        // กัน HTML/สคริปต์แทรกในข้อความ (แบบเดียวกับ strip_tags ในโค้ดเดิม)
        foreach (['title', 'original_title', 'synopsis', 'director', 'cast', 'country', 'language'] as $f) {
            if (isset($data[$f])) {
                $data[$f] = strip_tags($data[$f]);
            }
        }

        $data['price'] = $data['price'] ?? 0;
        $data['is_premium'] = $data['price'] > 0 || $request->boolean('is_premium');
        $data['is_featured'] = $request->boolean('is_featured');

        return $data;
    }
}
