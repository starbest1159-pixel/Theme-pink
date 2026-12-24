@extends('layouts.admin')
@section('title', 'ภาพรวม')

@section('content')
<div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
        <div class="panel stat">
            <div class="lbl">หนังทั้งหมด</div>
            <div class="num">{{ number_format($stats['movies']) }}</div>
            <div class="sub">เผยแพร่ {{ $stats['published'] }} · ฉบับร่าง {{ $stats['draft'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel stat">
            <div class="lbl">สมาชิก</div>
            <div class="num">{{ number_format($stats['members']) }}</div>
            <div class="sub">สมัครใหม่เดือนนี้ {{ $stats['new_members'] }}</div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel stat {{ $stats['pending_orders'] ? 'alert-stat' : '' }}">
            <div class="lbl">รอชำระเงิน</div>
            <div class="num">{{ number_format($stats['pending_orders']) }}</div>
            <div class="sub"><a href="{{ route('orders.index', ['status' => 'pending']) }}">ดูรายการที่รอ</a></div>
        </div>
    </div>
    <div class="col-6 col-xl-3">
        <div class="panel stat">
            <div class="lbl">รายได้เดือนนี้</div>
            <div class="num">฿{{ number_format($stats['revenue_month'], 0) }}</div>
            <div class="sub">ยอดดูรวม {{ number_format($stats['views_total']) }} ครั้ง</div>
        </div>
    </div>
</div>

<div class="panel mb-3">
    <div class="panel-head"><h2>10 อันดับหนังที่มียอดดูสูงสุด</h2>
        <a href="{{ route('movies.index') }}" class="ms-auto small">จัดการหนังทั้งหมด</a></div>
    <div class="panel-body pb-0">
        @if($topMovies->isEmpty())
            <div class="empty"><i class="bi bi-camera-reels"></i>ยังไม่มีหนังที่เผยแพร่</div>
        @else
            <div class="rail">
                @foreach($topMovies as $i => $m)
                    <a class="rail-item" href="{{ route('movies.edit', $m) }}">
                        <img class="poster" src="{{ $m->poster_url }}" alt="โปสเตอร์ {{ $m->title }}" loading="lazy">
                        <span class="rank" aria-hidden="true">{{ $i + 1 }}</span>
                        <div class="t">{{ $m->title }}</div>
                        <div class="v">{{ number_format($m->views) }} ครั้ง</div>
                    </a>
                @endforeach
            </div>
        @endif
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-lg-8">
        <div class="panel h-100">
            <div class="panel-head"><h2>รายได้ 12 เดือนล่าสุด</h2></div>
            <div class="panel-body"><div style="height:280px"><canvas id="revenueChart"></canvas></div></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="panel h-100">
            <div class="panel-head"><h2>จำนวนหนังตามหมวดหมู่</h2></div>
            <div class="panel-body">
                @if($genres->sum('movies_count') == 0)
                    <div class="empty"><i class="bi bi-pie-chart"></i>ยังไม่มีข้อมูล</div>
                @else
                    <div style="height:280px"><canvas id="genreChart"></canvas></div>
                @endif
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="panel h-100">
            <div class="panel-head"><h2>คำสั่งซื้อล่าสุด</h2><a href="{{ route('orders.index') }}" class="ms-auto small">ดูทั้งหมด</a></div>
            <div class="table-responsive">
                <table class="table table-hover">
                    <thead><tr><th>เลขที่</th><th>สมาชิก / หนัง</th><th class="text-end">ยอดเงิน</th><th>สถานะ</th></tr></thead>
                    <tbody>
                    @forelse($latestOrders as $o)
                        <tr>
                            <td><a href="{{ route('orders.show', $o) }}">{{ $o->order_no }}</a></td>
                            <td>{{ $o->member?->full_name }}<div class="small text-muted">{{ $o->movie?->title }}</div></td>
                            <td class="text-end">฿{{ number_format($o->amount, 2) }}</td>
                            <td>@include('orders._status', ['status' => $o->status])</td>
                        </tr>
                    @empty
                        <tr><td colspan="4"><div class="empty">ยังไม่มีคำสั่งซื้อ</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="panel h-100">
            <div class="panel-head"><h2>สมาชิกใหม่</h2><a href="{{ route('members.index') }}" class="ms-auto small">ดูทั้งหมด</a></div>
            <ul class="list-group list-group-flush">
                @forelse($latestMembers as $m)
                    <li class="list-group-item d-flex justify-content-between">
                        <span><a href="{{ route('members.show', $m) }}">{{ $m->full_name }}</a><br><small class="text-muted">{{ $m->email }}</small></span>
                        <small class="text-muted">{{ $m->created_at->diffForHumans() }}</small>
                    </li>
                @empty
                    <li class="list-group-item"><div class="empty">ยังไม่มีสมาชิก</div></li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    Chart.defaults.font.family = "'Noto Sans Thai', sans-serif";
    new Chart(document.getElementById('revenueChart'), {
        type: 'line',
        data: { labels: @json($labels), datasets: [{
            label: 'รายได้ (บาท)', data: @json($revenue), borderColor: '#A6192E', backgroundColor: 'rgba(166,25,46,.10)',
            fill: true, tension: .3, pointRadius: 3, pointBackgroundColor: '#A6192E'
        }]},
        options: { maintainAspectRatio: false, plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true, ticks: { callback: v => '฿' + v.toLocaleString() } } } }
    });
    @if($genres->sum('movies_count') > 0)
    new Chart(document.getElementById('genreChart'), {
        type: 'doughnut',
        data: { labels: @json($genres->pluck('name')), datasets: [{ data: @json($genres->pluck('movies_count')),
            backgroundColor: ['#A6192E','#2468A8','#B87A0C','#1F8A5B','#6B4FA0','#C2527A','#3B8E9B','#7A8796'], borderWidth: 2 }] },
        options: { maintainAspectRatio: false, plugins: { legend: { position: 'bottom' } } }
    });
    @endif
</script>
@endpush
