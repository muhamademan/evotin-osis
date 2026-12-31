<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Candidate extends Model
{
    public const COLORS = ['#7c5cff', '#06b6d4', '#f43f5e', '#f59e0b', '#22c55e', '#ec4899', '#3b82f6', '#14b8a6'];

    protected $fillable = ['number', 'chair_name', 'vice_name', 'classes', 'vision', 'missions', 'color', 'photo_path'];

    protected function casts(): array
    {
        return ['missions' => 'array', 'number' => 'integer'];
    }

    public function votes(): HasMany
    {
        return $this->hasMany(Vote::class);
    }

    public function photoUrl(): ?string
    {
        return $this->photo_path ? Storage::disk('public')->url($this->photo_path) : null;
    }

    public function initials(): string
    {
        return collect(preg_split('/\s+/', trim($this->chair_name)))
            ->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('');
    }

    /** Warna selalu dari whitelist sehingga aman dipakai di atribut style. */
    public function safeColor(): string
    {
        return in_array($this->color, self::COLORS, true) ? $this->color : self::COLORS[0];
    }
}
