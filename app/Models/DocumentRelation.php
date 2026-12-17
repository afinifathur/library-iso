<?php

namespace App\Models;

use App\Enums\DocumentSemanticRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

class DocumentRelation extends Model
{
    public const RELATION_TYPES = ['references', 'supersedes', 'related'];
    public const ORIGINS = ['ai_suggested', 'legacy_import', 'manual'];

    protected $fillable = [
        'proposal_id',
        'document_id',
        'related_document_id',
        'relation_type',
        'semantic_role',
        'origin',
        'comment',
        'rationale',
        'approved_by',
        'approved_at',
        'archived_at',
    ];

    protected $casts = [
        'semantic_role' => DocumentSemanticRole::class,
        'approved_at'   => 'datetime',
        'archived_at'   => 'datetime',
        'created_at'    => 'datetime',
        'updated_at'    => 'datetime',
    ];

    protected static function booted(): void
    {
        static::saving(function (self $relation) {
            if (empty($relation->document_id) || empty($relation->related_document_id)) {
                throw new InvalidArgumentException('Both document_id and related_document_id are required.');
            }

            if ((int) $relation->document_id === (int) $relation->related_document_id) {
                throw new InvalidArgumentException('Self-reference official document relation is not allowed.');
            }

            $relation->relation_type = $relation->relation_type ?: 'related';
            if (!in_array($relation->relation_type, self::RELATION_TYPES, true)) {
                throw new InvalidArgumentException("Invalid relation_type: {$relation->relation_type}");
            }

            if ($relation->semantic_role !== null) {
                if ($relation->relation_type === 'supersedes'
                    || $relation->semantic_role->compatibleRelationType() !== $relation->relation_type) {
                    throw new InvalidArgumentException(
                        "Semantic role {$relation->semantic_role->value} is not compatible with relation type {$relation->relation_type}."
                    );
                }
            }

            $relation->origin = $relation->origin ?: 'manual';
            if (!in_array($relation->origin, self::ORIGINS, true)) {
                throw new InvalidArgumentException("Invalid origin: {$relation->origin}");
            }

            $existingCount = Document::whereIn('id', [
                (int) $relation->document_id,
                (int) $relation->related_document_id,
            ])->count();

            if ($existingCount < 2) {
                throw new InvalidArgumentException('Source or target document does not exist.');
            }
        });
    }

    public function sourceDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'document_id');
    }

    public function targetDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'related_document_id');
    }

    public function proposal(): BelongsTo
    {
        return $this->belongsTo(DocumentRelationProposal::class, 'proposal_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereNull('archived_at');
    }
}
