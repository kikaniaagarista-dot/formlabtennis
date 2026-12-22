<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PromoCode;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Admin → Promo: buat, aktif/nonaktifkan, dan hapus kode promo.
 */
class PromoCodeController extends Controller
{
    public function index()
    {
        // Voucher level (milik member tertentu) tidak ditampilkan di sini supaya daftar tetap rapi.
        $promos = PromoCode::whereNull('user_id')->latest()->get()->map(function ($promo) {
            $promo->used = $promo->usedCount();

            return $promo;
        });

        return view('admin.promos', compact('promos'));
    }

    public function store(Request $request)
    {
        $request->merge(['code' => strtoupper(trim((string) $request->input('code')))]);

        $data = $request->validate([
            'code'           => ['required', 'string', 'max:30', 'regex:/^[A-Z0-9_-]+$/', Rule::unique('promo_codes', 'code')],
            'type'           => 'required|in:percent,fixed',
            'value'          => ['required', 'integer', 'min:1', $request->input('type') === 'percent' ? 'max:100' : 'max:100000000'],
            'max_uses'       => 'nullable|integer|min:1',
            'one_per_member' => 'nullable|boolean',
            'starts_at'      => 'nullable|date',
            'ends_at'        => 'nullable|date|after_or_equal:starts_at',
        ], [
            'code.regex'  => 'Kode hanya boleh huruf, angka, - dan _ (tanpa spasi).',
            'code.unique' => 'Kode ini sudah ada.',
            'value.max'   => 'Diskon persen maksimal 100.',
        ]);

        PromoCode::create($data + [
            'one_per_member' => $request->boolean('one_per_member'),
            'is_active'      => true,
        ]);

        return redirect()->route('admin.promos.index')->with('success', 'Kode promo ' . $data['code'] . ' dibuat.');
    }

    public function toggle(PromoCode $promo)
    {
        $promo->update(['is_active' => ! $promo->is_active]);

        return redirect()->route('admin.promos.index')->with('success', 'Kode ' . $promo->code
            . ($promo->is_active ? ' diaktifkan.' : ' dinonaktifkan.'));
    }

    public function destroy(PromoCode $promo)
    {
        $promo->delete();

        return redirect()->route('admin.promos.index')->with('success', 'Kode ' . $promo->code . ' dihapus.');
    }
}