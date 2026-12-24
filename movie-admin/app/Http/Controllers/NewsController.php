<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Models\News;
use Illuminate\Http\Request;

class NewsController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $news = News::query()
            ->when($request->q, fn ($q, $t) => $q->where('title', 'like', "%{$t}%"))
            ->latest('id')->paginate(10)->withQueryString();

        return view('news.index', compact('news'));
    }

    public function create()
    {
        return view('news.form', ['item' => new News(['is_published' => false])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = News::makeUniqueSlug($data['title']);
        $data['image'] = $this->storeImage($request, 'image', 'news');
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? now()) : null;
        News::create($data);

        return redirect()->route('news.index')->with('success', 'เพิ่มข่าวเรียบร้อย');
    }

    public function edit(News $news)
    {
        return view('news.form', ['item' => $news]);
    }

    public function update(Request $request, News $news)
    {
        $data = $this->validated($request);
        $data['slug'] = News::makeUniqueSlug($data['title'], $news->id);
        $data['image'] = $this->storeImage($request, 'image', 'news', $news->image);
        $data['published_at'] = $data['is_published'] ? ($data['published_at'] ?? $news->published_at ?? now()) : null;
        $news->update($data);

        return redirect()->route('news.index')->with('success', 'บันทึกการแก้ไขเรียบร้อย');
    }

    public function destroy(News $news)
    {
        $this->deleteImages($news->image);
        $news->delete();

        return redirect()->route('news.index')->with('success', 'ลบข่าวเรียบร้อย');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string', 'max:50000'],
            'published_at' => ['nullable', 'date'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:5120'],
        ]);
        $data['title'] = strip_tags($data['title']);
        $data['excerpt'] = isset($data['excerpt']) ? strip_tags($data['excerpt']) : null;
        // เนื้อหาข่าวอนุญาตแท็กพื้นฐานเท่านั้น
        $data['body'] = strip_tags($data['body'], '<p><br><b><strong><i><em><ul><ol><li><a><h2><h3><blockquote>');
        $data['is_published'] = $request->boolean('is_published');

        return $data;
    }
}
