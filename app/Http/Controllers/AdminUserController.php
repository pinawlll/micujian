<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class AdminUserController extends Controller
{
    public function index()
    {
        $totalUsers = User::count();
        $totalAdmins = User::where('role', 'admin')->count();
        $totalGurus = User::where('role', 'guru')->count();
        $totalSiswa = User::where('role', 'siswa')->count();

        return view('admin.users.index', compact(
            'totalUsers',
            'totalAdmins',
            'totalGurus',
            'totalSiswa'
        ));
    }

    public function gurus()
    {
        $gurus = $this->applySearchFilter(User::where('role', 'guru'))
            ->orderBy('name', 'asc')
            ->get();

        $totalGurus = $gurus->count();

        return view('admin.users.gurus', compact('gurus', 'totalGurus'));
    }

    public function siswas(Request $request)
    {
        $jenjangStructure = [
            'MTs' => Exam::CLASSES_MTS,
            'MA'  => Exam::CLASSES_MA,
        ];

        $isLulusView = strtolower(trim((string) $request->query('status', ''))) === 'lulus';
        $rawLulusJenjang = strtoupper(trim((string) $request->query('lulus_jenjang', '')));
        $lulusJenjang = $isLulusView ? match ($rawLulusJenjang) {
            'MTS' => 'MTs',
            'MA'  => 'MA',
            default => null,
        } : null;

        $rawJenjang = strtoupper(trim((string) $request->query('jenjang', '')));
        $selectedJenjang = !$isLulusView ? match ($rawJenjang) {
            'MTS' => 'MTs',
            'MA'  => 'MA',
            default => null,
        } : null;

        $rawKelas = trim((string) $request->query('kelas', ''));
        $selectedKelas = null;
        if ($selectedJenjang && in_array($rawKelas, $jenjangStructure[$selectedJenjang], true)) {
            $selectedKelas = $rawKelas;
        }

        $allSiswas = User::where('role', 'siswa')->get();
        $jenjangCounts = [
            'MTs' => $allSiswas->filter(fn ($u) => strtoupper(trim((string) $u->jenjang)) === 'MTS' && in_array(trim((string) $u->kelas), Exam::CLASSES_MTS, true))->count(),
            'MA'  => $allSiswas->filter(fn ($u) => strtoupper(trim((string) $u->jenjang)) === 'MA' && in_array(trim((string) $u->kelas), Exam::CLASSES_MA, true))->count(),
        ];
        $allLulus = $allSiswas->filter(fn ($u) => strcasecmp(trim((string) $u->kelas), 'Lulus') === 0);
        $lulusCount = $allLulus->count();
        $lulusCounts = [
            'all' => $lulusCount,
            'MTs' => $allLulus->filter(fn ($u) => strtoupper(trim((string) $u->jenjang)) === 'MTS')->count(),
            'MA'  => $allLulus->filter(fn ($u) => strtoupper(trim((string) $u->jenjang)) === 'MA')->count(),
        ];

        $kelasCounts = [];
        if ($selectedJenjang) {
            foreach ($jenjangStructure[$selectedJenjang] as $kelasName) {
                $kelasCounts[$kelasName] = $allSiswas
                    ->filter(fn ($u) => strtoupper(trim((string) $u->jenjang)) === strtoupper($selectedJenjang) && trim((string) $u->kelas) === $kelasName)
                    ->count();
            }
        }

        $hasSearch = $request->filled('search');
        $siswas = collect();
        $lulusSections = collect();
        if ($isLulusView || $selectedKelas || $hasSearch) {
            $query = $this->applySearchFilter(User::where('role', 'siswa'))
                ->when($isLulusView, fn ($q) => $q->where('kelas', 'Lulus'))
                ->when($isLulusView && $lulusJenjang, fn ($q) => $q->where('jenjang', $lulusJenjang))
                ->when(!$isLulusView && $selectedJenjang, fn ($q) => $q->where('jenjang', $selectedJenjang))
                ->when(!$isLulusView && $selectedKelas, fn ($q) => $q->where('kelas', $selectedKelas))
                ->orderBy('name', 'asc');
            $siswas = $query->get();

            if ($isLulusView) {
                $targetLulusJenjangs = $lulusJenjang ? [$lulusJenjang] : ['MTs', 'MA'];
                foreach ($targetLulusJenjangs as $jName) {
                    $lulusSections->push([
                        'jenjang'  => $jName,
                        'label'    => "Lulusan {$jName}",
                        'students' => $siswas->filter(fn ($u) => strtoupper(trim((string) $u->jenjang)) === strtoupper($jName))->values(),
                    ]);
                }
            }
        }

        $totalSiswa = $allSiswas->count();

        return view('admin.users.siswas', compact(
            'jenjangStructure',
            'selectedJenjang',
            'selectedKelas',
            'isLulusView',
            'lulusJenjang',
            'lulusCounts',
            'lulusSections',
            'jenjangCounts',
            'lulusCount',
            'kelasCounts',
            'siswas',
            'hasSearch',
            'totalSiswa'
        ));
    }

    public function create()
    {
        $importPreview = session('student_import_preview');

        return view('admin.users.create', compact('importPreview'));
    }

    public function store(Request $request)
    {
        $roleInput = $request->input('role');
        $allowedClasses = ($roleInput === 'siswa')
            ? Exam::getClassesByJenjang($request->input('jenjang'))
            : Exam::getAllClasses();

        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'role'             => 'required|in:siswa,guru',
            'nip'              => 'required_if:role,guru|nullable|string|max:50|unique:users,nip',
            'nis'              => 'required_if:role,siswa|nullable|string|max:20|unique:users,nis',
            'jenjang'          => 'required_if:role,siswa|nullable|in:MTs,MA',
            'kelas'            => ['required_if:role,siswa', 'nullable', 'string', 'max:20', Rule::in($allowedClasses)],
            'taught_classes'   => 'nullable|array',
            'taught_classes.*' => ['string', 'max:50', Rule::in(Exam::getAllClasses())],
            'tanggal_lahir'    => 'nullable|date',
            'tempat_lahir'     => 'nullable|string|max:100',
            'jenis_kelamin'    => 'nullable|in:Laki-laki,Perempuan',
            'email'            => 'nullable|email|max:255|unique:users,email',
            'password'         => 'required|string|min:6|confirmed',
        ], [
            'role.in'               => 'Role harus Siswa atau Guru.',
            'nip.required_if'       => 'NIP Guru wajib diisi.',
            'nip.unique'            => 'NIP Guru sudah terdaftar.',
            'nis.required_if'       => 'NIS Siswa wajib diisi.',
            'nis.unique'            => 'NIS Siswa sudah terdaftar.',
            'jenjang.required_if'   => 'Jenjang pendidikan siswa wajib dipilih.',
            'kelas.required_if'     => 'Kelas siswa wajib dipilih.',
            'kelas.in'              => 'Pilihan kelas tidak sesuai dengan jenjang (gunakan Kelas 7-9 untuk MTs atau Kelas 10-12 untuk MA).',
            'taught_classes.*.in'   => 'Kelas ajar guru harus menggunakan standar Kelas 7 sampai Kelas 12.',
            'email.unique'          => 'Alamat email sudah digunakan oleh akun lain.',
            'password.min'          => 'Password minimal harus 6 karakter.',
            'password.confirmed'    => 'Konfirmasi password tidak cocok.',
        ]);

        $identity = $validated['role'] === 'guru'
            ? trim((string) ($validated['nip'] ?? ''))
            : trim((string) ($validated['nis'] ?? ''));

        $username = $this->generateUniqueUsername($identity !== '' ? $identity : $validated['name']);
        $email = !empty(trim((string) ($validated['email'] ?? '')))
            ? trim((string) $validated['email'])
            : $this->generateUniqueEmail($username);

        $isGuru = $validated['role'] === 'guru';

        $user = User::create([
            'name'           => trim($validated['name']),
            'username'       => $username,
            'role'           => $validated['role'],
            'nip'            => $isGuru ? trim((string) $validated['nip']) : null,
            'nis'            => $isGuru ? null : trim((string) $validated['nis']),
            'jenjang'        => $isGuru ? null : $validated['jenjang'],
            'kelas'          => $isGuru ? null : Exam::normalizeClassName($validated['kelas']),
            'taught_classes' => $isGuru ? Exam::normalizeClassList($validated['taught_classes'] ?? []) : [],
            'tanggal_lahir'  => $validated['tanggal_lahir'] ?? null,
            'tempat_lahir'   => !empty($validated['tempat_lahir']) ? trim((string) $validated['tempat_lahir']) : null,
            'jenis_kelamin'  => $validated['jenis_kelamin'] ?? null,
            'email'          => $email,
            'password'       => bcrypt($validated['password']),
            'plain_password' => $validated['password'],
        ]);

        return redirect()->route($this->routeNameForRole($user->role))
            ->with('success', "Akun {$user->name} ({$user->role}) berhasil dibuat.");
    }

    public function edit(User $user)
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index')
                ->with('error', 'Akun Administrator dikelola melalui halaman Profil pribadi.');
        }

        return view('admin.users.edit', compact('user'));
    }

    public function update(Request $request, User $user)
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index')
                ->with('error', 'Akun Administrator tidak dapat diubah melalui daftar manajemen akun.');
        }

        $targetRole = $request->input('role', $user->role);
        $allowedClasses = ($targetRole === 'siswa')
            ? Exam::getClassesByJenjang($request->input('jenjang', $user->jenjang))
            : Exam::getAllClasses();

        $validated = $request->validate([
            'name'             => 'required|string|max:255',
            'role'             => 'required|in:siswa,guru',
            'nip'              => ['required_if:role,guru', 'nullable', 'string', 'max:50', Rule::unique('users', 'nip')->ignore($user->id)],
            'nis'              => ['required_if:role,siswa', 'nullable', 'string', 'max:20', Rule::unique('users', 'nis')->ignore($user->id)],
            'jenjang'          => 'required_if:role,siswa|nullable|in:MTs,MA',
            'kelas'            => ['required_if:role,siswa', 'nullable', 'string', 'max:20', Rule::in($allowedClasses)],
            'taught_classes'   => 'nullable|array',
            'taught_classes.*' => ['string', 'max:50', Rule::in(Exam::getAllClasses())],
            'tanggal_lahir'    => 'nullable|date',
            'tempat_lahir'     => 'nullable|string|max:100',
            'jenis_kelamin'    => 'nullable|in:Laki-laki,Perempuan',
            'email'            => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password'         => 'nullable|string|min:6|confirmed',
        ], [
            'role.in'               => 'Role harus Siswa atau Guru.',
            'nip.required_if'       => 'NIP Guru wajib diisi.',
            'nip.unique'            => 'NIP Guru sudah digunakan oleh akun lain.',
            'nis.required_if'       => 'NIS Siswa wajib diisi.',
            'nis.unique'            => 'NIS Siswa sudah digunakan oleh akun lain.',
            'jenjang.required_if'   => 'Jenjang pendidikan siswa wajib dipilih.',
            'kelas.required_if'     => 'Kelas siswa wajib dipilih.',
            'kelas.in'              => 'Pilihan kelas tidak sesuai dengan jenjang (gunakan Kelas 7-9 untuk MTs atau Kelas 10-12 untuk MA).',
            'taught_classes.*.in'   => 'Kelas ajar guru harus menggunakan standar Kelas 7 sampai Kelas 12.',
            'email.unique'          => 'Alamat email sudah digunakan oleh akun lain.',
            'password.min'          => 'Password baru minimal harus 6 karakter.',
            'password.confirmed'    => 'Konfirmasi password baru tidak cocok.',
        ]);

        $isGuru = $validated['role'] === 'guru';
        $identity = $isGuru
            ? trim((string) ($validated['nip'] ?? ''))
            : trim((string) ($validated['nis'] ?? ''));

        $username = $this->generateUniqueUsername($identity !== '' ? $identity : $validated['name'], $user->id);

        $rawEmail = trim((string) ($validated['email'] ?? ''));
        $email = $rawEmail !== ''
            ? $rawEmail
            : ($user->email ?: $this->generateUniqueEmail($username, $user->id));

        $data = [
            'name'           => trim($validated['name']),
            'username'       => $username,
            'role'           => $validated['role'],
            'nip'            => $isGuru ? trim((string) $validated['nip']) : null,
            'nis'            => $isGuru ? null : trim((string) $validated['nis']),
            'jenjang'        => $isGuru ? null : $validated['jenjang'],
            'kelas'          => $isGuru ? null : Exam::normalizeClassName($validated['kelas']),
            'taught_classes' => $isGuru ? Exam::normalizeClassList($request->input('taught_classes', [])) : [],
            'email'          => $email,
        ];

        if ($request->has('tanggal_lahir')) {
            $data['tanggal_lahir'] = $validated['tanggal_lahir'] ?? null;
        }
        if ($request->has('tempat_lahir')) {
            $data['tempat_lahir'] = !empty($validated['tempat_lahir']) ? trim((string) $validated['tempat_lahir']) : null;
        }
        if ($request->has('jenis_kelamin')) {
            $data['jenis_kelamin'] = $validated['jenis_kelamin'] ?? null;
        }

        if ($request->filled('password')) {
            $data['password'] = bcrypt($validated['password']);
            $data['plain_password'] = $validated['password'];
        }

        $user->update($data);

        return redirect()->route($this->routeNameForRole($user->role))
            ->with('success', "Akun {$user->name} berhasil diperbarui.");
    }

    public function resetPassword(User $user)
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index')
                ->with('error', 'Reset password akun Administrator dilakukan melalui halaman Profil.');
        }

        return view('admin.users.reset-password', compact('user'));
    }

    public function doResetPassword(Request $request, User $user)
    {
        if ($user->role === 'admin') {
            return redirect()->route('admin.users.index')
                ->with('error', 'Reset password akun Administrator tidak diizinkan melalui halaman ini.');
        }

        $validated = $request->validate([
            'new_password'              => 'required|string|min:6|confirmed',
            'new_password_confirmation' => 'required|string|min:6',
        ], [
            'new_password.required'  => 'Password baru wajib diisi.',
            'new_password.min'       => 'Password baru minimal harus 6 karakter.',
            'new_password.confirmed' => 'Konfirmasi password baru tidak cocok.',
        ]);

        $user->password = bcrypt($validated['new_password']);
        $user->plain_password = $validated['new_password'];
        $user->save();

        return redirect()->route($this->routeNameForRole($user->role))
            ->with('success', "Password akun {$user->name} berhasil direset.");
    }

    public function destroy(Request $request, User $user)
    {
        if ($user->role === 'admin' || (int) $user->id === (int) Auth::id()) {
            return redirect()->route('admin.users.index')
                ->with('error', 'Akun Administrator tidak dapat dihapus.');
        }

        $avatarPath = $user->getRawOriginal('avatar') ?: $user->getRawOriginal('profile_photo');
        if ($avatarPath) {
            $cleanPath = ltrim((string) preg_replace('/^(public\/|storage\/)+/', '', $avatarPath), '/');
            if (Storage::disk('public')->exists($cleanPath)) {
                Storage::disk('public')->delete($cleanPath);
            }
        }

        $deletedName = $user->name;
        $deletedRole = $user->role;
        $user->delete();

        $redirectParams = [];
        if ($deletedRole === 'siswa') {
            $redirectParams = array_filter([
                'jenjang' => match (strtoupper(trim((string) $request->query('jenjang', '')))) {
                    'MTS' => 'MTs',
                    'MA'  => 'MA',
                    default => null,
                },
                'kelas' => trim((string) $request->query('kelas', '')),
            ], fn ($value) => $value !== null && $value !== '');
        }

        if (!isset($redirectParams['jenjang'])) {
            unset($redirectParams['kelas']);
        } elseif (!in_array($redirectParams['kelas'] ?? null, Exam::getClassesByJenjang($redirectParams['jenjang']), true)) {
            unset($redirectParams['kelas']);
        }

        return redirect()->route($this->routeNameForRole($deletedRole), $redirectParams)
            ->with('success', "Akun {$deletedName} berhasil dihapus.");
    }

    public function exportExcel(?string $role = null)
    {
        $roles = in_array($role, ['guru', 'siswa'], true) ? [$role] : ['guru', 'siswa'];
        [$selectedJenjang, $selectedKelas, $isLulusExport, $lulusJenjang] = $role === 'siswa'
            ? $this->resolveSiswaExportFilter()
            : [null, null, false, null];

        $query = $this->applySearchFilter(User::whereIn('role', $roles))
            ->when($isLulusExport, fn ($q) => $q->where('kelas', 'Lulus'))
            ->when($isLulusExport && $lulusJenjang, fn ($q) => $q->where('jenjang', $lulusJenjang))
            ->when(!$isLulusExport && $selectedJenjang, fn ($q) => $q->where('jenjang', $selectedJenjang))
            ->when(!$isLulusExport && $selectedKelas, fn ($q) => $q->where('kelas', $selectedKelas))
            ->orderBy('name', 'asc');

        $users = $query->get();

        $gurus = $users->where('role', 'guru')->values();
        $siswaByJenjang = $this->groupSiswaByJenjangAndClass($users->where('role', 'siswa'));

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);

        if ($role === 'guru') {
            $sheet->setTitle('Akun Guru MICXAM');
            $this->populateGuruExcelSheet($sheet, $gurus);
            $filename = 'rekap-akun-guru-micxam-' . now()->format('Ymd_His') . '.xlsx';
        } elseif ($role === 'siswa') {
            if ($isLulusExport) {
                $lulusSections = $this->buildSiswaLulusExportSections($users->where('role', 'siswa'), $lulusJenjang);
                $this->populateSiswaLulusMultiSheetExcel($spreadsheet, $lulusSections);
                $slug = $lulusJenjang ? '-lulus-' . Str::slug($lulusJenjang) : '-lulus';
                $filename = "rekap-akun-siswa{$slug}-micxam-" . now()->format('Ymd_His') . '.xlsx';
            } else {
                $siswaSections = $this->buildSiswaExportSections($users->where('role', 'siswa'), $selectedJenjang, $selectedKelas);
                $this->populateSiswaMultiSheetExcel($spreadsheet, $siswaSections);
                $slug = $this->buildSiswaExportFilenameSlug($selectedJenjang, $selectedKelas);
                $filename = "rekap-akun-siswa{$slug}-micxam-" . now()->format('Ymd_His') . '.xlsx';
            }
        } else {
            $sheet->setTitle('Daftar Akun MICXAM');
            $siswaGrouped = $this->sortGroupedByStandardClass(
                $users->where('role', 'siswa')->groupBy(fn ($u) => $u->kelas ?: 'Belum Ditentukan')
            );
            $this->populateCombinedExcelSheet($sheet, $gurus, $siswaGrouped);
            $filename = 'rekap-akun-micxam-' . now()->format('Ymd_His') . '.xlsx';
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function exportPdf(?string $role = null)
    {
        $roles = in_array($role, ['guru', 'siswa'], true) ? [$role] : ['guru', 'siswa'];
        [$selectedJenjang, $selectedKelas, $isLulusExport, $lulusJenjang] = $role === 'siswa'
            ? $this->resolveSiswaExportFilter()
            : [null, null, false, null];

        $users = $this->applySearchFilter(User::whereIn('role', $roles))
            ->when($isLulusExport, fn ($q) => $q->where('kelas', 'Lulus'))
            ->when($isLulusExport && $lulusJenjang, fn ($q) => $q->where('jenjang', $lulusJenjang))
            ->when(!$isLulusExport && $selectedJenjang, fn ($q) => $q->where('jenjang', $selectedJenjang))
            ->when(!$isLulusExport && $selectedKelas, fn ($q) => $q->where('kelas', $selectedKelas))
            ->orderBy('name', 'asc')
            ->get();

        $gurus = $users->where('role', 'guru')->values();
        $siswaByJenjang = $this->groupSiswaByJenjangAndClass($users->where('role', 'siswa'));
        $siswaGrouped = $this->sortGroupedByStandardClass(
            $users->where('role', 'siswa')->groupBy(fn ($u) => $u->kelas ?: 'Belum Ditentukan')
        );

        $exportRole = $role;
        $exportScopeLabel = $role === 'siswa'
            ? ($isLulusExport
                ? ($lulusJenjang ? "Lulusan {$lulusJenjang}" : 'Siswa Lulus (MTs & MA)')
                : $this->buildSiswaExportScopeLabel($selectedJenjang, $selectedKelas))
            : null;
        $siswaSections = $role === 'siswa'
            ? ($isLulusExport
                ? $this->buildSiswaLulusExportSections($users->where('role', 'siswa'), $lulusJenjang)
                : $this->buildSiswaExportSections($users->where('role', 'siswa'), $selectedJenjang, $selectedKelas))
            : collect();

        $html = view('admin.users.export-pdf', compact(
            'users',
            'gurus',
            'siswaGrouped',
            'siswaByJenjang',
            'siswaSections',
            'exportRole',
            'exportScopeLabel',
            'isLulusExport'
        ))->render();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $pdf = $dompdf->output();

        $lulusSlug = $lulusJenjang ? '-lulus-' . Str::slug($lulusJenjang) : '-lulus';
        $prefix = match ($role) {
            'guru' => 'rekap-akun-guru-micxam-',
            'siswa' => 'rekap-akun-siswa' . ($isLulusExport ? $lulusSlug : $this->buildSiswaExportFilenameSlug($selectedJenjang, $selectedKelas)) . '-micxam-',
            default => 'rekap-akun-micxam-',
        };

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $prefix . now()->format('Ymd_His') . '.pdf"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    private function resolveSiswaExportFilter(): array
    {
        $jenjangStructure = [
            'MTs' => Exam::CLASSES_MTS,
            'MA'  => Exam::CLASSES_MA,
        ];

        $isLulus = strtolower(trim((string) request('status', ''))) === 'lulus';
        $rawLulusJenjang = strtoupper(trim((string) request('lulus_jenjang', '')));
        $lulusJenjang = $isLulus ? match ($rawLulusJenjang) {
            'MTS' => 'MTs',
            'MA'  => 'MA',
            default => null,
        } : null;

        $rawJenjang = strtoupper(trim((string) request('jenjang', '')));
        $selectedJenjang = !$isLulus ? match ($rawJenjang) {
            'MTS' => 'MTs',
            'MA'  => 'MA',
            default => null,
        } : null;

        $rawKelas = trim((string) request('kelas', ''));
        $selectedKelas = null;
        if ($selectedJenjang && in_array($rawKelas, $jenjangStructure[$selectedJenjang], true)) {
            $selectedKelas = $rawKelas;
        } elseif (!$isLulus && !$selectedJenjang && in_array($rawKelas, Exam::getAllClasses(), true)) {
            $selectedKelas = $rawKelas;
        }

        return [$selectedJenjang, $selectedKelas, $isLulus, $lulusJenjang];
    }

    private function buildSiswaExportScopeLabel(?string $jenjang, ?string $kelas): ?string
    {
        if ($jenjang && $kelas) {
            return "Jenjang {$jenjang} — {$kelas}";
        }
        if ($jenjang) {
            return "Jenjang {$jenjang}";
        }
        if ($kelas) {
            return $kelas;
        }
        return null;
    }

    private function buildSiswaExportFilenameSlug(?string $jenjang, ?string $kelas): string
    {
        $parts = array_filter([
            $jenjang ? Str::slug($jenjang) : null,
            $kelas ? Str::slug($kelas) : null,
        ]);

        return $parts ? '-' . implode('-', $parts) : '';
    }

    private function buildSiswaLulusExportSections($siswas, ?string $lulusJenjang)
    {
        $targetJenjangs = $lulusJenjang ? [$lulusJenjang] : ['MA', 'MTs'];
        $sections = collect();

        foreach ($targetJenjangs as $jenjangName) {
            $matched = $this->sortStudentsByClassAndName(
                $siswas->filter(fn ($u) => strtoupper(trim((string) $u->jenjang)) === strtoupper($jenjangName))
            );
            $sections->push([
                'jenjang'  => $jenjangName,
                'kelas'    => 'Lulus',
                'label'    => "Lulusan {$jenjangName}",
                'students' => $matched,
            ]);
        }

        return $sections;
    }

    private function populateSiswaLulusMultiSheetExcel(Spreadsheet $spreadsheet, $lulusSections): void
    {
        $styles = $this->excelStyles();
        $headers = [
            'A' => 'No',
            'B' => 'Nama Lengkap',
            'C' => 'NIS',
            'D' => 'Jenjang',
            'E' => 'Tahun Lulus',
            'F' => 'Status',
            'G' => 'Password',
            'H' => 'Email',
        ];

        foreach ($lulusSections->values() as $idx => $section) {
            $sheet = $idx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
            $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
            $sheet->setTitle(mb_substr($section['label'], 0, 31));

            $this->applyExcelHeaderBlock($sheet, 'H', 'REKAPITULASI SISWA LULUS (' . strtoupper($section['label']) . ')');

            foreach ($headers as $col => $title) {
                $sheet->setCellValue($col . '5', $title);
            }
            $sheet->getStyle('A5:H5')->applyFromArray($styles['header']);
            $sheet->getRowDimension(5)->setRowHeight(24);

            $row = 6;
            $no = 1;
            $students = $section['students'];

            if ($students->isEmpty()) {
                $sheet->mergeCells("A{$row}:H{$row}");
                $sheet->setCellValue("A{$row}", 'Belum ada siswa lulus pada kategori ini.');
                $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['data']);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$row}")->getFont()->setItalic(true);
                $row++;
            } else {
                foreach ($students as $siswa) {
                    $tahunLulus = $siswa->graduation_year ?: ($siswa->updated_at ? $siswa->updated_at->format('Y') : '-');
                    $sheet->setCellValue("A{$row}", $no++);
                    $sheet->setCellValue("B{$row}", $siswa->name);
                    $sheet->setCellValueExplicit("C{$row}", (string) ($siswa->nis ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("D{$row}", $siswa->jenjang ?? '-');
                    $sheet->setCellValue("E{$row}", (string) $tahunLulus);
                    $sheet->setCellValue("F{$row}", 'Lulus');
                    $sheet->setCellValueExplicit("G{$row}", (string) ($siswa->plain_password ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("H{$row}", $siswa->email);

                    $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['data']);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G{$row}")->getFont()->setBold(true)->getColor()->setRGB('174D3A');
                    $row++;
                }
            }

            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", "Total {$section['label']}");
            $sheet->mergeCells("G{$row}:H{$row}");
            $sheet->setCellValue("G{$row}", $students->count() . ' Siswa');
            $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['summary']);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);
    }

    private function buildSiswaExportSections($siswas, ?string $selectedJenjang, ?string $selectedKelas)
    {
        $jenjangStructure = [
            'MA'  => array_reverse(Exam::CLASSES_MA),
            'MTs' => array_reverse(Exam::CLASSES_MTS),
        ];

        $targetJenjangs = $selectedJenjang ? [$selectedJenjang] : ['MA', 'MTs'];
        $sections = collect();

        foreach ($targetJenjangs as $jenjangName) {
            $classes = $jenjangStructure[$jenjangName] ?? [];
            if ($selectedKelas && in_array($selectedKelas, $classes, true)) {
                $classes = [$selectedKelas];
            }

            foreach ($classes as $kelasName) {
                $matched = $this->sortStudentsByClassAndName(
                    $siswas->filter(function ($u) use ($jenjangName, $kelasName) {
                        return strtoupper(trim((string) $u->jenjang)) === strtoupper($jenjangName)
                            && trim((string) $u->kelas) === $kelasName;
                    })
                );

                $sections->push([
                    'jenjang'  => $jenjangName,
                    'kelas'    => $kelasName,
                    'label'    => "{$jenjangName} - {$kelasName}",
                    'students' => $matched,
                ]);
            }
        }

        return $sections;
    }

    private function populateSiswaMultiSheetExcel(Spreadsheet $spreadsheet, $siswaSections): void
    {
        $styles = $this->excelStyles();
        $headers = [
            'A' => 'No',
            'B' => 'Nama Lengkap',
            'C' => 'NIS',
            'D' => 'Jenjang',
            'E' => 'Kelas',
            'F' => 'Role',
            'G' => 'Password',
            'H' => 'Email',
        ];

        foreach ($siswaSections->values() as $idx => $section) {
            $sheet = $idx === 0 ? $spreadsheet->getActiveSheet() : $spreadsheet->createSheet();
            $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
            $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
            $sheet->setTitle(mb_substr($section['label'], 0, 31));

            $this->applyExcelHeaderBlock($sheet, 'H', 'REKAPITULASI AKUN SISWA (' . strtoupper($section['label']) . ')');

            foreach ($headers as $col => $title) {
                $sheet->setCellValue($col . '5', $title);
            }
            $sheet->getStyle('A5:H5')->applyFromArray($styles['header']);
            $sheet->getRowDimension(5)->setRowHeight(24);

            $row = 6;
            $no = 1;
            $students = $section['students'];

            if ($students->isEmpty()) {
                $sheet->mergeCells("A{$row}:H{$row}");
                $sheet->setCellValue("A{$row}", 'Belum ada siswa pada kelas ini.');
                $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['data']);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("A{$row}")->getFont()->setItalic(true);
                $row++;
            } else {
                foreach ($students as $siswa) {
                    $sheet->setCellValue("A{$row}", $no++);
                    $sheet->setCellValue("B{$row}", $siswa->name);
                    $sheet->setCellValueExplicit("C{$row}", (string) ($siswa->nis ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("D{$row}", $siswa->jenjang ?? '-');
                    $sheet->setCellValue("E{$row}", $siswa->kelas ?? '-');
                    $sheet->setCellValue("F{$row}", 'siswa');
                    $sheet->setCellValueExplicit("G{$row}", (string) ($siswa->plain_password ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("H{$row}", $siswa->email);

                    $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['data']);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G{$row}")->getFont()->setBold(true)->getColor()->setRGB('174D3A');
                    $row++;
                }
            }

            $sheet->mergeCells("A{$row}:F{$row}");
            $sheet->setCellValue("A{$row}", "Total Akun {$section['label']}");
            $sheet->mergeCells("G{$row}:H{$row}");
            $sheet->setCellValue("G{$row}", $students->count() . ' Akun Siswa');
            $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['summary']);
            $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            foreach (range('A', 'H') as $col) {
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }
        }

        $spreadsheet->setActiveSheetIndex(0);
    }

    private function groupSiswaByJenjangAndClass($siswas)
    {
        $jenjangOrder = ['MA' => 1, 'MTs' => 2];

        return $siswas
            ->groupBy(fn ($u) => $u->jenjang ?: 'Belum Ditentukan')
            ->sortKeysUsing(function ($a, $b) use ($jenjangOrder) {
                $ra = $jenjangOrder[$a] ?? 99;
                $rb = $jenjangOrder[$b] ?? 99;
                return $ra !== $rb ? ($ra <=> $rb) : strnatcasecmp((string) $a, (string) $b);
            })
            ->map(function ($items) {
                return $this->sortGroupedByStandardClass(
                    $items->groupBy(fn ($u) => $u->kelas ?: 'Belum Ditentukan')
                        ->map(fn ($group) => $this->sortStudentsByClassAndName($group))
                );
            });
    }

    private function applyExcelHeaderBlock($sheet, string $lastCol, string $title): void
    {
        $sheet->mergeCells("A1:{$lastCol}1");
        $sheet->setCellValue('A1', $title);
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('174D3A');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A2:{$lastCol}2");
        $sheet->setCellValue('A2', 'MICXAM MIC Examination System');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('27352F');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells("A3:{$lastCol}3");
        $sheet->setCellValue('A3', 'Dicetak: ' . now()->translatedFormat('d F Y H:i'));
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setRGB('27352F');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    private function excelStyles(): array
    {
        return [
            'header' => [
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174D3A']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE8DF']]],
            ],
            'section' => [
                'font'    => ['bold' => true, 'color' => ['rgb' => '27352F'], 'size' => 10],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCE8DF']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C6A45B']]],
            ],
            'sub_banner' => [
                'font'    => ['bold' => true, 'color' => ['rgb' => '27352F'], 'size' => 10],
                'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F7F5ED']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE8DF']]],
            ],
            'data' => [
                'font'      => ['color' => ['rgb' => '27352F'], 'size' => 10],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'DCE8DF']]],
            ],
            'summary' => [
                'font'      => ['bold' => true, 'color' => ['rgb' => '27352F']],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCE8DF']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'C6A45B']]],
            ],
        ];
    }

    private function populateGuruExcelSheet($sheet, $gurus): void
    {
        $this->applyExcelHeaderBlock($sheet, 'G', 'REKAPITULASI AKUN GURU');
        $styles = $this->excelStyles();

        $headers = [
            'A' => 'No',
            'B' => 'Nama Lengkap',
            'C' => 'NIP',
            'D' => 'Kelas Ajar',
            'E' => 'Role',
            'F' => 'Password',
            'G' => 'Email',
        ];
        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '5', $title);
        }
        $sheet->getStyle('A5:G5')->applyFromArray($styles['header']);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $row = 6;
        $no = 1;
        foreach ($gurus as $guru) {
            $taught = is_array($guru->taught_classes) && count($guru->taught_classes) > 0
                ? implode(', ', Exam::normalizeClassList($guru->taught_classes))
                : '-';

            $sheet->setCellValue("A{$row}", $no++);
            $sheet->setCellValue("B{$row}", $guru->name);
            $sheet->setCellValueExplicit("C{$row}", (string) ($guru->nip ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("D{$row}", $taught);
            $sheet->setCellValue("E{$row}", 'guru');
            $sheet->setCellValueExplicit("F{$row}", (string) ($guru->plain_password ?? '-'), DataType::TYPE_STRING);
            $sheet->setCellValue("G{$row}", $guru->email);

            $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($styles['data']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle("F{$row}")->getFont()->setBold(true)->getColor()->setRGB('174D3A');
            $row++;
        }

        $sheet->mergeCells("A{$row}:E{$row}");
        $sheet->setCellValue("A{$row}", 'Total Akun Guru');
        $sheet->mergeCells("F{$row}:G{$row}");
        $sheet->setCellValue("F{$row}", $gurus->count() . ' Akun Guru');
        $sheet->getStyle("A{$row}:G{$row}")->applyFromArray($styles['summary']);
        $sheet->getStyle("F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function populateSiswaExcelSheet($sheet, $siswaByJenjang, ?string $scopeLabel = null): void
    {
        $title = $scopeLabel
            ? 'REKAPITULASI AKUN SISWA (' . strtoupper($scopeLabel) . ')'
            : 'REKAPITULASI AKUN SISWA';
        $this->applyExcelHeaderBlock($sheet, 'H', $title);
        $styles = $this->excelStyles();

        $headers = [
            'A' => 'No',
            'B' => 'Nama Lengkap',
            'C' => 'NIS',
            'D' => 'Jenjang',
            'E' => 'Kelas',
            'F' => 'Role',
            'G' => 'Password',
            'H' => 'Email',
        ];
        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '5', $title);
        }
        $sheet->getStyle('A5:H5')->applyFromArray($styles['header']);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $row = 6;
        $no = 1;
        $totalSiswa = 0;

        foreach ($siswaByJenjang as $jenjangName => $kelasGroups) {
            $jenjangCount = $kelasGroups->sum(fn ($list) => $list->count());
            $totalSiswa += $jenjangCount;

            $sheet->mergeCells("A{$row}:H{$row}");
            $sheet->setCellValue("A{$row}", "JENJANG {$jenjangName} ({$jenjangCount} SISWA)");
            $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['section']);
            $row++;

            foreach ($kelasGroups as $kelasName => $siswaList) {
                $sheet->mergeCells("A{$row}:H{$row}");
                $sheet->setCellValue("A{$row}", "{$jenjangName} - {$kelasName} ({$siswaList->count()} Siswa)");
                $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['sub_banner']);
                $row++;

                foreach ($siswaList as $siswa) {
                    $sheet->setCellValue("A{$row}", $no++);
                    $sheet->setCellValue("B{$row}", $siswa->name);
                    $sheet->setCellValueExplicit("C{$row}", (string) ($siswa->nis ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("D{$row}", $siswa->jenjang ?? '-');
                    $sheet->setCellValue("E{$row}", $siswa->kelas ?? '-');
                    $sheet->setCellValue("F{$row}", 'siswa');
                    $sheet->setCellValueExplicit("G{$row}", (string) ($siswa->plain_password ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("H{$row}", $siswa->email);

                    $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['data']);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("D{$row}:F{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("G{$row}")->getFont()->setBold(true)->getColor()->setRGB('174D3A');
                    $row++;
                }
            }
        }

        if ($totalSiswa === 0) {
            $sheet->mergeCells("A{$row}:H{$row}");
            $sheet->setCellValue("A{$row}", 'Belum ada akun siswa pada kategori ini.');
            $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['data']);
            $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $row++;
        }

        $sheet->mergeCells("A{$row}:F{$row}");
        $sheet->setCellValue("A{$row}", 'Total Akun Siswa');
        $sheet->mergeCells("G{$row}:H{$row}");
        $sheet->setCellValue("G{$row}", $totalSiswa . ' Akun Siswa');
        $sheet->getStyle("A{$row}:H{$row}")->applyFromArray($styles['summary']);
        $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function populateCombinedExcelSheet($sheet, $gurus, $siswaGrouped): void
    {
        $this->applyExcelHeaderBlock($sheet, 'I', 'REKAPITULASI AKUN PENGGUNA (GURU & SISWA)');
        $styles = $this->excelStyles();

        $headers = [
            'A' => 'No',
            'B' => 'Nama Lengkap',
            'C' => 'NIP',
            'D' => 'NIS',
            'E' => 'Jenjang',
            'F' => 'Kelas / Kelas Ajar',
            'G' => 'Role',
            'H' => 'Password',
            'I' => 'Email',
        ];
        foreach ($headers as $col => $title) {
            $sheet->setCellValue($col . '5', $title);
        }
        $sheet->getStyle('A5:I5')->applyFromArray($styles['header']);
        $sheet->getRowDimension(5)->setRowHeight(24);

        $row = 6;
        $no = 1;

        if ($gurus->isNotEmpty()) {
            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", "DAFTAR AKUN GURU ({$gurus->count()} AKUN)");
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($styles['section']);
            $row++;

            foreach ($gurus as $guru) {
                $taught = is_array($guru->taught_classes) && count($guru->taught_classes) > 0
                    ? implode(', ', Exam::normalizeClassList($guru->taught_classes))
                    : '-';

                $sheet->setCellValue("A{$row}", $no++);
                $sheet->setCellValue("B{$row}", $guru->name);
                $sheet->setCellValueExplicit("C{$row}", (string) ($guru->nip ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("D{$row}", '-');
                $sheet->setCellValue("E{$row}", '-');
                $sheet->setCellValue("F{$row}", $taught);
                $sheet->setCellValue("G{$row}", 'guru');
                $sheet->setCellValueExplicit("H{$row}", (string) ($guru->plain_password ?? '-'), DataType::TYPE_STRING);
                $sheet->setCellValue("I{$row}", $guru->email);

                $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($styles['data']);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB('174D3A');
                $row++;
            }
        }

        $totalSiswa = $siswaGrouped->sum(fn ($list) => $list->count());
        if ($siswaGrouped->isNotEmpty()) {
            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", "DAFTAR AKUN SISWA PER KELAS ({$totalSiswa} AKUN)");
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($styles['section']);
            $row++;

            foreach ($siswaGrouped as $kelasName => $siswaList) {
                $sheet->mergeCells("A{$row}:I{$row}");
                $sheet->setCellValue("A{$row}", "{$kelasName} ({$siswaList->count()} Siswa)");
                $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($styles['sub_banner']);
                $row++;

                foreach ($siswaList as $siswa) {
                    $sheet->setCellValue("A{$row}", $no++);
                    $sheet->setCellValue("B{$row}", $siswa->name);
                    $sheet->setCellValue("C{$row}", '-');
                    $sheet->setCellValueExplicit("D{$row}", (string) ($siswa->nis ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("E{$row}", $siswa->jenjang ?? '-');
                    $sheet->setCellValue("F{$row}", $siswa->kelas ?? '-');
                    $sheet->setCellValue("G{$row}", 'siswa');
                    $sheet->setCellValueExplicit("H{$row}", (string) ($siswa->plain_password ?? '-'), DataType::TYPE_STRING);
                    $sheet->setCellValue("I{$row}", $siswa->email);

                    $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($styles['data']);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H{$row}")->getFont()->setBold(true)->getColor()->setRGB('174D3A');
                    $row++;
                }
            }
        }

        $totalExported = $gurus->count() + $totalSiswa;
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", 'Total Akun Guru & Siswa');
        $sheet->mergeCells("H{$row}:I{$row}");
        $sheet->setCellValue("H{$row}", "{$totalExported} Akun ({$gurus->count()} Guru, {$totalSiswa} Siswa)");
        $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($styles['summary']);
        $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
    }

    private function routeNameForRole(?string $role): string
    {
        return match ($role) {
            'guru' => 'admin.users.gurus',
            'siswa' => 'admin.users.siswas',
            default => 'admin.users.index',
        };
    }

    private function applySearchFilter($query)
    {
        return $query->when(request()->filled('search'), function ($q) {
            $search = trim((string) request('search'));
            $q->where(function ($sub) use ($search) {
                $sub->where('name', 'like', "%{$search}%")
                    ->orWhere('nip', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        });
    }

    private function sortGroupedByStandardClass($grouped)
    {
        return $grouped->sortKeysUsing(function ($a, $b) {
            $rankA = $this->classRank((string) $a);
            $rankB = $this->classRank((string) $b);
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            return strnatcasecmp((string) $a, (string) $b);
        });
    }

    private function classRank(?string $kelas): int
    {
        $normalized = Exam::normalizeClassName($kelas);
        $order = array_flip(array_reverse(Exam::getAllClasses()));

        if ($normalized !== null && isset($order[$normalized])) {
            return $order[$normalized] + 1;
        }

        if (strcasecmp(trim((string) $kelas), 'Lulus') === 0) {
            return count(Exam::getAllClasses()) + 1;
        }

        return count(Exam::getAllClasses()) + 2;
    }

    private function sortStudentsByClassAndName($students)
    {
        return $students->sort(function (User $a, User $b): int {
            $rankComparison = $this->classRank($a->kelas) <=> $this->classRank($b->kelas);
            if ($rankComparison !== 0) {
                return $rankComparison;
            }

            $nameComparison = strcmp(
                mb_strtolower(trim((string) $a->name), 'UTF-8'),
                mb_strtolower(trim((string) $b->name), 'UTF-8')
            );
            if ($nameComparison !== 0) {
                return $nameComparison;
            }

            return ((int) $a->id) <=> ((int) $b->id);
        })->values();
    }

    private function generateUniqueUsername(string $baseSource, ?int $ignoreUserId = null): string
    {
        $clean = trim($baseSource);
        $base = $clean !== '' ? Str::limit(preg_replace('/\s+/', '-', $clean), 45, '') : 'user';
        if (strlen($base) < 3) {
            $base = 'user-' . Str::slug($clean ?: Str::random(4));
        }

        $candidate = $base;
        $counter = 1;
        while (
            User::where('username', $candidate)
                ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->exists()
        ) {
            $candidate = $base . '-' . $counter;
            $counter++;
        }

        return $candidate;
    }

    private function generateUniqueEmail(string $username, ?int $ignoreUserId = null): string
    {
        $slug = Str::slug($username) ?: 'user';
        $candidate = "{$slug}@mic-samarinda.test";
        $counter = 1;
        while (
            User::where('email', $candidate)
                ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->exists()
        ) {
            $candidate = "{$slug}-{$counter}@mic-samarinda.test";
            $counter++;
        }

        return $candidate;
    }

    public function cardsPreview()
    {
        $users = $this->sortStudentsByClassAndName(
            User::where('role', 'siswa')->get()
        );

        $pimpinan = \App\Models\InstitutionSetting::getPimpinan();

        return view('admin.users.cards-preview', compact('users', 'pimpinan'));
    }

    public function cardsPdf(Request $request)
    {
        $users = $this->sortStudentsByClassAndName(
            User::where('role', 'siswa')->get()
        );

        $html = view('admin.users.cards', compact('users'))->render();
        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $disposition = $request->boolean('download') ? 'attachment' : 'inline';

        return response($dompdf->output(), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => "{$disposition}; filename=\"kartu-peserta-ujian-micxam.pdf\"",
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function promoteForm(Request $request)
    {
        $jenjangClasses = [
            'MTs' => Exam::CLASSES_MTS,
            'MA'  => Exam::CLASSES_MA,
        ];

        $fromJenjang = $request->query('from_jenjang');
        $fromKelas = $request->query('from_kelas');
        $toKelas = $request->query('to_kelas');

        $students = null;
        $selectionError = null;

        if ($request->filled('from_jenjang') || $request->filled('from_kelas') || $request->filled('to_kelas')) {
            if (!in_array($fromJenjang, ['MTs', 'MA'], true)) {
                $selectionError = 'Jenjang asal harus MTs atau MA.';
            } elseif (!in_array($fromKelas, $jenjangClasses[$fromJenjang], true)) {
                $selectionError = "Kelas asal tidak sesuai dengan jenjang {$fromJenjang}.";
            } elseif (!in_array($toKelas, array_merge($jenjangClasses[$fromJenjang], ['Lulus']), true)) {
                $selectionError = "Kelas tujuan harus berada dalam jenjang {$fromJenjang} atau Lulus (tidak boleh mencampur MTs dan MA).";
            } elseif ($fromKelas === $toKelas) {
                $selectionError = 'Kelas tujuan tidak boleh sama dengan kelas asal.';
            } else {
                $students = User::where('role', 'siswa')
                    ->where('jenjang', $fromJenjang)
                    ->where('kelas', $fromKelas)
                    ->orderBy('name', 'asc')
                    ->get();
            }
        }

        return view('admin.users.promote', compact(
            'jenjangClasses',
            'fromJenjang',
            'fromKelas',
            'toKelas',
            'students',
            'selectionError'
        ));
    }

    public function doPromote(Request $request)
    {
        $fromJenjang = $request->input('from_jenjang');
        $allowedFrom = Exam::getClassesByJenjang($fromJenjang);
        $allowedTo = array_merge($allowedFrom, ['Lulus']);

        $validated = $request->validate([
            'from_jenjang' => ['required', Rule::in(['MTs', 'MA'])],
            'from_kelas'   => ['required', 'string', Rule::in($allowedFrom)],
            'to_kelas'     => ['required', 'string', Rule::in($allowedTo), 'different:from_kelas'],
            'decisions'    => ['required', 'array'],
            'decisions.*'  => ['required', Rule::in(['promote', 'retain'])],
        ], [
            'from_jenjang.in'    => 'Jenjang asal harus MTs atau MA.',
            'from_kelas.in'      => 'Kelas asal tidak sesuai dengan jenjang yang dipilih.',
            'to_kelas.in'        => 'Kelas tujuan tidak boleh mencampur jenjang MTs dan MA.',
            'to_kelas.different' => 'Kelas tujuan harus berbeda dengan kelas asal.',
            'decisions.required' => 'Daftar keputusan siswa wajib diisi.',
        ]);

        $eligibleIds = User::where('role', 'siswa')
            ->where('jenjang', $validated['from_jenjang'])
            ->where('kelas', $validated['from_kelas'])
            ->pluck('id')
            ->all();

        $promoteIds = [];
        $retainIds = [];
        foreach ($eligibleIds as $studentId) {
            $decision = $validated['decisions'][(string) $studentId] ?? $validated['decisions'][$studentId] ?? 'retain';
            if ($decision === 'promote') {
                $promoteIds[] = $studentId;
            } else {
                $retainIds[] = $studentId;
            }
        }

        DB::transaction(function () use ($promoteIds, $validated) {
            if (!empty($promoteIds)) {
                $updatePayload = ['kelas' => $validated['to_kelas']];
                if ($validated['to_kelas'] === 'Lulus') {
                    $updatePayload['graduation_year'] = (int) now()->format('Y');
                }

                User::where('role', 'siswa')
                    ->where('jenjang', $validated['from_jenjang'])
                    ->where('kelas', $validated['from_kelas'])
                    ->whereIn('id', $promoteIds)
                    ->update($updatePayload);
            }
        });

        $promotedCount = count($promoteIds);
        $retainedCount = count($retainIds);

        return redirect()
            ->route('admin.users.promote', [
                'from_jenjang' => $validated['from_jenjang'],
                'from_kelas'   => $validated['from_kelas'],
                'to_kelas'     => $validated['to_kelas'],
            ])
            ->with('success', "Proses selesai: {$promotedCount} siswa naik ke {$validated['to_kelas']}, dan {$retainedCount} siswa tetap berada di {$validated['from_kelas']}.");
    }
}
