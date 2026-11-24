<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CopyTrader;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CopyTraderController extends Controller
{
    public function index()
    {
        $traders = CopyTrader::latest()->get();
        return view('admin.copy-trade.traders', compact('traders'));
    }

    public function store(Request $request)
    {
        $this->stripPercentSigns($request);

        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'amount' => 'required|numeric|min:0',
            'win_rate' => 'nullable|string',
            'profit_share' => 'nullable|numeric|min:0|max:100',
            'win' => 'nullable|string',
            'loss' => 'nullable|string',
        ]);

        if ($request->hasFile('avatar')) {
            $avatarPath = $request->file('avatar')->store('files', 'public');
            $validatedData['avatar'] = $avatarPath;
        }

        $trader = new CopyTrader();
        $trader->name = $validatedData['name'];
        $trader->avatar = $validatedData['avatar'] ?? null;
        $trader->amount = $validatedData['amount'];
        $trader->win_rate = $validatedData['win_rate'];
        $trader->profit_share = $validatedData['profit_share'];
        $trader->win = $validatedData['win'];
        $trader->loss = $validatedData['loss'];
        $trader->save();

        return redirect()->back()->with('success', "Trader Created Successfully");
    }

    /** Admins type "10%" into these text fields; keep only the number. */
    private function stripPercentSigns(Request $request): void
    {
        foreach (['win_rate', 'profit_share'] as $field) {
            if (is_string($request->input($field))) {
                $request->merge([$field => trim(str_replace('%', '', $request->input($field)))]);
            }
        }
    }

    public function edit($id)
    {

    }

    public function update(Request $request, $id)
    {
        $this->stripPercentSigns($request);
        $validatedData = $request->validate([
            'name' => 'required|string|max:255',
            'avatar' => 'nullable|image|mimes:jpeg,png,jpg,gif,svg|max:2048',
            'amount' => 'required|numeric|min:0',
            'win_rate' => 'nullable|string',
            'profit_share' => 'nullable|numeric|min:0|max:100',
            'win' => 'nullable|string',
            'loss' => 'nullable|string',
        ]);

        $trader = CopyTrader::findOrFail($id);
        if ($request->hasFile('avatar')) {
            if ($trader->avatar) {
                Storage::delete('public/' . $trader->avatar);
            }

            $avatarPath = $request->file('avatar')->store('files', 'public');
            $validatedData['avatar'] = $avatarPath;
        }

        $trader->name = $validatedData['name'];
        $trader->avatar = $validatedData['avatar'] ?? $trader->avatar;
        $trader->amount = $validatedData['amount'];
        $trader->win_rate = $validatedData['win_rate'];
        $trader->profit_share = $validatedData['profit_share'];
        $trader->win = $validatedData['win'];
        $trader->loss = $validatedData['loss'];
        $trader->save();

        return redirect()->back()->with('success', "Trader Updated Successfully");
    }

    public function destroy($id)
    {
        $trader = CopyTrader::findOrFail($id);
        if ($trader->avatar) {
                Storage::delete('public/' . $trader->avatar);
            }
        $trader->delete();
        return redirect()->back()->with('success', "Trader Deleted Successfully");
    }


}
