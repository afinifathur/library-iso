<?php

namespace App\Models;

use App\Enums\DocumentSemanticRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use InvalidArgumentException;

class DocumentRelationProposal extends Model
{
    public const RELATION_TYPES = ['references', 'supersedes', 'related'];
    public const ORIGINS = ['ai_suggested', 'legacy_import', 'manual'];
    public const STATUSES = ['pending_review', 'clarification_needed', 'approved', 'rejected'];
    public const ACTIVE_STATUSES = ['pending_review', 'clarification_needed'];

    protected $fillable = [
        'source_document_id',
        'target_document_id',
        'proposed_relation_type',
        'semantic_role',
        'origin',
        'status',
        'evidence',
        'rationale',
        'confidence',
        'proposed_by',
        'reviewed_by',
        'reviewed_at',
        'review_note',
    ];

    protected $casts = [
        'semantic_role' => DocumentSemanticRole::class,
        'confidence'    => 'decimal:2',
        'reviewed_at'   => 'datetime',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $proposal) {
            if (empty($proposal->source_document_id) || empty($proposal->target_document_id)) {
                throw new InvalidArgumentException('Source and target documents are required.');
            }

            if ((int) $proposal->source_document_id === (int) $proposal->target_document_id) {
                throw new InvalidArgumentException('Self-reference document relation proposal is not allowed.');
            }

            if (!in_array($proposal->proposed_relation_type, self::RELATION_TYPES, true)) {
                throw new InvalidArgumentException("Invalid proposed_relation_type: {$proposal->proposed_relation_type}");
            }

            if ($proposal->semantic_role !== null) {
                if ($proposal->proposed_relation_type === 'supersedes'
                    || $proposal->semantic_role->compatibleRelationType() !== $proposal->proposed_relation_type) {
                    throw new InvalidArgumentException(
                        "Semantic role {$proposal->semantic_role->value} is not compatible with relation type {$proposal->proposed_relation_type}."
                    );
                }
            }

            $proposal->origin = $proposal->origin ?: 'manual';
            if (!in_array($proposal->origin, self::ORIGINS, true)) {
                throw new InvalidArgumentException("Invalid origin: {$proposal->origin}");
            }

            $proposal->status = $proposal->status ?: 'pending_review';
            if (!in_array($proposal->status, self::STATUSES, true)) {
                throw new InvalidArgumentException("Invalid status: {$proposal->status}");
            }

            $existingCount = Document::whereIn('id', [
                (int) $proposal->source_document_id,
                (int) $proposal->target_document_id,
            ])->count();

            if ($existingCount < 2) {
                throw new InvalidArgumentException('Source or target document does not exist.');
            }

            $proposal->active_dedup_key = in_array($proposal->status, self::ACTIVE_STATUSES, true)
                ? sprintf('%d:%d:%s', (int) $proposal->source_document_id, (int) $proposal->target_document_id, $proposal->proposed_relation_type)
                : null;
        });
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'source_document_id');
    }

    public function targetDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'target_document_id');
    }

    public function proposedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedRelation(): HasOne
    {
        return $this->hasOne(DocumentRelation::class, 'proposal_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', self::ACTIVE_STATUSES);
    }

    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if ($user->hasAnyRole(['mr', 'director', 'admin', 'auditor'])) {
            return $query;
        }

        if ($user->hasRole('kabag')) {
            $deptIds = $user->accessibleDepartmentIds();
            if (empty($deptIds)) {
                return $query->whereRaw('1 = 0');
            }

            return $query->where(function (Builder $q) use ($deptIds) {
                $q->whereHas('sourceDocument', fn (Builder $qs) => $qs->whereIn('department_id', $deptIds))
                  ->orWhereHas('targetDocument', fn (Builder $qt) => $qt->whereIn('department_id', $deptIds));
            });
        }

        return $query->whereRaw('1 = 0');
    }
}
