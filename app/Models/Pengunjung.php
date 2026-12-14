<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pengunjung extends Model
{
    protected $table = 'pengunjung';

    protected $fillable = ['user_id', 'nik', 'no_hp', 'alamat', 'foto_ktp', 'dibuat_oleh'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function pembuat(): BelongsTo
    {
        return $this->belongsTo(User::class, 'dibuat_oleh');
    }

    /** Narapidana yang boleh dikunjungi (pivot: hubungan). */
    public function napidana(): BelongsToMany
    {
        return $this->belongsToMany(Napidana::class, 'pengunjung_napidana', 'pengunjung_id', 'napidana_id')
            ->withPivot('hubungan')
            ->withTimestamps();
    }

    public function kunjungan(): HasMany
    {
        return $this->hasMany(Kunjungan::class, 'pengunjung_id');
    }
}