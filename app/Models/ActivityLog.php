<?php

namespace App\Models;

use App\Enums\SubmissionStatus;
use Database\Factories\ActivityLogFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/** Riwayat hanya bisa ditambah, tidak bisa diubah atau dihapus. */
#[Fillable(['submission_id', 'user_id', 'aksi', 'status_lama', 'status_baru', 'alasan', 'data'])]
class ActivityLog extends Model
{
    /** @use HasFactory<ActivityLogFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Riwayat tidak boleh diubah.'));
        static::deleting(fn () => throw new LogicException('Riwayat tidak boleh dihapus.'));
    }

    /** @return BelongsTo<Submission, $this> */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(Submission::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status_lama' => SubmissionStatus::class,
            'status_baru' => SubmissionStatus::class,
            'data' => 'array',
        ];
    }
}
