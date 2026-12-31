<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VoterToken extends Model
{
    public const ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // tanpa 0/O/1/I agar tidak tertukar
    public const LENGTH = 8;

    protected $fillable = ['token_hash', 'batch'];

    protected function casts(): array
    {
        return ['used_at' => 'datetime'];
    }

    public static function hash(string $plain): string
    {
        $key = config('app.key');

        return hash_hmac('sha256', strtoupper(trim($plain)), $key);
    }

    public static function generatePlain(): string
    {
        $out = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < self::LENGTH; $i++) {
            $out .= self::ALPHABET[random_int(0, $max)]; // CSPRNG
        }

        return $out;
    }

    public static function normalize(?string $input): string
    {
        return preg_replace('/[^A-Z0-9]/', '', strtoupper((string) $input));
    }
}
