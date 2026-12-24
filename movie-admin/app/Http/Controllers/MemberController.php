<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesUploads;
use App\Models\Member;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class MemberController extends Controller
{
    use HandlesUploads;

    public function index(Request $request)
    {
        $members = $this->filtered($request)->withCount('orders')
            ->latest('id')->paginate(15)->withQueryString();

        return view('members.index', compact('members'));
    }

    public function create()
    {
        return view('members.form', ['member' => new Member(['status' => 'active'])]);
    }

    public function store(Request $request)
    {
        Member::create($this->validated($request, null));

        return redirect()->route('members.index')->with('success', 'เพิ่มสมาชิกเรียบร้อย');
    }

    public function show(Member $member)
    {
        $orders = $member->orders()->with('movie')->latest()->limit(20)->get();

        return view('members.show', compact('member', 'orders'));
    }

    public function edit(Member $member)
    {
        return view('members.form', compact('member'));
    }

    public function update(Request $request, Member $member)
    {
        $member->update($this->validated($request, $member));

        return redirect()->route('members.index')->with('success', 'บันทึกการแก้ไขเรียบร้อย');
    }

    public function destroy(Member $member)
    {
        if ($member->orders()->where('status', 'paid')->exists()) {
            return back()->with('error', 'สมาชิกนี้มีประวัติการชำระเงิน แนะนำให้ "ระงับ" บัญชีแทนการลบ');
        }
        $member->delete();

        return redirect()->route('members.index')->with('success', 'ลบสมาชิกเรียบร้อย');
    }

    public function export(Request $request)
    {
        $rows = $this->filtered($request)->orderBy('id')->cursor()->map(fn ($m) => [
            $m->id, $m->full_name, $m->email, $m->phone, optional($m->birthday)->format('Y-m-d'),
            Member::GENDERS[$m->gender] ?? '', Member::STATUSES[$m->status] ?? $m->status, $m->created_at->format('Y-m-d H:i'),
        ]);

        return $this->csv('members-'.now()->format('Ymd').'.csv',
            ['ID', 'ชื่อ-นามสกุล', 'อีเมล', 'เบอร์โทร', 'วันเกิด', 'เพศ', 'สถานะ', 'สมัครเมื่อ'], $rows);
    }

    private function filtered(Request $request)
    {
        return Member::query()->search($request->q)
            ->when($request->status, fn ($q, $s) => $q->where('status', $s));
    }

    private function validated(Request $request, ?Member $member): array
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:80'],
            'last_name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:160', Rule::unique('members', 'email')->ignore($member?->id)],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'birthday' => ['nullable', 'date', 'before:today'],
            'gender' => ['nullable', 'in:male,female,other'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,suspended'],
            'password' => [$member ? 'nullable' : 'required', 'string', 'min:8'],
        ]);

        if (empty($data['password'])) {
            unset($data['password']); // แก้ไขโดยไม่เปลี่ยนรหัสผ่าน
        }

        return $data;
    }
}
