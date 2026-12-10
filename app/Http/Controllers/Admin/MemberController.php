<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;

class MemberController extends Controller
{
    /**
     * Daftar member + pencarian nama / email.
     */
    public function index(Request $request)
    {
        $search = $request->input('search');

        $query = User::where('role', 'member');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        $members = $query->latest()->paginate(10)->withQueryString();

        return view('admin.members', compact('members'));
    }

    /**
     * Hapus satu member. Hanya akun member, admin tidak bisa terhapus dari sini.
     */
    public function destroy($id)
    {
        $member = User::where('role', 'member')->findOrFail($id);

        $member->delete();

        return redirect('/admin/members')
            ->with('success', 'Member deleted successfully!');
    }

    /**
     * Hapus banyak member sekaligus (hanya akun member, admin tidak ikut).
     */
    public function bulkDestroy(Request $request)
    {
        $data = $request->validate([
            'ids'   => 'required|array|min:1',
            'ids.*' => 'integer',
        ], [
            'ids.required' => 'Pilih minimal satu member untuk dihapus.',
        ]);

        $deleted = User::where('role', 'member')
            ->whereIn('id', $data['ids'])
            ->delete();

        return redirect()->back()
            ->with('success', $deleted . ' member berhasil dihapus.');
    }
}