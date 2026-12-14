<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function () {
    if (!Schema::hasColumn('documents', 'related_links')) {
        Schema::table('documents', function ($table) {
            $table->text('related_links')->nullable();
        });
    }

    foreach (['admin', 'mr', 'director', 'kabag', 'auditor', 'viewer'] as $role) {
        Role::firstOrCreate(['name' => $role]);
    }

    $this->deptQa = Department::create(['code' => 'QA', 'name' => 'Quality Assurance']);
    $this->deptPrd = Department::create(['code' => 'PRD', 'name' => 'Produksi']);

    $this->catPjm = Category::create(['code' => 'PJM', 'slug' => 'prosedur-jaminan-mutu', 'name' => 'Prosedur Jaminan Mutu']);
    $this->catIk = Category::create(['code' => 'IK', 'slug' => 'instruksi-kerja', 'name' => 'Instruksi Kerja']);
});

function createApprovedDoc(
    string $code,
    string $title,
    Department $dept,
    Category $cat,
    array $links = [],
    ?string $plainText = 'Sample content',
    ?string $pastedText = null,
    ?string $pdfPath = 'default'
): Document {
    $doc = Document::create([
        'doc_code'      => $code,
        'title'         => $title,
        'department_id' => $dept->id,
        'category_id'   => $cat->id,
        'related_links' => $links ?: null,
    ]);

    $ver = DocumentVersion::create([
        'document_id'   => $doc->id,
        'version_label' => 'v1',
        'status'        => 'approved',
        'pdf_path'      => $pdfPath === 'default' ? "{$code}/v1/sample.pdf" : $pdfPath,
        'plain_text'    => $plainText,
        'pasted_text'   => $pastedText,
    ]);

    $doc->update(['current_version_id' => $ver->id]);

    return $doc->fresh();
}

test('guest is redirected to login when accessing document explorer', function () {
    $this->get(route('documents.explorer'))
        ->assertRedirect(route('login'));
});

test('authenticated user can access document explorer and legacy documents index still works', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    createApprovedDoc('PJM.QA.01', 'Prosedur Mutu', $this->deptQa, $this->catPjm);

    $this->actingAs($viewer)
        ->get(route('documents.explorer'))
        ->assertStatus(200)
        ->assertSee('Master Document Inventory')
        ->assertSee('PJM.QA.01');

    $this->actingAs($viewer)
        ->get(route('documents.index'))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01');
});

test('category filter works accurately via category_id and categoryRecord', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    createApprovedDoc('PJM.QA.01', 'Prosedur Satu', $this->deptQa, $this->catPjm);
    createApprovedDoc('IK.QA.01', 'Instruksi Satu', $this->deptQa, $this->catIk);

    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['category' => 'PJM']))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertDontSee('IK.QA.01');
});

test('department filter works accurately', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    createApprovedDoc('PJM.QA.01', 'Prosedur QA', $this->deptQa, $this->catPjm);
    createApprovedDoc('PJM.PRD.01', 'Prosedur Produksi', $this->deptPrd, $this->catPjm);

    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['department' => 'PRD']))
        ->assertStatus(200)
        ->assertSee('PJM.PRD.01')
        ->assertDontSee('PJM.QA.01');
});

test('search by doc_code, title, plain_text, and pasted_text works on active version only', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $docPlain = createApprovedDoc('PJM.QA.01', 'Kalibrasi Alat Ukur', $this->deptQa, $this->catPjm, [], 'Kalibrasi mikrometer internal');
    // Add an older superseded version with a keyword that must NOT match when searching active version
    DocumentVersion::create([
        'document_id'   => $docPlain->id,
        'version_label' => 'v0',
        'status'        => 'superseded',
        'plain_text'    => 'OBSOLETE_SUPERSEDED_TOKEN',
    ]);

    createApprovedDoc('IK.PRD.99', 'Pengemasan Produk', $this->deptPrd, $this->catIk, [], null, 'Pasted instruksi pengemasan khusus');

    // Search title
    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['search' => 'Kalibrasi']))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertDontSee('IK.PRD.99');

    // Search doc_code
    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['search' => 'IK.PRD.99']))
        ->assertStatus(200)
        ->assertSee('IK.PRD.99')
        ->assertDontSee('PJM.QA.01');

    // Search plain_text
    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['search' => 'mikrometer']))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertDontSee('IK.PRD.99');

    // Search pasted_text (when plain_text is NULL)
    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['search' => 'khusus']))
        ->assertStatus(200)
        ->assertSee('IK.PRD.99')
        ->assertDontSee('PJM.QA.01');

    // Superseded version text must NOT match
    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['search' => 'OBSOLETE_SUPERSEDED_TOKEN']))
        ->assertStatus(200)
        ->assertDontSee('PJM.QA.01');
});

