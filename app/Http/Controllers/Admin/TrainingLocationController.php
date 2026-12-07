<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingLocation;
use Illuminate\Http\Request;

class TrainingLocationController extends Controller
{
    /**
     * Daftar, tambah & edit lokasi sekarang ada di Schedules → tab Lokasi.
     * Alamat lama diarahkan ke sana supaya link lama tidak error.
     */
    public function index()
    {
        return redirect()->route('admin.schedules.index', ['tab' => 'lokasi']);
    }

    public function create()
    {
        return redirect()->route('admin.schedules.index', ['tab' => 'lokasi']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $validated['is_active'] = $request->boolean('is_active');

        TrainingLocation::create($validated);

        return redirect()
            ->route('admin.schedules.index', ['tab' => 'lokasi'])
            ->with('success', 'Lokasi berhasil ditambahkan!');
    }

    public function edit(TrainingLocation $location)
    {
        return redirect()->route('admin.schedules.index', ['tab' => 'lokasi']);
    }

    public function update(Request $request, TrainingLocation $location)
    {
        $validated = $request->validate($this->rules());
        $validated['is_active'] = $request->boolean('is_active');

        $location->update($validated);

        return redirect()
            ->route('admin.schedules.index', ['tab' => 'lokasi'])
            ->with('success', 'Lokasi berhasil diperbarui!');
    }

    public function destroy(TrainingLocation $location)
    {
        if ($location->schedules()->exists()) {
            return redirect()
                ->route('admin.schedules.index', ['tab' => 'lokasi'])
                ->with('error', 'Lokasi ini masih dipakai jadwal. Hapus atau pindahkan jadwalnya dulu.');
        }

        $location->delete();

        return redirect()
            ->route('admin.schedules.index', ['tab' => 'lokasi'])
            ->with('success', 'Lokasi berhasil dihapus!');
    }

    /**
     * Aturan isian form lokasi (dipakai saat tambah & edit).
     */
    private function rules(): array
    {
        return [
            'name'             => 'required|string|max:255',
            'address'          => 'required|string',
            'google_maps_link' => 'required|url|max:2048',
            'is_active'        => 'nullable|boolean',
        ];
    }
}