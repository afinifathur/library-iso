<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentVersionTranslation extends Model
{
    public const TARGET_ZH_TW = 'zh-TW';

    public const SOURCE_LANGUAGES = ['id', 'en', 'mixed'];

    public const TRANSLATION_STATUSES = ['draft', 'completed', 'failed'];

    public const REVIEW_STATUSES = ['draft', 'pending_review', 'approved', 'needs_revision'];

    protected $fillable = [
        'document_version_id',
        'source_language',
        'target_language',
        'source_hash',
        'translated_title',
        'translated_text',
        'translation_status',
        'review_status',
        'provider',
        'model',
        'glossary_version',
        'reviewed_by',
        'reviewed_at',
        'translated_at',
        'error_message',
    ];

    protected $casts = [
        'reviewed_at' => 'datetime',
        'translated_at' => 'datetime',
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    public function version(): BelongsTo
    {
        return $this->belongsTo(DocumentVersion::class, 'document_version_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
