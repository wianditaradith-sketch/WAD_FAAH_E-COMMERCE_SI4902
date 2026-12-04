<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Voucher extends Model
{
    protected $fillable = [
        'kode',
        'jenis',
        'nilai',
        'syarat',
        'berlaku_mulai',
        'berlaku_sampai',
        'kuota',
        'terpakai',
    ];

    protected $attributes = [
        'terpakai' => 0,
    ];

    protected function casts(): array
    {
        return [
            'nilai' => 'integer',
            'syarat' => 'integer',
            'berlaku_mulai' => 'datetime',
            'berlaku_sampai' => 'datetime',
            'kuota' => 'integer',
            'terpakai' => 'integer',
        ];
    }

    public static function normalizeStartDateTime(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return Carbon::parse($value);
    }

    public static function normalizeEndDateTime(?string $value): ?Carbon
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        $trimmed = trim($value);

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $trimmed) === 1) {
            return Carbon::parse($trimmed)->endOfDay();
        }

        return Carbon::parse($trimmed);
    }

    public function isValidAt(?Carbon $moment = null): bool
    {
        $now = $moment ?? now();

        if ($this->berlaku_mulai && $now->lt($this->berlaku_mulai)) {
            return false;
        }

        if ($this->berlaku_sampai && $now->gt($this->berlaku_sampai)) {
            return false;
        }

        return true;
    }

    public function isValidOnDate(?Carbon $date = null): bool
    {
        return $this->isValidAt($date);
    }

    public function hasRemainingQuota(): bool
    {
        if ($this->kuota === null) {
            return true;
        }

        return (int) $this->terpakai < (int) $this->kuota;
    }

    public function sisaKuota(): ?int
    {
        if ($this->kuota === null) {
            return null;
        }

        return max(0, (int) $this->kuota - (int) $this->terpakai);
    }

    public function isAvailable(?Carbon $moment = null): bool
    {
        return $this->isValidAt($moment) && $this->hasRemainingQuota();
    }

    public function statusLabel(?Carbon $moment = null): string
    {
        $now = $moment ?? now();

        if ($this->berlaku_mulai && $now->lt($this->berlaku_mulai)) {
            return 'Belum Mulai';
        }

        if ($this->berlaku_sampai && $now->gt($this->berlaku_sampai)) {
            return 'Kadaluarsa';
        }

        if (! $this->hasRemainingQuota()) {
            return 'Kuota Habis';
        }

        return 'Aktif';
    }

    public function hitungDiskon(int $subtotal): int
    {
        if ($this->jenis === 'Persen (%)') {
            return min($subtotal, (int) floor($subtotal * ($this->nilai / 100)));
        }

        return min($subtotal, (int) $this->nilai);
    }
}
