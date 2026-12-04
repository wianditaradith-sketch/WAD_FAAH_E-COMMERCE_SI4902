<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pelanggan extends Model
{
    protected $table = 'daftar_pelanggan';

    public $timestamps = false;

    protected $fillable = [
        'user_id',
        'nama',
        'email',
        'no_hp',
        'member',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function alamatPengiriman(): HasMany
    {
        return $this->hasMany(AlamatPengiriman::class, 'pelanggan_id');
    }

    /**
     * Memastikan akun user memiliki profil di daftar_pelanggan agar halaman Profil & Alamat siap pakai.
     */
    public static function ensureForUser(User $user): self
    {
        $pelanggan = static::where('user_id', $user->id)->first();

        if ($pelanggan) {
            return $pelanggan;
        }

        $byEmail = static::where('email', $user->email)->first();

        if ($byEmail) {
            if (! $byEmail->user_id) {
                $byEmail->update(['user_id' => $user->id]);
            }

            return $byEmail;
        }

        return static::create([
            'user_id' => $user->id,
            'nama' => $user->name,
            'email' => $user->email,
            'no_hp' => '-',
            'member' => 'Silver',
        ]);
    }
}
