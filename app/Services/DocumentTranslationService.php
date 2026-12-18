<?php

namespace App\Services;

use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\DocumentVersionTranslation;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use InvalidArgumentException;

class DocumentTranslationService
{
    /**
     * Canonical source text resolver:
     * - Use pasted_text when non-empty after trimming.
     * - Otherwise fallback to plain_text.
     * - Never concatenate both fields.
     * - Never modify original stored content.
     */
    public function resolveCanonicalSourceText(DocumentVersion $version): string
    {
        $pasted = $version->pasted_text;
        if ($pasted !== null && trim((string) $pasted) !== '') {
            return (string) $pasted;
        }

        return (string) ($version->plain_text ?? '');
    }

    /**
     * Compute SHA-256 source_hash from unmodified canonical title + source text.
     */
    public function computeSourceHash(Document $document, DocumentVersion $version): string
    {
        return hash('sha256', json_encode([
            'title' => (string) $document->title,
            'text' => $this->resolveCanonicalSourceText($version),
        ], JSON_UNESCAPED_UNICODE));
    }

    public function isHashCurrent(
        DocumentVersionTranslation $translation,
        Document $document,
        DocumentVersion $version
    ): bool {
        if (empty($translation->source_hash)) {
            return false;
        }

        return hash_equals((string) $translation->source_hash, $this->computeSourceHash($document, $version));
    }

