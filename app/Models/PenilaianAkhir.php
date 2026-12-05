<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PenilaianAkhir extends Model
{
    protected $table = 'penilaian_akhir';

    protected $fillable = [
        'event_id',
        'anggota_id',
        'nilai_pretest',
        'nilai_posttest',
        'nilai_afektif',
        'nilai_psikomotor',
        'nilai_keaktifan',
        'nilai_kehadiran',
        'nilai_akhir',
        'ranking',
        'status_kelulusan',
        'verification_hash',
        'grade',
    ];

    protected function casts(): array
    {
        return [
            'nilai_pretest' => 'decimal:2',
            'nilai_posttest' => 'decimal:2',
            'nilai_afektif' => 'decimal:2',
            'nilai_psikomotor' => 'decimal:2',
            'nilai_keaktifan' => 'decimal:2',
            'nilai_kehadiran' => 'decimal:2',
            'nilai_akhir' => 'decimal:2',
            'ranking' => 'integer',
        ];
    }

    public function buatHashVerifikasi(): string
    {
        return hash('sha256', $this->event_id.'|'.$this->anggota_id.'|'.config('app.key'));
    }

    public function pastikanHashVerifikasi(): string
    {
        if ($this->verification_hash === null || $this->verification_hash === '') {
            self::whereKey($this->getKey())
                ->where(fn ($query) => $query->whereNull('verification_hash')->orWhere('verification_hash', ''))
                ->update(['verification_hash' => $this->buatHashVerifikasi()]);
            $this->refresh();
        }

        return $this->verification_hash;
    }

    public function event(): BelongsTo
    {
        return $this->belongsTo(Event::class);
    }

    public function anggota(): BelongsTo
    {
        return $this->belongsTo(Anggota::class);
    }
}
