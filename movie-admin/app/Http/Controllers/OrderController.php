<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Models\Bank;
use App\Models\Member;
use App\Models\Movie;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $orders = $this->filtered($request)->with(['member', 'movie'])
            ->latest('id')->paginate(15)->withQueryString();

        $counts = Order::selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('orders.index', compact('orders', 'counts'));
    }

    public function create()
    {
        return view('orders.create', [
            'members' => Member::where('status', 'active')->orderBy('first_name')->get(),
            'movies' => Movie::where('status', 'published')->orderBy('title')->get(['id', 'title', 'price']),
            'banks' => Bank::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'member_id' => ['required', 'exists:members,id'],
            'movie_id' => ['required', 'exists:movies,id'],
            'bank_id' => ['nullable', 'exists:banks,id'],
            'type' => ['required', 'in:rent,buy'],
            'amount' => ['required', 'numeric', 'min:0'],
            'status' => ['required', 'in:'.implode(',', array_keys(Order::STATUSES))],
            'expires_at' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $data['order_no'] = Order::generateNumber();
        $data['paid_at'] = $data['status'] === 'paid' ? now() : null;
        $order = Order::create($data);

        return redirect()->route('orders.show', $order)->with('success', 'สร้างคำสั่งซื้อ '.$order->order_no.' เรียบร้อย');
    }

    public function show(Order $order)
    {
        $order->load(['member', 'movie', 'bank']);

        return view('orders.show', compact('order'));
    }

    /** เปลี่ยนสถานะ (รอชำระ → ชำระแล้ว → คืนเงิน/ยกเลิก) */
    public function updateStatus(Request $request, Order $order)
    {
        $data = $request->validate([
            'status' => ['required', 'in:'.implode(',', array_keys(Order::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $order->status = $data['status'];
        $order->note = $data['note'] ?? $order->note;
        if ($data['status'] === 'paid' && ! $order->paid_at) {
            $order->paid_at = now();
        }
        $order->save();

        return back()->with('success', 'อัปเดตสถานะเป็น "'.$order->status_label.'" แล้ว');
    }

    public function destroy(Order $order)
    {
        if ($order->status === 'paid') {
            return back()->with('error', 'ลบรายการที่ชำระแล้วไม่ได้ ให้เปลี่ยนสถานะเป็น "คืนเงินแล้ว" หรือ "ยกเลิก" แทน');
        }
        $order->delete();

        return redirect()->route('orders.index')->with('success', 'ลบคำสั่งซื้อเรียบร้อย');
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->with(['member', 'movie'])->orderBy('id')->cursor()->map(fn ($o) => [
            $o->order_no, $o->member?->full_name, $o->movie?->title, Order::TYPES[$o->type] ?? $o->type,
            $o->amount, $o->status_label, optional($o->paid_at)->format('Y-m-d H:i'), $o->created_at->format('Y-m-d H:i'),
        ]);

        return $this->csv('orders-'.now()->format('Ymd').'.csv',
            ['เลขที่', 'สมาชิก', 'หนัง', 'ประเภท', 'ยอดเงิน', 'สถานะ', 'ชำระเมื่อ', 'สร้างเมื่อ'], $rows);
    }

    private function filtered(Request $request)
    {
        return Order::query()
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->q, fn ($q, $t) => $q->where(function ($q) use ($t) {
                $q->where('order_no', 'like', "%{$t}%")
                    ->orWhereHas('member', fn ($m) => $m->search($t))
                    ->orWhereHas('movie', fn ($m) => $m->withTrashed()->where('title', 'like', "%{$t}%"));
            }))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d));
    }
}
