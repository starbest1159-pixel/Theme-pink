@extends('layouts.admin')
@section('title', 'บันทึกกิจกรรม')
@section('content')
<div class="panel">
    <div class="panel-head">
        <form class="d-flex flex-wrap gap-2 flex-grow-1" method="GET">
            <input type="search" name="q" value="{{ request('q') }}" class="form-control" style="max-width:260px" placeholder="ค้นหารายละเอียด">
            <select name="action" class="form-select" style="max-width:170px">
                <option value="">ทุกการกระทำ</option>
                @foreach(\App\Models\ActivityLog::ACTIONS as $k => $v)<option value="{{ $k }}" @selected(request('action') === $k)>{{ $v }}</option>@endforeach
            </select>
            <button class="btn btn-outline-secondary"><i class="bi bi-search"></i> ค้นหา</button>
        </form>
    </div>
    @if($logs->isEmpty())
        <div class="empty"><i class="bi bi-clock-history"></i>ยังไม่มีบันทึก</div>
    @else
    <div class="table-responsive"><table class="table table-hover">
        <thead><tr><th>เวลา</th><th>ผู้ดูแล</th><th>การกระทำ</th><th>รายละเอียด</th><th>IP</th></tr></thead>
        <tbody>
        @foreach($logs as $l)
            <tr>
                <td class="text-nowrap">{{ $l->created_at->format('d/m/Y H:i:s') }}</td>
                <td>{{ $l->user?->name ?? '—' }}</td>
                <td><x-badge :tone="['created'=>'ok','updated'=>'info','deleted'=>'bad'][$l->action] ?? 'mute'">{{ $l->action_label }}</x-badge></td>
                <td>{{ $l->description }}</td>
                <td class="text-muted">{{ $l->ip_address }}</td>
            </tr>
        @endforeach
        </tbody></table></div>
    <div class="panel-body">{{ $logs->links() }}</div>
    @endif
</div>
@endsection
