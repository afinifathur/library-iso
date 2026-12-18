<?php

namespace App\Http\Controllers;

use App\Models\DocumentVersion;
use App\Models\DocumentVersionTranslation;
use App\Services\DocumentAuthorizationService;
use App\Services\DocumentTranslationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class DocumentVersionTranslationController extends Controller
{
    public function upsert(
        Request $request,
        DocumentVersion $version,
        DocumentTranslationService $translationService,
        DocumentAuthorizationService $authService
    ): RedirectResponse {
        $user = $request->user();
        $document = $version->document;

        if (! $user || (! $authService->canCreateRevision($user, $document) && ! $authService->canEditMetadata($user, $document))) {
            abort(403, 'Anda tidak memiliki hak akses untuk mengelola terjemahan dokumen ini.');
        }

        $validated = $request->validate([
            'source_language' => ['nullable', Rule::in(DocumentVersionTranslation::SOURCE_LANGUAGES)],
            'translated_title' => ['nullable', 'string', 'max:255'],
            'translated_text' => ['nullable', 'string', 'max:800000'],
            'translation_review_mode' => ['nullable', Rule::in(['draft', 'pending_review'])],
        ]);

        if (
            trim((string) ($validated['translated_title'] ?? '')) === ''
            && trim((string) ($validated['translated_text'] ?? '')) === ''
        ) {
            return redirect()
                ->route('documents.show', ['document' => $document->id, 'version_id' => $version->id])
                ->with('error', 'Judul atau isi terjemahan Mandarin harus diisi.');
        }

        DB::transaction(function () use ($translationService, $document, $version, $validated) {
            $translationService->upsertManualTranslation($document, $version, [
                'source_language' => $validated['source_language'] ?? 'id',
                'translated_title' => $validated['translated_title'] ?? null,
                'translated_text' => $validated['translated_text'] ?? null,
                'review_status' => $validated['translation_review_mode'] ?? 'pending_review',
            ]);
        });

        return redirect()
            ->route('documents.show', ['document' => $document->id, 'version_id' => $version->id])
            ->with('success', 'Terjemahan Mandarin (zh-TW) disimpan untuk versi ' . $version->version_label . '.');
    }

    public function review(
        Request $request,
        DocumentVersion $version,
        DocumentTranslationService $translationService
    ): RedirectResponse {
        $user = $request->user();
        if (! $translationService->canReview($user)) {
            abort(403, 'Hanya MR atau Director yang berwenang mereview terjemahan.');
        }

        $validated = $request->validate([
            'decision' => ['required', Rule::in(['approved', 'needs_revision'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ]);

        $translation = $version->zhTwTranslation()->first();
        if (! $translation) {
            abort(404, 'Terjemahan Mandarin untuk versi ini tidak ditemukan.');
        }

        if (! $translationService->isHashCurrent($translation, $version->document, $version)) {
            abort(422, 'Terjemahan sudah kedaluwarsa terhadap judul atau teks sumber saat ini dan tidak dapat direview.');
        }

        DB::transaction(function () use ($translationService, $translation, $user, $validated) {
            $translationService->reviewTranslation(
                $translation,
                $user,
                $validated['decision'],
                $validated['note'] ?? null
            );
        });

        $msg = $validated['decision'] === 'approved'
            ? 'Terjemahan Mandarin disetujui.'
            : 'Terjemahan Mandarin ditandai perlu revisi.';

        return redirect()
            ->route('documents.show', ['document' => $version->document_id, 'version_id' => $version->id])
            ->with('success', $msg);
    }
}
