<?php

use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\DocumentVersionTranslation;
use App\Models\User;
use App\Services\DocumentTranslationService;
use App\Support\UiLocale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    Http::preventStrayRequests();

    if (! Schema::hasColumn('documents', 'related_links')) {
        Schema::table('documents', function ($table) {
            $table->text('related_links')->nullable();
        });
    }

    foreach (['admin', 'mr', 'director', 'kabag', 'auditor', 'viewer'] as $role) {
        Role::firstOrCreate(['name' => $role]);
    }
});

function makeTranslationTestUser(string $role, ?Department $dept = null): User
{
    $user = User::factory()->create(['department_id' => $dept?->id]);
    $user->assignRole($role);

    return $user;
}

function makeTranslationTaxonomy(): array
{
    $dept = Department::firstOrCreate(['code' => 'QA'], ['name' => 'Quality Assurance']);
    $cat = Category::firstOrCreate(['code' => 'IK'], ['name' => 'Instruksi Kerja']);

    return [$dept, $cat];
}

test('baseline creation works with original text only and keeps mandarin optional', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);

    $res = $this->actingAs($mr)->post(route('documents.store'), [
        'doc_code' => 'IK.QA.901',
        'title' => 'Prosedur Kalibrasi Timbangan',
        'category_id' => $cat->id,
        'department_id' => $dept->id,
        'pasted_text' => 'Langkah 1: Pastikan timbangan bersih dan datar.',
        'change_note' => 'Baseline v1',
    ]);

    $res->assertRedirect(route('drafts.index'));

    $doc = Document::where('doc_code', 'IK.QA.901')->firstOrFail();
    $ver = $doc->versions()->firstOrFail();

    expect($doc->title)->toBe('Prosedur Kalibrasi Timbangan')
        ->and($ver->pasted_text)->toBe('Langkah 1: Pastikan timbangan bersih dan datar.')
        ->and($ver->plain_text)->toBe('Langkah 1: Pastikan timbangan bersih dan datar.')
        ->and(DocumentVersionTranslation::where('document_version_id', $ver->id)->count())->toBe(0);
});

test('baseline creation stores version-bound zh-TW translation without altering original title or text', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);

    $res = $this->actingAs($mr)->post(route('documents.store'), [
        'doc_code' => 'IK.QA.902',
        'title' => 'Instruksi Kerja Pengujian Bahan',
        'category_id' => $cat->id,
        'department_id' => $dept->id,
        'pasted_text' => 'Isi asli dokumen pengujian bahan baku.',
        'source_language' => 'mixed',
        'translated_title' => '材料測試作業指導書',
        'translated_text' => '原材料測試的繁體中文翻譯內容。',
        'change_note' => 'Baseline v1 dual-language',
    ]);

    $res->assertRedirect(route('drafts.index'));

    $doc = Document::where('doc_code', 'IK.QA.902')->firstOrFail();
    $ver = $doc->versions()->firstOrFail();
    $trans = $ver->zhTwTranslation()->firstOrFail();

    $service = app(DocumentTranslationService::class);

    expect($doc->title)->toBe('Instruksi Kerja Pengujian Bahan')
        ->and($ver->pasted_text)->toBe('Isi asli dokumen pengujian bahan baku.')
        ->and($trans->document_version_id)->toBe($ver->id)
        ->and($trans->target_language)->toBe('zh-TW')
        ->and($trans->source_language)->toBe('mixed')
        ->and($trans->translated_title)->toBe('材料測試作業指導書')
        ->and($trans->translated_text)->toBe('原材料測試的繁體中文翻譯內容。')
        ->and($trans->review_status)->toBe('pending_review')
        ->and($trans->provider)->toBe('manual')
        ->and($trans->source_hash)->toBe($service->computeSourceHash($doc, $ver));
});

