<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\TennisClass;
use Illuminate\Http\Request;

class TennisClassController extends Controller
{
    /**
     * Daftar, tambah & edit kelas sekarang ada di Schedules → tab Kelas.
     * Alamat lama diarahkan ke sana supaya link lama tidak error.
     */
    public function index()
    {
        return redirect()->route('admin.schedules.index', ['tab' => 'kelas']);
    }

    public function create()
    {
        return redirect()->route('admin.schedules.index', ['tab' => 'kelas']);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        TennisClass::create([
            'name'        => $validated['name'],
            'type'        => $validated['type'],
            'description' => $validated['description'] ?? null,
            'price'       => $validated['price'],
            'capacity'    => $validated['capacity'],
            'color'       => $validated['color'] ?? '#22c55e',
            'is_active'   => true,
        ]);

        return redirect()
            ->route('admin.schedules.index', ['tab' => 'kelas'])
            ->with('success', 'Kelas berhasil ditambahkan!');
    }

    public function edit(TennisClass $class)
    {
        return redirect()->route('admin.schedules.index', ['tab' => 'kelas']);
    }

    public function update(Request $request, TennisClass $class)
    {
        $validated = $request->validate($this->rules());

        // Form lama belum punya pilihan warna → pakai warna yang sudah ada.
        $validated['color'] = $validated['color'] ?? $class->color;

        $class->update($validated);

        return redirect()
            ->route('admin.schedules.index', ['tab' => 'kelas'])
            ->with('success', 'Kelas berhasil diperbarui!');
    }

    public function destroy(TennisClass $class)
    {
        // Kelas yang masih punya jadwal tidak boleh dihapus,
        // supaya jadwal & data booking member tidak ikut hilang.
        if (ClassSchedule::where('class_id', $class->id)->exists()) {
            return redirect()
                ->route('admin.schedules.index', ['tab' => 'kelas'])
                ->with('error', 'Kelas ini masih punya jadwal. Hapus atau pindahkan jadwalnya dulu.');
        }

        $class->delete();

        return redirect()
            ->route('admin.schedules.index', ['tab' => 'kelas'])
            ->with('success', 'Kelas berhasil dihapus!');
    }

    /**
     * Aturan isian form kelas (dipakai saat tambah & edit).
     */
    private function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:regular,private',
            'description' => 'nullable|string',
            'price'       => 'required|numeric|min:0',
            'capacity'    => 'required|integer|min:1',
            // Warna hex, contoh #22c55e
            'color'       => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }
}