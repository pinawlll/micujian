<?php

namespace App\Imports;

use App\Models\Exam;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class UsersImport
{
    protected array $createdUsers = [];
    protected array $errors = [];

    public function import($filePath)
    {
        $this->createdUsers = [];
        $this->errors = [];

        $spreadsheet = IOFactory::load($filePath);
        $sheet = $spreadsheet->getActiveSheet();
        $highestRow = $sheet->getHighestRow();

        $headerRow = 1;
        $headers = [];
        $maxCol = $sheet->getHighestColumn();
        $maxColIndex = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($maxCol);
        
        for ($c = 1; $c <= $maxColIndex; $c++) {
            $colLetter = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($c);
            $val = strtolower(trim((string)$sheet->getCell($colLetter . $headerRow)->getValue()));
            $headers[$colLetter] = $val;
        }

        $fieldMap = [];
        foreach ($headers as $col => $h) {
            if (in_array($h, ['nama', 'name', 'nama_lengkap'])) $fieldMap['nama'] = $col;
            if (in_array($h, ['nis', 'nip', 'id_siswa', 'id_guru', 'nomor_induk'])) $fieldMap['nis_nip'] = $col;
            if (in_array($h, ['email'])) $fieldMap['email'] = $col;
            if (in_array($h, ['role', 'peran'])) $fieldMap['role'] = $col;
            if (in_array($h, ['kelas', 'class'])) $fieldMap['kelas'] = $col;
            if (in_array($h, ['jenjang', 'tingkat'])) $fieldMap['jenjang'] = $col;
            if (in_array($h, ['password', 'kata_sandi'])) $fieldMap['password'] = $col;
            if (in_array($h, ['tempat_lahir'])) $fieldMap['tempat_lahir'] = $col;
            if (in_array($h, ['tanggal_lahir'])) $fieldMap['tanggal_lahir'] = $col;
            if (in_array($h, ['jenis_kelamin', 'jk', 'gender'])) $fieldMap['jenis_kelamin'] = $col;
            if (in_array($h, ['username'])) $fieldMap['username'] = $col;
        }

        $pending = [];
        $seenIdentity = [];
        $seenEmail = [];

        for ($row = $headerRow + 1; $row <= $highestRow; $row++) {
            $get = function ($field) use ($sheet, $fieldMap, $row) {
                if (!isset($fieldMap[$field])) return null;
                $col = $fieldMap[$field];
                $cell = $sheet->getCell($col . $row);
                $val = $cell->getValue();
                if (is_numeric($val) && Date::isDateTime($cell)) {
                    $val = Date::excelToDateTimeObject($val)->format('Y-m-d');
                }
                return $val !== null ? trim((string)$val) : null;
            };

            $nama = $get('nama');
            if (empty($nama)) {
                $this->errors[] = "Baris {$row}: Nama kosong, dilewati.";
                continue;
            }

            $role = strtolower($get('role') ?? 'siswa');
            if (!in_array($role, ['siswa', 'guru'])) $role = 'siswa';

            $nisNip = $get('nis_nip');
            $passwordPlain = $get('password') ?? '123456';
            $email = $get('email') ?: ($nisNip ? "{$nisNip}@mic.local" : "user{$row}@mic.local");
            $kelasRaw = $get('kelas');
            $kelas = ($kelasRaw !== null && $kelasRaw !== '') ? Exam::normalizeClassName($kelasRaw) : null;
            $jenjang = $get('jenjang');
            $jenjang = ($jenjang !== null && $jenjang !== '') ? trim($jenjang) : null;

            if ($role === 'siswa' && empty($jenjang) && $kelas) {
                if (in_array($kelas, Exam::CLASSES_MTS, true)) {
                    $jenjang = 'MTs';
                } elseif (in_array($kelas, Exam::CLASSES_MA, true)) {
                    $jenjang = 'MA';
                }
            }

            $identityKey = $nisNip ? mb_strtolower(trim((string) $nisNip), 'UTF-8') : null;
            $emailKey = $email ? mb_strtolower(trim((string) $email), 'UTF-8') : null;

            $existsInDb = $nisNip
                ? User::where('nis', $nisNip)->orWhere('nip', $nisNip)->exists()
                : false;
            $emailExistsInDb = $email ? User::where('email', $email)->exists() : false;

            if ($existsInDb
                || $emailExistsInDb
                || ($identityKey && isset($seenIdentity[$identityKey]))
                || ($emailKey && isset($seenEmail[$emailKey]))) {
                $this->errors[] = "Baris {$row}: {$nama} sudah ada (NIS/NIP/Email duplikat), dilewati.";
                continue;
            }

            if ($identityKey) {
                $seenIdentity[$identityKey] = true;
            }
            if ($emailKey) {
                $seenEmail[$emailKey] = true;
            }

            $data = [
                'name'           => $nama,
                'role'           => $role,
                'email'          => $email,
                'kelas'          => $kelas,
                'jenjang'        => $jenjang,
                'tempat_lahir'   => $get('tempat_lahir'),
                'tanggal_lahir'  => $get('tanggal_lahir'),
                'jenis_kelamin'  => $get('jenis_kelamin'),
                'password'       => Hash::make($passwordPlain),
                'plain_password' => $passwordPlain,
            ];

            if ($role === 'guru') {
                $data['nip'] = $nisNip;
            } else {
                $data['nis'] = $nisNip;
            }

            $username = $get('username');
            if (!$username && $nisNip) {
                $username = $nisNip;
            }
            $data['username'] = $username ?: \Illuminate\Support\Str::slug($nama) . $row;

            $pending[] = [
                'row'   => $row,
                'name'  => $nama,
                'role'  => $role,
                'kelas' => $kelas,
                'data'  => $data,
            ];
        }

        // Proses siswa lebih dulu, lalu urutkan berdasarkan kelas dan nama.
        $classRank = function (?string $kelas): int {
            $normalized = Exam::normalizeClassName($kelas);
            $order = array_flip(array_reverse(Exam::getAllClasses()));

            if ($normalized !== null && isset($order[$normalized])) {
                return $order[$normalized] + 1;
            }

            if (strcasecmp(trim((string) $kelas), 'Lulus') === 0) {
                return count(Exam::getAllClasses()) + 1;
            }

            return count(Exam::getAllClasses()) + 2;
        };

        usort($pending, function (array $a, array $b) use ($classRank): int {
            $roleRankA = $a['role'] === 'siswa' ? 0 : 1;
            $roleRankB = $b['role'] === 'siswa' ? 0 : 1;

            if ($roleRankA !== $roleRankB) {
                return $roleRankA <=> $roleRankB;
            }

            if ($roleRankA === 0) {
                $classComparison = $classRank($a['kelas']) <=> $classRank($b['kelas']);
                if ($classComparison !== 0) {
                    return $classComparison;
                }
            }

            $nameComparison = strcmp(
                mb_strtolower(trim((string) $a['name']), 'UTF-8'),
                mb_strtolower(trim((string) $b['name']), 'UTF-8')
            );
            if ($nameComparison !== 0) {
                return $nameComparison;
            }

            return $a['row'] <=> $b['row'];
        });

        foreach ($pending as $item) {
            try {
                $user = User::create($item['data']);
                $this->createdUsers[] = $user;
            } catch (\Exception $e) {
                $this->errors[] = "Baris {$item['row']} ({$item['name']}): " . $e->getMessage();
            }
        }

        return $this->createdUsers;
    }

    public function getErrors()
    {
        return $this->errors;
    }

    public function getCreated()
    {
        return $this->createdUsers;
    }
}