test('canonical source resolver prefers trimmed non-empty pasted_text, falls back to plain_text, and never concatenates', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $doc = Document::create([
        'doc_code' => 'IK.QA.903',
        'title' => 'Judul Asli',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $v1 = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'approved',
        'file_path' => 'dummy/v1.pdf',
        'pasted_text' => '  Teks Pasted Asli  ',
        'plain_text' => 'Teks Plain Lama',
    ]);

    $v2 = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v2',
        'status' => 'approved',
        'file_path' => 'dummy/v2.pdf',
        'pasted_text' => "   \n\t  ",
        'plain_text' => 'Fallback Plain Text',
    ]);

    $service = app(DocumentTranslationService::class);

    expect($service->resolveCanonicalSourceText($v1))->toBe('  Teks Pasted Asli  ')
        ->and($service->resolveCanonicalSourceText($v2))->toBe('Fallback Plain Text')
        ->and($v1->fresh()->pasted_text)->toBe('  Teks Pasted Asli  ');
});

test('translation review gate enforces mr/director authority, reset on edit, and mandarin display notices', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $otherDept = Department::firstOrCreate(['code' => 'PRD'], ['name' => 'Production']);
    $mr = makeTranslationTestUser('mr', $dept);
    $director = makeTranslationTestUser('director', $dept);
    $kabag = makeTranslationTestUser('kabag', $dept);
    $otherKabag = makeTranslationTestUser('kabag', $otherDept);
    $viewer = makeTranslationTestUser('viewer', $dept);

    $doc = Document::create([
        'doc_code' => 'IK.QA.904',
        'title' => 'Prosedur Pengendalian Dokumen',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'approved',
        'approval_stage' => 'DONE',
        'file_path' => 'dummy/v1.pdf',
        'pasted_text' => 'Teks resmi Indonesia.',
        'plain_text' => 'Teks resmi Indonesia.',
        'created_by' => $kabag->id,
    ]);
    $doc->current_version_id = $ver->id;
    $doc->save();

    $service = app(DocumentTranslationService::class);

    // 1. Missing translation in Mandarin Mode shows unavailable notice, never Indonesian as Mandarin
    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertOk()
        ->assertSee('此版本尚未提供繁體中文翻譯。')
        ->assertDontSee('Teks resmi Indonesia.');

    // 2. Other-department Kabag cannot upsert translation
    $this->actingAs($otherKabag)
        ->post(route('versions.translation.upsert', $ver), [
            'translated_title' => '非法修改',
            'translated_text' => '非法內容',
        ])
        ->assertStatus(403);

    // 3. Owner Kabag adds draft translation -> draft notice in Mandarin Mode
    $this->actingAs($kabag)
        ->post(route('versions.translation.upsert', $ver), [
            'source_language' => 'id',
            'translated_title' => '文件管制程序',
            'translated_text' => '這是正式的繁體中文翻譯內容。',
            'translation_review_mode' => 'draft',
        ])
        ->assertRedirect();

    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertOk()
        ->assertSee('此版本的繁體中文翻譯尚為草稿，尚未開放顯示。')
        ->assertDontSee('這是正式的繁體中文翻譯內容。');

    // 4. Kabag submits pending_review -> pending notice in Mandarin Mode
    $this->actingAs($kabag)
        ->post(route('versions.translation.upsert', $ver), [
            'source_language' => 'id',
            'translated_title' => '文件管制程序',
            'translated_text' => '這是正式的繁體中文翻譯內容。',
            'translation_review_mode' => 'pending_review',
        ])
        ->assertRedirect();

    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertOk()
        ->assertSee('此版本的繁體中文翻譯正等待審核。')
        ->assertDontSee('這是正式的繁體中文翻譯內容。');

    // 5. Kabag and Viewer cannot review translation (403)
    $this->actingAs($kabag)
        ->post(route('versions.translation.review', $ver), ['decision' => 'approved'])
        ->assertStatus(403);

    $this->actingAs($viewer)
        ->post(route('versions.translation.review', $ver), ['decision' => 'approved'])
        ->assertStatus(403);

    // 6. MR marks needs_revision -> needs_revision notice
    $this->actingAs($mr)
        ->post(route('versions.translation.review', $ver), [
            'decision' => 'needs_revision',
            'note' => 'Istilah teknis kurang tepat',
        ])
        ->assertRedirect();

    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertOk()
        ->assertSee('此版本的繁體中文翻譯需要修訂。')
        ->assertDontSee('這是正式的繁體中文翻譯內容。');

    // 7. Director approves translation -> Mandarin Mode displays translated title & text, Default Mode displays original
    $this->actingAs($director)
        ->post(route('versions.translation.review', $ver), ['decision' => 'approved'])
        ->assertRedirect();

    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertOk()
        ->assertSee('文件管制程序')
        ->assertSee('這是正式的繁體中文翻譯內容。');

    // 8. Editing an approved translation resets review_status to pending_review and clears reviewer metadata
    $this->actingAs($kabag)
        ->post(route('versions.translation.upsert', $ver), [
            'source_language' => 'id',
            'translated_title' => '文件管制程序（修訂）',
            'translated_text' => '更新後的繁體中文翻譯內容。',
        ])
        ->assertRedirect();

    $trans = $ver->zhTwTranslation()->firstOrFail();
    expect($trans->review_status)->toBe('pending_review')
        ->and($trans->reviewed_by)->toBeNull()
        ->and($trans->reviewed_at)->toBeNull();

    // 9. Re-approve then change original document title -> hash mismatch marks translation outdated
    $service->reviewTranslation($trans, $mr, 'approved');
    $doc->title = 'Prosedur Pengendalian Dokumen Revisi Judul';
    $doc->save();

    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertOk()
        ->assertSee('此版本的繁體中文翻譯已過期（原文或標題已更新），請更新翻譯。')
        ->assertDontSee('更新後的繁體中文翻譯內容。');
});

