<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class DocumentVersion extends Model
{
    protected $fillable = [
    'document_id','version_label','status','approval_stage','created_by',
    'file_path','pdf_path','master_path','file_mime','checksum',
    'change_note','signed_by','signed_at',
    'plain_text','pasted_text','diff_summary','summary_changed','prev_version_id',
    'approval_note','approval_notes','approved_by','approved_at',
    'rejected_by','rejected_at','reject_reason','rejected_reason',
    'submitted_by','submitted_at'
];

    protected $casts = [
        'signed_at'     => 'datetime',
        'approved_at'   => 'datetime',
        'rejected_at'   => 'datetime',
        'submitted_at'  => 'datetime',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
        'diff_summary'  => 'array',
    ];

    protected static function booted(): void
    {
        static::creating(function (DocumentVersion $version) {
            $latest = self::where('document_id', $version->document_id)
                ->orderByDesc('id')
                ->first();

            if ($latest) {
                $version->prev_version_id = $latest->id;
            }
        });
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function prevVersion(): BelongsTo
    {
        return $this->belongsTo(self::class, 'prev_version_id');
    }

    public function nextVersion(): HasOne
    {
        return $this->hasOne(self::class, 'prev_version_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function translations(): HasMany
    {
        return $this->hasMany(DocumentVersionTranslation::class, 'document_version_id');
    }

    public function zhTwTranslation(): HasOne
    {
        return $this->hasOne(DocumentVersionTranslation::class, 'document_version_id')
            ->where('target_language', DocumentVersionTranslation::TARGET_ZH_TW);
    }

    /* ---------------------------
       Scopes
       --------------------------- */

    public function scopeDrafts($q)
    {
        return $q->whereIn('status', ['draft','rejected']);
    }

    public function scopePendingMR($q)
    {
        return $q->where('status','submitted')->where('approval_stage','MR');
    }

    public function scopePendingDirector($q)
    {
        return $q->where('status','submitted')->where('approval_stage','DIRECTOR');
    }

    /* ---------------------------
       Approval helpers
       --------------------------- */

    public function markSubmitted($userId = null, $nextStage = 'MR')
    {
        $this->status = 'submitted';
        $this->approval_stage = $nextStage;
        $this->submitted_by = $userId;
        $this->submitted_at = Carbon::now();
        $this->save();
    }

    public function approveByMR($userId = null)
    {
        // move to director
        $this->status = 'submitted';
        $this->approval_stage = 'DIRECTOR';
        $this->rejected_reason = null;
        $this->rejected_by = null;
        $this->rejected_at = null;
        $this->save();
    }

    public function approveByDirector($userId = null)
    {
        DB::transaction(function () use ($userId) {
            $this->status = 'approved';
            $this->approval_stage = 'DONE';
            $this->approved_by = $userId;
            $this->approved_at = Carbon::now();
            $this->rejected_reason = null;
            $this->rejected_by = null;
            $this->rejected_at = null;
            $this->save();

            // Ensure no other version has status 'approved' (FIX-7)
            self::where('document_id', $this->document_id)
                ->where('id', '<>', $this->id)
                ->where('status', 'approved')
                ->update(['status' => 'superseded']);

            // promote to document current version
            $doc = $this->document()->lockForUpdate()->first();
            if ($doc) {
                if ($doc->current_version_id && $doc->current_version_id != $this->id) {
                    $old = self::find($doc->current_version_id);
                    if ($old) {
                        $old->status = 'superseded';
                        $old->save();
                    }
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($doc->getTable(), 'current_version_id')) {
                    $doc->current_version_id = $this->id;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($doc->getTable(), 'revision_date')) {
                    $doc->revision_date = $this->approved_at;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($doc->getTable(), 'revision_number')) {
                    $doc->revision_number = max(1, (int)($doc->revision_number ?? 0) + 1);
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($doc->getTable(), 'last_review_date')) {
                    $doc->last_review_date = $this->approved_at;
                }
                if (\Illuminate\Support\Facades\Schema::hasColumn($doc->getTable(), 'next_review_date')) {
                    $frequency = $doc->review_frequency ?? 12;
                    $doc->next_review_date = $this->approved_at->copy()->addMonths($frequency);
                }
                $doc->approved_by = $userId;
                $doc->approved_at = $this->approved_at;
                $doc->save();
            }

            // Write to approval_logs
            if (\Illuminate\Support\Facades\Schema::hasTable('approval_logs')) {
                $role = 'director';
                if ($userId) {
                    $user = \App\Models\User::find($userId);
                    if ($user) {
                        if (method_exists($user, 'getRoleNames')) {
                            try { $names = $user->getRoleNames()->toArray(); $role = $names[0] ?? 'director'; } catch (\Throwable $_) {}
                        } elseif (method_exists($user, 'roles')) {
                            try { $role = $user->roles()->pluck('name')->first() ?? 'director'; } catch (\Throwable $_) {}
                        } elseif (isset($user->roles) && is_iterable($user->roles)) {
                            $role = collect($user->roles)->pluck('name')->first() ?? 'director';
                        }
                    }
                }
                DB::table('approval_logs')->insert([
                    'document_version_id' => $this->id,
                    'user_id'             => $userId,
                    'role'                => $role,
                    'action'              => 'approve',
                    'note'                => 'Approved and promoted',
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }
        });
    }

    public function rejectByRole(string $reason = null, $userId = null)
    {
        DB::transaction(function () use ($reason, $userId) {
            $this->status = 'rejected';
            $this->approval_stage = 'KABAG';
            $this->rejected_reason = $reason;
            $this->rejected_by = $userId;
            $this->rejected_at = Carbon::now();
            $this->save();

            // Write to approval_logs
            if (\Illuminate\Support\Facades\Schema::hasTable('approval_logs')) {
                $role = 'director';
                if ($userId) {
                    $user = \App\Models\User::find($userId);
                    if ($user) {
                        if (method_exists($user, 'getRoleNames')) {
                            try { $names = $user->getRoleNames()->toArray(); $role = $names[0] ?? 'director'; } catch (\Throwable $_) {}
                        } elseif (method_exists($user, 'roles')) {
                            try { $role = $user->roles()->pluck('name')->first() ?? 'director'; } catch (\Throwable $_) {}
                        } elseif (isset($user->roles) && is_iterable($user->roles)) {
                            $role = collect($user->roles)->pluck('name')->first() ?? 'director';
                        }
                    }
                }
                DB::table('approval_logs')->insert([
                    'document_version_id' => $this->id,
                    'user_id'             => $userId,
                    'role'                => $role,
                    'action'              => 'reject',
                    'note'                => $reason ?? 'Rejected and returned to draft',
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }
        });
    }
}
