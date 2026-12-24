<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = ActivityLog::with('user')
            ->when($request->action, fn ($q, $a) => $q->where('action', $a))
            ->when($request->q, fn ($q, $t) => $q->where('description', 'like', "%{$t}%"))
            ->latest('id')->paginate(30)->withQueryString();

        return view('logs.index', compact('logs'));
    }
}
