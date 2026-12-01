<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Operator;
use Illuminate\Http\Request;

class OperatorController extends Controller
{
    public function index()
    {
        $operators = Operator::withCount([
            'tariffs',
            'tariffs as published_count' => fn ($q) => $q->where('is_published', true)->where('is_active', true),
        ])->orderBy('name')->get();

        return view('admin.operators.index', compact('operators'));
    }

    public function edit(Operator $operator)
    {
        return view('admin.operators.edit', compact('operator'));
    }

    public function update(Request $request, Operator $operator)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', 'string', 'max:50'],
            'website_url' => ['nullable', 'url', 'max:255'],
            'affiliate_base_url' => ['nullable', 'url', 'max:255'],
            'is_active' => ['boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        $operator->update($data);

        return redirect()
            ->route('admin.operators.index')
            ->with('status', 'Operatör güncellendi.');
    }

    public function toggleActive(Operator $operator)
    {
        $operator->update(['is_active' => ! $operator->is_active]);

        return back()->with('status', 'Operatör durumu değiştirildi.');
    }
}
