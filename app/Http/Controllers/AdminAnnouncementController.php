<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Announcement;
use Illuminate\Support\Facades\Auth;

class AdminAnnouncementController extends Controller
{
    public function index()
    {
        $announcements = Announcement::orderBy('created_at', 'desc')->get();
        return view('admin.announcements.index', compact('announcements'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'content'     => 'required|string',
            'target_role' => 'required|in:all,guru,siswa,admin',
            'is_active'   => 'nullable|boolean',
            'starts_at'   => 'nullable|date',
            'ends_at'     => 'nullable|date|after_or_equal:starts_at',
        ]);

        Announcement::create([
            'title'       => $validated['title'],
            'content'     => $validated['content'],
            'target_role' => $validated['target_role'],
            'is_active'   => $request->has('is_active'),
            'starts_at'   => $validated['starts_at'] ?? null,
            'ends_at'     => $validated['ends_at'] ?? null,
            'created_by'  => Auth::id(),
        ]);

        return redirect()->route('admin.announcements')->with('success', 'Pengumuman berhasil dibuat.');
    }

    public function update(Request $request, $id)
    {
        $ann = Announcement::findOrFail($id);
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'content'     => 'required|string',
            'target_role' => 'required|in:all,guru,siswa,admin',
            'is_active'   => 'nullable|boolean',
            'starts_at'   => 'nullable|date',
            'ends_at'     => 'nullable|date|after_or_equal:starts_at',
        ]);

        $ann->update([
            'title'       => $validated['title'],
            'content'     => $validated['content'],
            'target_role' => $validated['target_role'],
            'is_active'   => $request->has('is_active'),
            'starts_at'   => $validated['starts_at'] ?? null,
            'ends_at'     => $validated['ends_at'] ?? null,
        ]);

        return redirect()->route('admin.announcements')->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $ann = Announcement::findOrFail($id);
        $ann->delete();
        return redirect()->route('admin.announcements')->with('success', 'Pengumuman berhasil dihapus.');
    }
}
