<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClassSchedule;
use App\Models\TennisClass;
use Illuminate\Http\Request;

class TennisClassController extends Controller
{
    /**
     * Halaman daftar kelas sekarang ada di Schedules → tab Kelas.
     * Halaman lama (index/create/edit) tetap dipakai sampai langkah K7.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');
        $type = $request->input('type');

        $query = TennisClass::query();

        if ($search) {
            $query->where('name', 'like', "%{$search}%");
        }

        if ($type) {
            $query->where('type', $type);
        }

        $classes = $query->latest()->paginate(10)->withQueryString();

        return view('admin.classes', compact('classes'));
    }

    public function create()
    {
        return view('admin.classes-create');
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
        return view('admin.classes-edit', [
            'tennisClass' => $class,
        ]);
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