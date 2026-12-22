<?php

namespace App\Models;

use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['nama', 'perwakilan_nama', 'perwakilan_nim', 'token'])]
#[Hidden(['token'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    public static function newToken(): string
    {
        return Str::random(40);
    }

    /** Alamat halaman kelompok. */
    public function link(): string
    {
        return url("/k/{$this->token}");
    }

    protected static function booted(): void
    {
        static::creating(function (Group $group): void {
            $group->token ??= self::newToken();
        });
    }

    /** @return HasOne<Submission, $this> */
    public function submission(): HasOne
    {
        return $this->hasOne(Submission::class);
    }
}
