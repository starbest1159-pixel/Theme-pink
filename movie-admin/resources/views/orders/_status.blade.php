@php
    $tone = ['pending' => 'warn', 'paid' => 'ok', 'cancelled' => 'mute', 'refunded' => 'info'][$status] ?? 'mute';
@endphp
<x-badge :tone="$tone">{{ \App\Models\Order::STATUSES[$status] ?? $status }}</x-badge>