    /**
     * Only MR and Director may approve or request revision on translations.
     */
    public function canReview(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['mr', 'director']);
    }

    /**
     * Store or update a manual zh-TW translation bound strictly to the given DocumentVersion.
     * Editing content resets review_status (pending_review by default, or draft if explicitly requested)
     * and clears reviewer identity and timestamp.
     */
    public function upsertManualTranslation(
        Document $document,
        DocumentVersion $version,
        array $input
    ): ?DocumentVersionTranslation {
        $rawTitle = $input['translated_title'] ?? null;
        $rawText = $input['translated_text'] ?? null;

        $translatedTitle = is_string($rawTitle) && trim($rawTitle) !== '' ? trim($rawTitle) : null;
        $translatedText = is_string($rawText) && trim($rawText) !== '' ? trim($rawText) : null;

        $existing = DocumentVersionTranslation::where('document_version_id', $version->id)
            ->where('target_language', DocumentVersionTranslation::TARGET_ZH_TW)
            ->first();

        if ($translatedTitle === null && $translatedText === null) {
            return $existing;
        }

        $sourceLanguage = (string) ($input['source_language'] ?? ($existing->source_language ?? 'id'));
        if (! in_array($sourceLanguage, DocumentVersionTranslation::SOURCE_LANGUAGES, true)) {
            $sourceLanguage = 'id';
        }

        $requestedReviewStatus = ($input['review_status'] ?? 'pending_review') === 'draft'
            ? 'draft'
            : 'pending_review';

        $sourceHash = $this->computeSourceHash($document, $version);

        if ($existing) {
            $contentChanged = $existing->translated_title !== $translatedTitle
                || $existing->translated_text !== $translatedText
                || $existing->source_language !== $sourceLanguage
                || ! hash_equals((string) $existing->source_hash, $sourceHash);

            if (! $contentChanged) {
                if ($existing->review_status === 'draft' && $requestedReviewStatus === 'pending_review') {
                    $existing->review_status = 'pending_review';
                    $existing->save();
                }

                return $existing;
            }

            $existing->fill([
                'source_language' => $sourceLanguage,
                'source_hash' => $sourceHash,
                'translated_title' => $translatedTitle,
                'translated_text' => $translatedText,
                'translation_status' => 'completed',
                'review_status' => $requestedReviewStatus,
                'provider' => 'manual',
                'reviewed_by' => null,
                'reviewed_at' => null,
                'translated_at' => now(),
                'error_message' => null,
            ]);
            $existing->save();

            return $existing;
        }

        return DocumentVersionTranslation::create([
            'document_version_id' => $version->id,
            'source_language' => $sourceLanguage,
            'target_language' => DocumentVersionTranslation::TARGET_ZH_TW,
            'source_hash' => $sourceHash,
            'translated_title' => $translatedTitle,
            'translated_text' => $translatedText,
            'translation_status' => 'completed',
            'review_status' => $requestedReviewStatus,
            'provider' => 'manual',
            'reviewed_by' => null,
            'reviewed_at' => null,
            'translated_at' => now(),
        ]);
    }

    /**
     * Independent translation review action (MR / Director only).
     */
    public function reviewTranslation(
        DocumentVersionTranslation $translation,
        User $reviewer,
        string $decision,
        ?string $note = null
    ): DocumentVersionTranslation {
        if (! $this->canReview($reviewer)) {
            throw new AuthorizationException('Hanya MR atau Director yang berwenang mereview terjemahan.');
        }

        if (! in_array($decision, ['approved', 'needs_revision'], true)) {
            throw new InvalidArgumentException('Keputusan review terjemahan tidak valid.');
        }

        $translation->loadMissing('version.document');
        $version = $translation->version;
        $document = $version?->document;

        if (! $version || ! $document || ! $this->isHashCurrent($translation, $document, $version)) {
            abort(422, 'Terjemahan sudah kedaluwarsa terhadap judul atau teks sumber saat ini dan tidak dapat direview.');
        }

        $translation->review_status = $decision;
        $translation->reviewed_by = $reviewer->id;
        $translation->reviewed_at = now();
        $translation->error_message = $decision === 'needs_revision'
            ? (is_string($note) && trim($note) !== '' ? trim($note) : null)
            : null;
        $translation->save();

        return $translation;
    }

    /**
     * Resolve display state for Mandarin Mode on Document Detail.
     */
    public function resolveDisplayState(Document $document, ?DocumentVersion $version): array
    {
        if (! $version) {
            return [
                'translation' => null,
                'state' => 'missing',
                'hash_matches' => false,
                'can_display_mandarin' => false,
                'display_title' => null,
                'display_text' => null,
                'notice' => '此版本尚未提供繁體中文翻譯。',
            ];
        }

        $translation = $version->relationLoaded('zhTwTranslation')
            ? $version->zhTwTranslation
            : $version->zhTwTranslation()->first();

        $hasContent = $translation && (
            (is_string($translation->translated_title) && trim($translation->translated_title) !== '')
            || (is_string($translation->translated_text) && trim($translation->translated_text) !== '')
        );

        if (! $hasContent) {
            return [
                'translation' => $translation,
                'state' => 'missing',
                'hash_matches' => false,
                'can_display_mandarin' => false,
                'display_title' => null,
                'display_text' => null,
                'notice' => '此版本尚未提供繁體中文翻譯。',
            ];
        }

        $hashMatches = $this->isHashCurrent($translation, $document, $version);

        if (! $hashMatches) {
            return [
                'translation' => $translation,
                'state' => 'outdated',
                'hash_matches' => false,
                'can_display_mandarin' => false,
                'display_title' => null,
                'display_text' => null,
                'notice' => '此版本的繁體中文翻譯已過期（原文或標題已更新），請更新翻譯。',
            ];
        }

        $reviewStatus = (string) ($translation->review_status ?? 'pending_review');

        if ($reviewStatus === 'draft') {
            return [
                'translation' => $translation,
                'state' => 'draft',
                'hash_matches' => true,
                'can_display_mandarin' => false,
                'display_title' => null,
                'display_text' => null,
                'notice' => '此版本的繁體中文翻譯尚為草稿，尚未開放顯示。',
            ];
        }

        if ($reviewStatus === 'pending_review') {
            return [
                'translation' => $translation,
                'state' => 'pending_review',
                'hash_matches' => true,
                'can_display_mandarin' => false,
                'display_title' => null,
                'display_text' => null,
                'notice' => '此版本的繁體中文翻譯正等待審核。',
            ];
        }

        if ($reviewStatus === 'needs_revision') {
            return [
                'translation' => $translation,
                'state' => 'needs_revision',
                'hash_matches' => true,
                'can_display_mandarin' => false,
                'display_title' => null,
                'display_text' => null,
                'notice' => '此版本的繁體中文翻譯需要修訂。',
            ];
        }

        if ($reviewStatus === 'approved') {
            $displayTitle = is_string($translation->translated_title) && trim($translation->translated_title) !== ''
                ? $translation->translated_title
                : null;
            $displayText = is_string($translation->translated_text) && trim($translation->translated_text) !== ''
                ? $translation->translated_text
                : null;

            return [
                'translation' => $translation,
                'state' => 'approved',
                'hash_matches' => true,
                'can_display_mandarin' => true,
                'display_title' => $displayTitle,
                'display_text' => $displayText,
                'title_notice' => $displayTitle === null ? '此版本尚未提供繁體中文標題翻譯' : null,
                'text_notice' => $displayText === null ? '此版本尚未提供繁體中文內文翻譯。' : null,
                'notice' => null,
            ];
        }

        return [
            'translation' => $translation,
            'state' => 'pending_review',
            'hash_matches' => true,
            'can_display_mandarin' => false,
            'display_title' => null,
            'display_text' => null,
            'notice' => '此版本的繁體中文翻譯正等待審核。',
        ];
    }
}