test('v1 and v2 translations stay isolated and historical version retains its translation', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);
    $service = app(DocumentTranslationService::class);

    $doc = Document::create([
        'doc_code' => 'IK.QA.905',
        'title' => 'Instruksi Kerja Isolasi Versi',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $v1 = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'superseded',
        'file_path' => 'dummy/v1.pdf',
        'pasted_text' => 'Isi versi 1.',
        'plain_text' => 'Isi versi 1.',
        'created_by' => $mr->id,
    ]);

    $t1 = $service->upsertManualTranslation($doc, $v1, [
        'translated_title' => '第一版標題',
        'translated_text' => '第一版繁體中文內容。',
    ]);
    $service->reviewTranslation($t1, $mr, 'approved');

    // Create v2 via versions.store with its own translation
    $this->actingAs($mr)->post(route('versions.store'), [
        'document_id' => $doc->id,
        'pasted_text' => 'Isi versi 2 yang baru.',
        'source_language' => 'id',
        'translated_title' => '第二版標題',
        'translated_text' => '第二版繁體中文內容。',
        'change_note' => 'Revisi ke v2',
    ])->assertRedirect();

    $v2 = DocumentVersion::where('document_id', $doc->id)->where('version_label', 'v2')->firstOrFail();
    $t2 = $v2->zhTwTranslation()->firstOrFail();

    expect($t1->fresh()->translated_title)->toBe('第一版標題')
        ->and($t1->fresh()->translated_text)->toBe('第一版繁體中文內容。')
        ->and($t2->translated_title)->toBe('第二版標題')
        ->and($t2->review_status)->toBe('pending_review');

    // Historical v1 retains its approved translation when viewed explicitly
    $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', ['document' => $doc->id, 'version_id' => $v1->id]))
        ->assertOk()
        ->assertSee('第一版標題')
        ->assertSee('第一版繁體中文內容。');
});

test('mandarin translation rendering is XSS-safe and unauthorized draft viewers cannot access translation', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);
    $viewer = makeTranslationTestUser('viewer', $dept);
    $service = app(DocumentTranslationService::class);

    $doc = Document::create([
        'doc_code' => 'IK.QA.906',
        'title' => 'Judul Aman',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $draftVer = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'draft',
        'approval_stage' => 'KABAG',
        'file_path' => 'dummy/v1.pdf',
        'pasted_text' => 'Draft content.',
        'plain_text' => 'Draft content.',
        'created_by' => $mr->id,
    ]);

    $t = $service->upsertManualTranslation($doc, $draftVer, [
        'translated_title' => '<script>alert("xss-title")</script>安全標題',
        'translated_text' => '<script>alert("xss-body")</script>安全內容',
    ]);
    $service->reviewTranslation($t, $mr, 'approved');

    // Viewer cannot view draft version or its translation
    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertStatus(403);

    // Creator (MR) sees escaped output, never raw <script> tags
    $res = $this->actingAs($mr)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $doc))
        ->assertOk();

    $html = $res->getContent();
    expect($html)->not->toContain('<script>alert("xss-title")</script>')
        ->and($html)->not->toContain('<script>alert("xss-body")</script>')
        ->and($html)->toContain('&lt;script&gt;alert(&quot;xss-title&quot;)&lt;/script&gt;');
});

