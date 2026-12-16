<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\InstitutionSetting;

class AdminInstitutionSettingController extends Controller
{
    public function index()
    {
        $pimpinan = InstitutionSetting::getPimpinan();
        return view('admin.settings', compact('pimpinan'));
    }

    public function update(Request $request)
    {
        $validated = $request->validate([
            'kepala_pimpinan_nama'      => 'required|string|max:255',
            'kepala_pimpinan_gelar'     => 'nullable|string|max:255',
            'kepala_pimpinan_nip_niy'   => 'nullable|string|max:100',
            'jabatan_pimpinan'          => 'required|string|max:255',
            'nama_instansi'             => 'nullable|string|max:255',
            'alamat_instansi'           => 'nullable|string|max:500',
        ], [
            'kepala_pimpinan_nama.required' => 'Nama Ketua Pimpinan wajib diisi.',
            'jabatan_pimpinan.required'     => 'Jabatan Pimpinan wajib diisi.',
        ]);

        $keys = [
            'kepala_pimpinan_nama',
            'kepala_pimpinan_gelar',
            'kepala_pimpinan_nip_niy',
            'jabatan_pimpinan',
            'nama_instansi',
            'alamat_instansi',
        ];

        foreach ($keys as $key) {
            InstitutionSetting::updateOrCreate(
                ['key' => $key],
                ['value' => $validated[$key] ?? '']
            );
        }

        return redirect()->route('admin.settings')
            ->with('success', 'Pengaturan instansi berhasil disimpan.');
    }
}
