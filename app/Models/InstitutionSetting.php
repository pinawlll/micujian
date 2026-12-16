<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class InstitutionSetting extends Model
{
    use HasFactory;

    protected $fillable = ['key', 'value', 'value_json'];

    public $timestamps = false;

    protected $casts = [
        'value_json' => 'array',
    ];

    public static function getValue($key, $default = null)
    {
        $setting = self::where('key', $key)->first();
        if (!$setting) return $default;
        
        return $setting->value;
    }

    public static function getPimpinan()
    {
        return [
            'nama'     => self::getValue('kepala_pimpinan_nama', 'K.H. Ahmad Suhaimi, Lc.'),
            'gelar'    => self::getValue('kepala_pimpinan_gelar', ''),
            'nip_niy'  => self::getValue('kepala_pimpinan_nip_niy', '19820512 200801 1 002'),
            'jabatan'  => self::getValue('jabatan_pimpinan', 'Ketua Pimpinan Pondok Pesantren'),
            'instansi' => self::getValue('nama_instansi', 'Pondok Pesantren MIC Samarinda'),
            'alamat'   => self::getValue('alamat_instansi', 'Jl. Sultan Sulaiman, Sambutan, Samarinda'),
        ];
    }
}
