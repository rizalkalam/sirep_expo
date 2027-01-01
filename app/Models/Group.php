<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Database\Factories\GroupFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

#[Fillable(['mata_kuliah', 'kelas', 'angkatan', 'nama', 'perwakilan_nama', 'perwakilan_nim', 'token'])]
#[Hidden(['token'])]
class Group extends Model
{
    /** @use HasFactory<GroupFactory> */
    use HasFactory;

    protected static function booted(): void
    {
        static::creating(function (Group $group): void {
            $group->token ??= self::newToken();
            $group->semester_id ??= Semester::current()->id;
        });
    }

    public static function newToken(): string
    {
        return Str::random(40);
    }

    /** Mengubah "24" atau "2024" menjadi 2024. Isian lain menghasilkan null. */
    public static function parseAngkatan(?string $value): ?int
    {
        return preg_match('/^(?:20)?(\d{2})$/', trim((string) $value), $match) ? 2000 + (int) $match[1] : null;
    }

    /** Contoh: "Basis Data kelas A". Kosong untuk data lama yang belum diisi. $class adalah terjemahan kata "kelas". */
    public function courseLabel(string $class = 'kelas'): string
    {
        return trim($this->mata_kuliah.(filled($this->kelas) ? " {$class} {$this->kelas}" : ''));
    }

    /** Nama kelompok beserta mata kuliahnya, supaya "Kelompok 1" tidak tertukar. */
    public function fullName(string $class = 'kelas'): string
    {
        return implode(', ', array_filter([$this->nama, $this->courseLabel($class)]));
    }

    /** Alamat halaman kelompok. */
    public function link(): string
    {
        return url("/k/{$this->token}");
    }

    /** Setelah mengajukan, perwakilan hanya bisa diganti selama pengajuan perlu revisi. */
    public function isRepresentativeLocked(): bool
    {
        return $this->submission !== null && $this->submission->status !== SubmissionStatus::PerluRevisi;
    }

    /** @return BelongsTo<Semester, $this> */
    public function semester(): BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return HasOne<Submission, $this> */
    public function submission(): HasOne
    {
        return $this->hasOne(Submission::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'angkatan' => 'integer',
        ];
    }
}
