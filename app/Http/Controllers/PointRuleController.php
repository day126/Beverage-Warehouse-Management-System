<?php

namespace App\Http\Controllers;

use App\Models\PointRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PointRuleController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('settings.index');
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create(): View
    {
        return view('settings.point-rules.form', [
            'pointRule' => new PointRule,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'volume_ml' => ['required', 'integer', 'min:1', 'max:100000', 'unique:point_rules,volume_ml'],
            'points' => ['required', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        PointRule::create($data);

        return redirect()->route('settings.index')->with('success', 'Aturan konversi poin berhasil ditambahkan.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PointRule $pointRule): View
    {
        return view('settings.point-rules.form', compact('pointRule'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PointRule $pointRule): RedirectResponse
    {
        $data = $request->validate([
            'volume_ml' => ['required', 'integer', 'min:1', 'max:100000', Rule::unique('point_rules', 'volume_ml')->ignore($pointRule->id)],
            'points' => ['required', 'numeric', 'min:0', 'max:999999.99'],
        ]);

        $pointRule->update($data);

        return redirect()->route('settings.index')->with('success', 'Aturan konversi poin berhasil diperbarui.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PointRule $pointRule): RedirectResponse
    {
        $pointRule->delete();

        return redirect()->route('settings.index')->with('success', 'Aturan konversi poin berhasil dihapus.');
    }
}