test('pdf_exists distinguishes unregistered, missing file, and existing file, and paginates accurately', function () {
    Storage::fake('documents');
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    // 1. Registered & file exists (30 docs for pagination test)
    for ($i = 1; $i <= 28; $i++) {
        $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $path = "PJM.QA.{$num}/v1/doc.pdf";
        Storage::disk('documents')->put($path, 'PDFDATA');
        createApprovedDoc("PJM.QA.{$num}", "Doc Exists {$num}", $this->deptQa, $this->catPjm, [], 'text', null, $path);
    }

    // 2. Registered but file missing on disk
    createApprovedDoc('PJM.QA.MISS', 'Doc Missing File', $this->deptQa, $this->catPjm, [], 'text', null, 'PJM.QA.MISS/v1/missing.pdf');

    // 3. PDF path NULL (unregistered)
    createApprovedDoc('PJM.QA.UNREG', 'Doc Unregistered PDF', $this->deptQa, $this->catPjm, [], 'text', null, null);

    // Filter: exists + pagination
    $resExists = $this->actingAs($viewer)
        ->get(route('documents.explorer', ['pdf_exists' => 'exists', 'per_page' => 25, 'page' => 2]));
    $resExists->assertStatus(200)
        ->assertSee('PJM.QA.28')
        ->assertDontSee('PJM.QA.MISS')
        ->assertDontSee('PJM.QA.UNREG')
        ->assertViewHas('docs', fn ($docs) => $docs->total() === 28 && $docs->perPage() === 25);

    // Filter: missing
    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['pdf_exists' => 'missing']))
        ->assertStatus(200)
        ->assertSee('PJM.QA.MISS')
        ->assertSee('PDF: File Hilang')
        ->assertDontSee('PJM.QA.01')
        ->assertDontSee('PJM.QA.UNREG');

    // Filter: unregistered (pdf_path NULL)
    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['pdf_exists' => 'unregistered']))
        ->assertStatus(200)
        ->assertSee('PJM.QA.UNREG')
        ->assertSee('PDF: Belum Terdaftar')
        ->assertDontSee('PJM.QA.01')
        ->assertDontSee('PJM.QA.MISS');
});

test('no_version documents are hidden from viewer but visible to admin, mr, and director', function () {
    createApprovedDoc('PJM.QA.01', 'Approved Doc', $this->deptQa, $this->catPjm);

    Document::create([
        'doc_code'           => 'PJM.QA.NOVERS',
        'title'              => 'Document Without Active Version',
        'department_id'      => $this->deptQa->id,
        'category_id'        => $this->catPjm->id,
        'current_version_id' => null,
    ]);

    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $this->actingAs($viewer)
        ->get(route('documents.explorer'))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertDontSee('PJM.QA.NOVERS');

    foreach (['admin', 'mr', 'director'] as $role) {
        $mod = User::factory()->create();
        $mod->assignRole($role);

        $this->actingAs($mod)
            ->get(route('documents.explorer'))
            ->assertStatus(200)
            ->assertSee('PJM.QA.01')
            ->assertSee('PJM.QA.NOVERS');
    }
});

test('historical related_links filter handles whitespace json variations and never mutates data', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $links = ['http://10.88.8.46:6003/documents/99'];
    $docWithLinks = createApprovedDoc('PJM.QA.01', 'Linked Doc', $this->deptQa, $this->catPjm, $links);
    $docSpacedEmpty = createApprovedDoc('PJM.QA.02', 'Spaced Empty Array', $this->deptQa, $this->catPjm);
    DB::table('documents')->where('id', $docSpacedEmpty->id)->update(['related_links' => '[ ]']);

    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['has_links' => 'yes']))
        ->assertStatus(200)
        ->assertSee('PJM.QA.01')
        ->assertSee('Links: 1')
        ->assertDontSee('PJM.QA.02');

    $this->actingAs($viewer)
        ->get(route('documents.explorer', ['has_links' => 'no']))
        ->assertStatus(200)
        ->assertSee('PJM.QA.02')
        ->assertDontSee('PJM.QA.01');

    expect($docWithLinks->fresh()->related_links)->toBe($links);
    expect(DB::table('document_relations')->count())->toBe(0);
});

test('categoryRecord and activeVersion relationships use category_id and current_version_id', function () {
    $doc = createApprovedDoc('PJM.QA.01', 'Versioned Doc', $this->deptQa, $this->catPjm);

    $draftVer = DocumentVersion::create([
        'document_id'   => $doc->id,
        'version_label' => 'v2-draft',
        'status'        => 'draft',
    ]);

    $fresh = $doc->fresh(['categoryRecord', 'activeVersion']);

    expect($fresh->categoryRecord)->not->toBeNull();
    expect($fresh->categoryRecord->id)->toBe($this->catPjm->id);
    expect($fresh->categoryRecord->code)->toBe('PJM');

    expect($fresh->activeVersion)->not->toBeNull();
    expect($fresh->activeVersion->id)->not->toBe($draftVer->id);
    expect($fresh->activeVersion->version_label)->toBe('v1');
    expect($fresh->activeVersion->status)->toBe('approved');
});

test('explorer listing does not load full plain_text or pasted_text into memory', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    createApprovedDoc('PJM.QA.01', 'Heavy Text Doc', $this->deptQa, $this->catPjm, [], str_repeat('LONGTEXT ', 500));

    $response = $this->actingAs($viewer)->get(route('documents.explorer'));
    $response->assertStatus(200);

    $docs = $response->viewData('docs');
    $first = $docs->first();
    $attrs = $first->activeVersion->getAttributes();

    expect(array_key_exists('plain_text', $attrs))->toBeFalse();
    expect(array_key_exists('pasted_text', $attrs))->toBeFalse();
    expect((int) $attrs['has_plain_text'])->toBe(1);
});
