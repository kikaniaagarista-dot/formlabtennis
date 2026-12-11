<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use Illuminate\Http\Request;

class MaintenanceController extends Controller
{
    /**
     * Halaman Admin → Maintenance: daftar saklar fitur.
     */
    public function index()
    {
        $features = collect(SiteSetting::FEATURES)->map(fn ($feature, $key) => $feature + [
            'key'     => $key,
            'paused'  => SiteSetting::paused($key),
            'message' => SiteSetting::pausedMessage($key),
        ]);

        return view('admin.maintenance', compact('features'));
    }

    /**
     * Nyalakan / matikan satu fitur.
     */
    public function toggle(Request $request, string $feature)
    {
        $data = $request->validate([
            'paused'  => 'required|in:0,1',
            'message' => 'nullable|string|max:200',
        ]);

        SiteSetting::set($feature . '_paused', $data['paused']);
        SiteSetting::set($feature . '_paused_message', $data['message'] ?? null);

        $label = SiteSetting::FEATURES[$feature]['label'];

        return redirect()->route('admin.maintenance.index')->with('success', $data['paused'] === '1'
            ? $label . ' dinonaktifkan (maintenance).'
            : $label . ' aktif kembali.');
    }
}