<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Models\Genre;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GenreController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $genres = Genre::withCount('movies')
            ->when($request->q, fn ($q, $t) => $q->where('name', 'like', "%{$t}%"))
            ->orderBy('sort_order')->orderBy('name')
            ->paginate(15)->withQueryString();

        return view('genres.index', compact('genres'));
    }

    public function create()
    {
        return view('genres.form', ['genre' => new Genre(['sort_order' => 0])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Genre::makeUniqueSlug($data['name']);
        $data['image'] = $this->storeImage($request, 'image', 'genres');
        Genre::create($data);

        return redirect()->route('genres.index')->with('success', 'เพิ่มหมวดหมู่เรียบร้อย');
    }

    public function edit(Genre $genre)
    {
        return view('genres.form', compact('genre'));
    }

    public function update(Request $request, Genre $genre)
    {
        $data = $this->validated($request, $genre);
        $data['slug'] = Genre::makeUniqueSlug($data['name'], $genre->id);
        $data['image'] = $this->storeImage($request, 'image', 'genres', $genre->image);
        $genre->update($data);

        return redirect()->route('genres.index')->with('success', 'บันทึกการแก้ไขเรียบร้อย');
    }

    public function destroy(Genre $genre)
    {
        if ($genre->movies()->exists()) {
            return back()->with('error', 'ลบไม่ได้ เพราะยังมีหนังอยู่ในหมวดนี้ '.$genre->movies()->count().' เรื่อง');
        }
        $this->deleteImages($genre->image);
        $genre->delete();

        return redirect()->route('genres.index')->with('success', 'ลบหมวดหมู่เรียบร้อย');
    }

    private function validated(Request $request, ?Genre $genre = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique('genres', 'name')->ignore($genre?->id)],
            'description' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);
        $data['sort_order'] = $data['sort_order'] ?? 0;

        return $data;
    }
}