test('baseline creation rolls back database records and cleans up newly uploaded files on failure', function () {
    Storage::fake('documents');
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);

    // Pre-existing file that must NOT be deleted
    Storage::disk('documents')->put('EXISTING/keep.pdf', 'keep');

    DocumentVersion::creating(function () {
        throw new \RuntimeException('Simulated DB failure');
    });

    $pdf = UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf');

    $this->withoutExceptionHandling();
    try {
        $this->actingAs($mr)->post(route('documents.store'), [
            'doc_code' => 'IK.QA.999',
            'title' => 'Dokumen Rollback',
            'category_id' => $cat->id,
            'department_id' => $dept->id,
            'file' => $pdf,
            'pasted_text' => 'Konten rollback.',
            'translated_text' => '回滾測試。',
            'change_note' => 'Rollback test',
        ]);
        $this->fail('Expected RuntimeException was not thrown');
    } catch (\RuntimeException $e) {
        expect($e->getMessage())->toBe('Simulated DB failure');
    } finally {
        DocumentVersion::flushEventListeners();
    }

    expect(Document::where('doc_code', 'IK.QA.999')->exists())->toBeFalse()
        ->and(DocumentVersion::count())->toBe(0)
        ->and(DocumentVersionTranslation::count())->toBe(0)
        ->and(Storage::disk('documents')->exists('EXISTING/keep.pdf'))->toBeTrue()
        ->and(Storage::disk('documents')->allFiles('IK.QA.999'))->toBe([]);
});

test('official QMS document approval does not auto-approve translation review_status', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $director = makeTranslationTestUser('director', $dept);
    $mr = makeTranslationTestUser('mr', $dept);
    $service = app(DocumentTranslationService::class);

    $doc = Document::create([
        'doc_code' => 'IK.QA.907',
        'title' => 'Dokumen Uji Approval Terpisah',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
        'file_path' => 'dummy/v1.pdf',
        'pasted_text' => 'Teks resmi.',
        'plain_text' => 'Teks resmi.',
        'created_by' => $mr->id,
    ]);

    $trans = $service->upsertManualTranslation($doc, $ver, [
        'translated_title' => '獨立審核測試',
        'translated_text' => '等待獨立翻譯審核。',
    ]);

    // Official QMS approval by Director
    $ver->approveByDirector($director->id);

    expect($ver->fresh()->status)->toBe('approved')
        ->and($doc->fresh()->current_version_id)->toBe($ver->id)
        ->and($trans->fresh()->review_status)->toBe('pending_review');
});

test('default mode displays original title and original text even when an approved zh-TW translation exists', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);
    $viewer = makeTranslationTestUser('viewer', $dept);
    $service = app(DocumentTranslationService::class);

    $doc = Document::create([
        'doc_code' => 'IK.QA.908',
        'title' => 'Prosedur Pengendalian Dokumen',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'approved',
        'approval_stage' => 'DONE',
        'file_path' => 'dummy/v1.pdf',
        'pasted_text' => 'Teks resmi Indonesia.',
        'plain_text' => 'Teks resmi Indonesia.',
        'created_by' => $mr->id,
    ]);
    $doc->current_version_id = $ver->id;
    $doc->save();

    $trans = $service->upsertManualTranslation($doc, $ver, [
        'translated_title' => '文件管制程序',
        'translated_text' => '這是正式的繁體中文翻譯內容。',
    ]);
    $service->reviewTranslation($trans, $mr, 'approved');

    $this->actingAs($viewer)
        ->get(route('documents.show', $doc))
        ->assertOk()
        ->assertSee('Prosedur Pengendalian Dokumen')
        ->assertSee('Teks resmi Indonesia.')
        ->assertDontSee('這是正式的繁體中文翻譯內容。');
});

