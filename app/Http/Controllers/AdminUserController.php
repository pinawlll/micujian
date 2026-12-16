<?php

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\User;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        $users = $this->applySearchFilter(User::query())
            ->orderBy('name', 'asc')
            ->get();

        $gurus = $users->where('role', 'guru')->values();
        $siswaGrouped = $this->sortGroupedByStandardClass(
            $users->where('role', 'siswa')->groupBy(fn ($u) => $u->kelas ?: 'Belum Ditentukan')
        );

        $totalUsers = $users->count();
        $totalAdmins = $users->where('role', 'admin')->count();
        $totalGurus = $gurus->count();
        $totalSiswa = $users->where('role', 'siswa')->count();

        return view('admin.users.index', compact(
            'users',
            'gurus',
            'siswaGrouped',
            'totalUsers',
            'totalAdmins',
            'totalGurus',
            'totalSiswa'
        ));
    }

    public function create()
    {
        return view('admin.users.create');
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

        return redirect()->route('admin.users.index')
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

        return redirect()->route('admin.users.index')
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

        return redirect()->route('admin.users.index')
            ->with('success', "Password akun {$user->name} berhasil direset.");
    }

    public function destroy(User $user)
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
        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', "Akun {$deletedName} berhasil dihapus.");
    }

    public function exportExcel()
    {
        $users = $this->applySearchFilter(User::whereIn('role', ['guru', 'siswa']))
            ->orderBy('name', 'asc')
            ->get();

        $gurus = $users->where('role', 'guru')->values();
        $siswaGrouped = $this->sortGroupedByStandardClass(
            $users->where('role', 'siswa')->groupBy(fn ($u) => $u->kelas ?: 'Belum Ditentukan')
        );

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Daftar Akun MIC');

        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
        $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);

        // Judul Dokumen
        $sheet->mergeCells('A1:I1');
        $sheet->setCellValue('A1', 'REKAPITULASI AKUN PENGGUNA (GURU & SISWA)');
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(14)->getColor()->setRGB('174D3A');
        $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A2:I2');
        $sheet->setCellValue('A2', 'Pondok Pesantren MIC Samarinda');
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(11)->getColor()->setRGB('475569');
        $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->mergeCells('A3:I3');
        $sheet->setCellValue('A3', 'Dicetak: ' . now()->translatedFormat('d F Y H:i'));
        $sheet->getStyle('A3')->getFont()->setSize(9)->getColor()->setRGB('64748B');
        $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        // Header Kolom (A sampai I)
        $headerRow = 5;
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
            $sheet->setCellValue($col . $headerRow, $title);
        }

        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '174D3A']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $sheet->getStyle("A{$headerRow}:I{$headerRow}")->applyFromArray($headerStyle);
        $sheet->getRowDimension($headerRow)->setRowHeight(24);

        $sectionStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '174D3A'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DCE8DF']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $classBannerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => '1E3A5F'], 'size' => 10],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2EEF8']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $dataRowStyle = [
            'alignment' => ['vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];

        $row = 6;
        $no = 1;

        // BAGIAN 1: AKUN GURU (NIP)
        if ($gurus->isNotEmpty()) {
            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", "DAFTAR AKUN GURU ({$gurus->count()} AKUN)");
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($sectionStyle);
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

                $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($dataRowStyle);
                $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("E{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet->getStyle("H{$row}")->getFont()->setBold(true);
                $row++;
            }
        }

        // BAGIAN 2: AKUN SISWA DIKELOMPOKKAN PER KELAS (KELAS 7 - KELAS 12)
        if ($siswaGrouped->isNotEmpty()) {
            $totalSiswa = $users->where('role', 'siswa')->count();
            $sheet->mergeCells("A{$row}:I{$row}");
            $sheet->setCellValue("A{$row}", "DAFTAR AKUN SISWA PER KELAS ({$totalSiswa} AKUN)");
            $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($sectionStyle);
            $row++;

            foreach ($siswaGrouped as $kelasName => $siswaList) {
                $sheet->mergeCells("A{$row}:I{$row}");
                $sheet->setCellValue("A{$row}", "{$kelasName} ({$siswaList->count()} Siswa)");
                $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($classBannerStyle);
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

                    $sheet->getStyle("A{$row}:I{$row}")->applyFromArray($dataRowStyle);
                    $sheet->getStyle("A{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("E{$row}:G{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                    $sheet->getStyle("H{$row}")->getFont()->setBold(true);
                    $row++;
                }
            }
        }

        // Baris Ringkasan Total Akun (Guru + Siswa)
        $totalExported = $gurus->count() + $users->where('role', 'siswa')->count();
        $sheet->mergeCells("A{$row}:G{$row}");
        $sheet->setCellValue("A{$row}", "Total Akun Guru & Siswa");
        $sheet->mergeCells("H{$row}:I{$row}");
        $sheet->setCellValue("H{$row}", "{$totalExported} Akun ({$gurus->count()} Guru, {$users->where('role', 'siswa')->count()} Siswa)");
        $sheet->getStyle("A{$row}:I{$row}")->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => '174D3A']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getStyle("H{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        $filename = 'rekap-akun-mic-' . now()->format('Ymd_His') . '.xlsx';

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'  => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
    }

    public function exportPdf()
    {
        $users = $this->applySearchFilter(User::whereIn('role', ['guru', 'siswa']))
            ->orderBy('name', 'asc')
            ->get();

        $gurus = $users->where('role', 'guru')->values();
        $siswaGrouped = $this->sortGroupedByStandardClass(
            $users->where('role', 'siswa')->groupBy(fn ($u) => $u->kelas ?: 'Belum Ditentukan')
        );

        $html = view('admin.users.export-pdf', compact('users', 'gurus', 'siswaGrouped'))->render();

        $options = new Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        $pdf = $dompdf->output();

        return response($pdf, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="rekap-akun-mic-' . now()->format('Ymd_His') . '.pdf"',
            'Cache-Control'       => 'no-store, no-cache, must-revalidate, max-age=0',
        ]);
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
        $order = array_flip(Exam::getAllClasses());

        return $grouped->sortKeysUsing(function ($a, $b) use ($order) {
            $rankA = $order[$a] ?? 999;
            $rankB = $order[$b] ?? 999;
            if ($rankA !== $rankB) {
                return $rankA <=> $rankB;
            }
            return strnatcasecmp((string) $a, (string) $b);
        });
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

    public function cardsPdf()
    {
        $users = User::where('role', 'siswa')->orderBy('kelas')->orderBy('name')->get();
        $html = view('admin.users.cards', compact('users'))->render();
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->stream('kartu-peserta-ujian.pdf', ['Attachment' => false]);
    }

    public function promoteForm()
    {
        return view('admin.users.promote');
    }

    public function doPromote(Request $request)
    {
        $request->validate([
            'from_jenjang' => 'required',
            'from_kelas'   => 'required',
            'to_kelas'     => 'required',
        ]);

        $query = User::where('role', 'siswa')->where('jenjang', $request->from_jenjang)->where('kelas', $request->from_kelas);
        $count = $query->count();

        $query->update(['kelas' => $request->to_kelas]);

        return redirect()->route('admin.users.promote')->with('success', "Berhasil menaikkan {$count} siswa dari kelas {$request->from_kelas} ke {$request->to_kelas}.");
    }
}
