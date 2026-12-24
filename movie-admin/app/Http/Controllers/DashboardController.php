<?php

namespace App\Http\Controllers;

use App\Models\Genre;
use App\Models\Member;
use App\Models\Movie;
use App\Models\Order;

class DashboardController extends Controller
{
    public function index()
    {
        $monthStart = now()->startOfMonth();

        $stats = [
            'movies' => Movie::count(),
            'published' => Movie::where('status', 'published')->count(),
            'draft' => Movie::where('status', 'draft')->count(),
            'members' => Member::count(),
            'new_members' => Member::where('created_at', '>=', $monthStart)->count(),
            'pending_orders' => Order::where('status', 'pending')->count(),
            'revenue_month' => (float) Order::where('status', 'paid')->where('paid_at', '>=', $monthStart)->sum('amount'),
            'views_total' => (int) Movie::sum('views'),
        ];

        // รายได้ 12 เดือนล่าสุด (รวมในฝั่ง PHP เพื่อให้ใช้ได้ทั้ง MySQL/SQLite)
        $from = now()->startOfMonth()->subMonths(11);
        $paid = Order::where('status', 'paid')->where('paid_at', '>=', $from)->get(['amount', 'paid_at'])
            ->groupBy(fn ($o) => $o->paid_at->format('Y-m'))
            ->map(fn ($g) => (float) $g->sum('amount'));

        $labels = $revenue = [];
        for ($i = 0; $i < 12; $i++) {
            $m = $from->copy()->addMonths($i);
            $labels[] = $m->locale('th')->translatedFormat('M y');
            $revenue[] = $paid[$m->format('Y-m')] ?? 0;
        }

        $genres = Genre::withCount('movies')->orderByDesc('movies_count')->get();
        $topMovies = Movie::where('status', 'published')->orderByDesc('views')->limit(10)->get();
        $latestOrders = Order::with(['member', 'movie'])->latest()->limit(6)->get();
        $latestMembers = Member::latest()->limit(5)->get();

        return view('dashboard', compact('stats', 'labels', 'revenue', 'genres', 'topMovies', 'latestOrders', 'latestMembers'));
    }
}
