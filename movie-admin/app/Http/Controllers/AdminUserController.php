<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** จัดการผู้ดูแลระบบ (เฉพาะ super_admin) — ต่อยอดจาก AdminController ของ laravel12crudAdmin */
class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        $admins = User::query()
            ->when($request->q, fn ($q, $t) => $q->where(fn ($q) => $q->where('name', 'like', "%{$t}%")->orWhere('email', 'like', "%{$t}%")))
            ->orderBy('id')->paginate(15)->withQueryString();

        return view('admins.index', compact('admins'));
    }

    public function create()
    {
        return view('admins.form', ['admin' => new User(['role' => 'editor', 'is_active' => true])]);
    }

    public function store(Request $request)
    {
        User::create($this->validated($request, null));

        return redirect()->route('admins.index')->with('success', 'เพิ่มผู้ดูแลระบบเรียบร้อย');
    }

    public function edit(User $admin)
    {
        return view('admins.form', compact('admin'));
    }

    public function update(Request $request, User $admin)
    {
        $data = $this->validated($request, $admin);

        if ($this->isLastSuperAdmin($admin) && ($data['role'] !== 'super_admin' || ! $data['is_active'])) {
            return back()->withInput()->with('error', 'ต้องมีผู้ดูแลสูงสุดที่ใช้งานได้อย่างน้อย 1 คน');
        }

        $admin->update($data);

        return redirect()->route('admins.index')->with('success', 'บันทึกการแก้ไขเรียบร้อย');
    }

    public function password(User $admin)
    {
        return view('admins.password', compact('admin'));
    }

    public function updatePassword(Request $request, User $admin)
    {
        $data = $request->validate(['password' => ['required', 'string', 'min:8', 'confirmed']]);
        $admin->update(['password' => $data['password']]);

        return redirect()->route('admins.index')->with('success', 'รีเซ็ตรหัสผ่านเรียบร้อย');
    }

    public function destroy(Request $request, User $admin)
    {
        if ($admin->id === $request->user()->id) {
            return back()->with('error', 'ไม่สามารถลบบัญชีของตัวเองได้');
        }
        if ($this->isLastSuperAdmin($admin)) {
            return back()->with('error', 'ต้องมีผู้ดูแลสูงสุดอย่างน้อย 1 คน');
        }
        $admin->delete();

        return redirect()->route('admins.index')->with('success', 'ลบผู้ดูแลระบบเรียบร้อย');
    }

    private function isLastSuperAdmin(User $admin): bool
    {
        return $admin->role === 'super_admin'
            && User::where('role', 'super_admin')->where('is_active', true)->where('id', '!=', $admin->id)->doesntExist();
    }

    private function validated(Request $request, ?User $admin): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin?->id)],
            'phone' => ['nullable', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'role' => ['required', 'in:'.implode(',', array_keys(User::ROLES))],
            'password' => [$admin ? 'prohibited' : 'required', 'string', 'min:8'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
