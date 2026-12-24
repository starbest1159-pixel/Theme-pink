<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Member;
use App\Models\Movie;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * ตรวจค่าซ้ำแบบ AJAX ก่อนกดบันทึก (แนวคิดจาก check_student_duplicate.php)
 * GET /check-duplicate?field=movie.title&value=...&ignore=5
 */
class DuplicateCheckController extends Controller
{
    private const MAP = [
        'movie.title' => [Movie::class, 'title'],
        'genre.name' => [Genre::class, 'name'],
        'member.email' => [Member::class, 'email'],
        'admin.email' => [User::class, 'email'],
    ];

    public function __invoke(Request $request)
    {
        $target = self::MAP[$request->query('field')] ?? abort(404);
        [$model, $column] = $target;
        $value = trim((string) $request->query('value'));

        if ($value === '') {
            return response()->json(['exists' => false]);
        }

        $exists = $model::query()
            ->where($column, $value)
            ->when($request->query('ignore'), fn ($q, $id) => $q->where('id', '!=', $id))
            ->exists();

        return response()->json(['exists' => $exists]);
    }
}
