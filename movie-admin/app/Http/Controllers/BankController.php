<?php

namespace App\Http\Controllers;

use App\Models\Bank;
use Illuminate\Http\Request;

class BankController extends Controller
{
    public function index()
    {
        return view('banks.index', ['banks' => Bank::orderByDesc('is_active')->orderBy('bank_name')->get()]);
    }

    public function create()
    {
        return view('banks.form', ['bank' => new Bank(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Bank::create($this->validated($request));

        return redirect()->route('banks.index')->with('success', 'เพิ่มบัญชีธนาคารเรียบร้อย');
    }

    public function edit(Bank $bank)
    {
        return view('banks.form', compact('bank'));
    }

    public function update(Request $request, Bank $bank)
    {
        $bank->update($this->validated($request));

        return redirect()->route('banks.index')->with('success', 'บันทึกการแก้ไขเรียบร้อย');
    }

    public function destroy(Bank $bank)
    {
        $bank->delete(); // orders.bank_id จะถูกตั้งเป็น null อัตโนมัติ

        return redirect()->route('banks.index')->with('success', 'ลบบัญชีธนาคารเรียบร้อย');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'bank_name' => ['required', 'string', 'max:100'],
            'account_name' => ['required', 'string', 'max:150'],
            'account_no' => ['required', 'regex:/^[0-9\-\s]{8,30}$/'],
            'branch' => ['nullable', 'string', 'max:100'],
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
