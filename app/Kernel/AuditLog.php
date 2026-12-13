<?php

namespace App\Kernel;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;

/**
 * Jejak audit perusahaan (append-only). Tidak pernah diubah atau dihapus.
 *
 * @property int $id
 * @property int|null $user_id
 * @property string $user_name
 * @property string $event
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string $subject_label
 * @property string $summary
 * @property Carbon|null $created_at
 */
class AuditLog extends Model
{
    use AppendOnly;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    public static function record(
        ?User $user,
        string $event,
        string $subjectLabel,
        string $summary,
        ?string $subjectType = null,
        ?int $subjectId = null,
    ): void {
        if (! Schema::hasTable('audit_logs')) {
            return;
        }

        self::create([
            'user_id' => $user?->id,
            'user_name' => $user->name ?? 'Sistem',
            'event' => $event,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'subject_label' => $subjectLabel,
            'summary' => $summary,
        ]);
    }
}
