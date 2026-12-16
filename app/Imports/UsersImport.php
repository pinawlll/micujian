<?php

namespace App\Imports;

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
            $kelas = $get('kelas');
            $jenjang = $get('jenjang');

            $exists = null;
            if ($nisNip) {
                $exists = User::where('nis', $nisNip)->orWhere('nip', $nisNip)->exists();
            }
            if (!$exists && $email) {
                $exists = User::where('email', $email)->exists();
            }
            if ($exists) {
                $this->errors[] = "Baris {$row}: {$nama} sudah ada (NIS/NIP/Email duplikat), dilewati.";
                continue;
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
                if (empty($jenjang) && $kelas) {
                    $data['jenjang'] = ((int)$kelas <= 9) ? 'MTs' : 'MA';
                }
            }

            $username = $get('username');
            if (!$username && $nisNip) {
                $username = $nisNip;
            }
            $data['username'] = $username ?: \Illuminate\Support\Str::slug($nama) . $row;

            try {
                $user = User::create($data);
                $this->createdUsers[] = $user;
            } catch (\Exception $e) {
                $this->errors[] = "Baris {$row} ({$nama}): " . $e->getMessage();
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