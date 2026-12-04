<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TrainingLocation;
use Illuminate\Http\Request;

class TrainingLocationController extends Controller
{
    /**
     * Halaman daftar lokasi sekarang ada di Schedules → tab Lokasi.
     * Halaman lama (index/create/edit) tetap dipakai sampai langkah K7.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = TrainingLocation::query();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        $locations = $query->latest()->paginate(10)->withQueryString();

        return view('admin.locations.index', compact('locations'));
    }

    public function create()
    {
        return view('admin.locations.create');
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
        return view('admin.locations.edit', compact('location'));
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