test('direct POST to review outdated translation is rejected with HTTP 422 for both approve and needs_revision without altering DB', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);
    $director = makeTranslationTestUser('director', $dept);
    $service = app(DocumentTranslationService::class);

    $doc = Document::create([
        'doc_code' => 'IK.QA.909',
        'title' => 'Judul Awal',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'approved',
        'approval_stage' => 'DONE',
        'file_path' => 'dummy/v1.pdf',
        'pasted_text' => 'Teks awal.',
        'plain_text' => 'Teks awal.',
        'created_by' => $mr->id,
    ]);

    $trans = $service->upsertManualTranslation($doc, $ver, [
        'translated_title' => '初始標題',
        'translated_text' => '初始內文。',
    ]);

    // Mutate source title so translation hash becomes outdated
    $doc->title = 'Judul Berubah';
    $doc->save();

    $this->actingAs($mr)
        ->post(route('versions.translation.review', $ver), ['decision' => 'approved'])
        ->assertStatus(422);

    $this->actingAs($director)
        ->post(route('versions.translation.review', $ver), [
            'decision' => 'needs_revision',
            'note' => 'Catatan tidak boleh tersimpan',
        ])
        ->assertStatus(422);

    $fresh = $trans->fresh();
    expect($fresh->review_status)->toBe('pending_review')
        ->and($fresh->reviewed_by)->toBeNull()
        ->and($fresh->reviewed_at)->toBeNull()
        ->and($fresh->error_message)->toBeNull();
});

test('updateCombined rolls back document, version, translation, and newly uploaded files when translation fails', function () {
    Storage::fake('documents');
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);

    Storage::disk('documents')->put('EXISTING/keep-combined.pdf', 'keep');

    $doc = Document::create([
        'doc_code' => 'IK.QA.910',
        'title' => 'Judul Sebelum Update',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'draft',
        'approval_stage' => 'KABAG',
        'file_path' => 'EXISTING/keep-combined.pdf',
        'pasted_text' => 'Teks sebelum update.',
        'plain_text' => 'Teks sebelum update.',
        'created_by' => $mr->id,
    ]);

    DocumentVersionTranslation::creating(function () {
        throw new \RuntimeException('Simulated translation failure in updateCombined');
    });

    $pdf = UploadedFile::fake()->create('new-combined.pdf', 10, 'application/pdf');

    $this->withoutExceptionHandling();
    try {
        $this->actingAs($mr)->put(route('documents.updateCombined', $doc), [
            'title' => 'Judul Baru Gagal',
            'department_id' => $dept->id,
            'category_id' => $cat->id,
            'version_id' => $ver->id,
            'version_label' => 'v1',
            'review_frequency' => 12,
            'file' => $pdf,
            'pasted_text' => 'Teks baru gagal.',
            'translated_title' => '失敗標題',
            'translated_text' => '失敗內文。',
        ]);
        $this->fail('Expected RuntimeException was not thrown');
    } catch (\RuntimeException $e) {
        expect($e->getMessage())->toBe('Simulated translation failure in updateCombined');
    } finally {
        DocumentVersionTranslation::flushEventListeners();
    }

    expect($doc->fresh()->title)->toBe('Judul Sebelum Update')
        ->and($ver->fresh()->pasted_text)->toBe('Teks sebelum update.')
        ->and(DocumentVersionTranslation::count())->toBe(0)
        ->and(Storage::disk('documents')->exists('EXISTING/keep-combined.pdf'))->toBeTrue()
        ->and(Storage::disk('documents')->allFiles('IK.QA.910'))->toBe([]);
});

test('versions.update rolls back version, translation, and newly uploaded files when translation fails', function () {
    Storage::fake('documents');
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);

    Storage::disk('documents')->put('EXISTING/keep-version.pdf', 'keep');

    $doc = Document::create([
        'doc_code' => 'IK.QA.911',
        'title' => 'Judul Versi Update',
        'department_id' => $dept->id,
        'category_id' => $cat->id,
    ]);

    $ver = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'draft',
        'approval_stage' => 'KABAG',
        'file_path' => 'EXISTING/keep-version.pdf',
        'pasted_text' => 'Teks versi awal.',
        'plain_text' => 'Teks versi awal.',
        'created_by' => $mr->id,
    ]);

    DocumentVersionTranslation::creating(function () {
        throw new \RuntimeException('Simulated translation failure in versions.update');
    });

    $pdf = UploadedFile::fake()->create('new-version.pdf', 10, 'application/pdf');

    $this->withoutExceptionHandling();
    try {
        $this->actingAs($mr)->put(route('versions.update', $ver), [
            'version_label' => 'v1',
            'review_frequency' => 12,
            'file' => $pdf,
            'pasted_text' => 'Teks versi gagal.',
            'translated_title' => '失敗版本標題',
            'translated_text' => '失敗版本內文。',
        ]);
        $this->fail('Expected RuntimeException was not thrown');
    } catch (\RuntimeException $e) {
        expect($e->getMessage())->toBe('Simulated translation failure in versions.update');
    } finally {
        DocumentVersionTranslation::flushEventListeners();
    }

    expect($ver->fresh()->pasted_text)->toBe('Teks versi awal.')
        ->and(DocumentVersionTranslation::count())->toBe(0)
        ->and(Storage::disk('documents')->exists('EXISTING/keep-version.pdf'))->toBeTrue()
        ->and(Storage::disk('documents')->allFiles('IK.QA.911'))->toBe([]);
});

