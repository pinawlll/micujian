<?php

namespace App\Imports;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;

class UsersImport implements ToModel, WithHeadingRow
{
    /**
     * Memetakan baris di Excel ke Model User
     */
    public function model(array $row)
    {
        return new User([
            'name'          => $row['nama'],
            'nis'           => $row['nis'],
            'email'         => $row['email'],
            'role'          => $row['role'] ?? 'siswa',
            'tempat_lahir'  => $row['tempat_lahir'] ?? null,
            'tanggal_lahir' => !empty($row['tanggal_lahir']) ? $row['tanggal_lahir'] : null,
            'jenis_kelamin' => $row['jenis_kelamin'] ?? null,
            'password'      => Hash::make($row['password'] ?? 'password123'),
            'plain_password' => $row['password'] ?? 'password123',
        ]);
    }
}