test('partial translation display rules handle all four title/text combinations safely in Mandarin Mode', function () {
    [$dept, $cat] = makeTranslationTaxonomy();
    $mr = makeTranslationTestUser('mr', $dept);
    $viewer = makeTranslationTestUser('viewer', $dept);
    $service = app(DocumentTranslationService::class);

    $makeDoc = function (string $code, ?string $tTitle, ?string $tText) use ($dept, $cat, $mr, $service): Document {
        $doc = Document::create([
            'doc_code' => $code,
            'title' => 'Judul Asli ' . $code,
            'department_id' => $dept->id,
            'category_id' => $cat->id,
        ]);
        $ver = DocumentVersion::create([
            'document_id' => $doc->id,
            'version_label' => 'v1',
            'status' => 'approved',
            'approval_stage' => 'DONE',
            'file_path' => 'dummy/' . $code . '.pdf',
            'pasted_text' => 'Isi asli Indonesia ' . $code,
            'plain_text' => 'Isi asli Indonesia ' . $code,
            'created_by' => $mr->id,
        ]);
        $doc->current_version_id = $ver->id;
        $doc->save();

        if ($tTitle !== null || $tText !== null) {
            $t = $service->upsertManualTranslation($doc, $ver, [
                'translated_title' => $tTitle,
                'translated_text' => $tText,
            ]);
            if ($t) {
                $service->reviewTranslation($t, $mr, 'approved');
            }
        }

        return $doc;
    };

    // 1. Present / Present
    $d1 = $makeDoc('IK.QA.921', '完整標題', '完整繁體中文內文。');
    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $d1))
        ->assertOk()
        ->assertSee('完整標題')
        ->assertSee('完整繁體中文內文。')
        ->assertDontSee('Isi asli Indonesia IK.QA.921');

    // 2. Present / Empty
    $d2 = $makeDoc('IK.QA.922', '僅有標題<script>alert(1)</script>', null);
    $res2 = $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $d2))
        ->assertOk()
        ->assertSee('此版本尚未提供繁體中文內文翻譯。')
        ->assertDontSee('Isi asli Indonesia IK.QA.922');
    expect($res2->getContent())->not->toContain('<script>alert(1)</script>')
        ->and($res2->getContent())->toContain('&lt;script&gt;alert(1)&lt;/script&gt;');

    // 3. Empty / Present
    $d3 = $makeDoc('IK.QA.923', null, '僅有繁體中文內文<script>alert(2)</script>');
    $res3 = $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $d3))
        ->assertOk()
        ->assertSee('Judul Asli IK.QA.923')
        ->assertSee('此版本尚未提供繁體中文標題翻譯')
        ->assertDontSee('Isi asli Indonesia IK.QA.923');
    expect($res3->getContent())->not->toContain('<script>alert(2)</script>')
        ->and($res3->getContent())->toContain('&lt;script&gt;alert(2)&lt;/script&gt;');

    // 4. Empty / Empty
    $d4 = $makeDoc('IK.QA.924', null, null);
    $this->actingAs($viewer)
        ->withSession(['ui_mode' => UiLocale::MODE_MANDARIN])
        ->get(route('documents.show', $d4))
        ->assertOk()
        ->assertSee('此版本尚未提供繁體中文翻譯。')
        ->assertDontSee('Isi asli Indonesia IK.QA.924');
});
