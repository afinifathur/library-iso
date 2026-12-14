<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\DocumentVersion;
use App\Models\User;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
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
    $this->catPjm = Category::create(['code' => 'PJM', 'slug' => 'pjm', 'name' => 'Prosedur Jaminan Mutu']);

    $this->mr = User::factory()->create();
    $this->mr->assignRole('mr');

    $this->director = User::factory()->create();
    $this->director->assignRole('director');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->kabag = User::factory()->create(['department_id' => $this->deptQa->id]);
    $this->kabag->assignRole('kabag');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('auditor');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');

    $makeDoc = function (string $code, string $title): Document {
        $doc = Document::create([
            'doc_code'      => $code,
            'title'         => $title,
            'department_id' => $this->deptQa->id,
            'category_id'   => $this->catPjm->id,
        ]);
        $ver = DocumentVersion::create([
            'document_id'   => $doc->id,
            'version_label' => 'v1',
            'status'        => 'approved',
        ]);
        $doc->update(['current_version_id' => $ver->id]);
        return $doc->fresh();
    };

    $this->docA = $makeDoc('PJM.QA.01', 'Prosedur Satu');
    $this->docB = $makeDoc('PJM.QA.02', 'Prosedur Dua');
    $this->docC = $makeDoc('PJM.QA.03', 'Prosedur Tiga');
});

test('mr and director can archive official relation via UI endpoint while other roles get 403', function () {
    $rel1 = DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docB->id,
        'relation_type'       => 'references',
        'origin'              => 'manual',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
    ]);

    $rel2 = DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docC->id,
        'relation_type'       => 'related',
        'origin'              => 'manual',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
    ]);

    // Unauthorized roles get 403
    foreach ([$this->admin, $this->kabag, $this->auditor, $this->viewer] as $unauth) {
        $this->actingAs($unauth)
            ->post(route('relations.official.archive', $rel1), ['archive_reason' => 'Not allowed'])
            ->assertStatus(403);
    }

    // Archive button hidden on documents.show for non-MR/Director
    $this->actingAs($this->admin)
        ->get(route('documents.show', $this->docA))
        ->assertDontSee('confirmArchiveOfficialRelation(');

    // Archive button visible for MR
    $this->actingAs($this->mr)
        ->get(route('documents.show', $this->docA))
        ->assertSee('confirmArchiveOfficialRelation(');

    // Archive reason required
    $this->actingAs($this->mr)
        ->post(route('relations.official.archive', $rel1), ['archive_reason' => ''])
        ->assertSessionHasErrors('archive_reason');

    // MR archives rel1
    $this->actingAs($this->mr)
        ->post(route('relations.official.archive', $rel1), ['archive_reason' => 'Prosedur diganti'])
        ->assertRedirect()
        ->assertSessionHas('success');

    $fresh1 = $rel1->fresh();
    expect($fresh1)->not->toBeNull();
    expect($fresh1->archived_at)->not->toBeNull();

    // Audit log recorded with relation_id, actor_id, archive_reason
    $log = AuditLog::where('event', 'relation_archived')->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->detail['relation_id'])->toBe($rel1->id);
    expect($log->detail['actor_id'])->toBe($this->mr->id);
    expect($log->detail['archive_reason'])->toBe('Prosedur diganti');

    // Duplicate archive does not create fake audit log
    $countBefore = AuditLog::where('event', 'relation_archived')->count();
    $this->actingAs($this->mr)
        ->post(route('relations.official.archive', $rel1), ['archive_reason' => 'Duplicate attempt'])
        ->assertRedirect()
        ->assertSessionHas('error');
    expect(AuditLog::where('event', 'relation_archived')->count())->toBe($countBefore);

    // Active outgoing no longer includes rel1, archived includes rel1
    $resShow = $this->actingAs($this->mr)->get(route('documents.show', $this->docA));
    $resShow->assertViewHas('impactData', fn ($d) => $d['outgoing_official']->count() === 1 && $d['archived_relations']->count() === 1);

    // Director archives rel2
    $this->actingAs($this->director)
        ->post(route('relations.official.archive', $rel2), ['archive_reason' => 'Director archive'])
        ->assertRedirect()
        ->assertSessionHas('success');
    expect($rel2->fresh()->archived_at)->not->toBeNull();
});

test('legacy_import proposal exposes read-only provenance without fabricating AuditLog entries', function () {
    $legacyProposal = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docB->id,
        'proposed_relation_type' => 'references',
        'origin'                 => 'legacy_import',
        'status'                 => 'pending_review',
        'evidence'               => 'Quotes PJM.QA.02',
        'rationale'              => 'Legacy import',
    ]);

    $manualProposal = DocumentRelationProposal::create([
        'source_document_id'     => $this->docA->id,
        'target_document_id'     => $this->docC->id,
        'proposed_relation_type' => 'related',
        'origin'                 => 'manual',
        'status'                 => 'pending_review',
        'proposed_by'            => $this->mr->id,
    ]);

    $this->actingAs($this->mr)
        ->getJson(route('relations.proposals.show', $legacyProposal))
        ->assertStatus(200)
        ->assertJsonPath('provenance.is_legacy_import', true)
        ->assertJsonPath('provenance.label', 'Metadata Asal-Usul (Bukan Individual AuditLog)')
        ->assertJsonPath('provenance.source_field', 'documents.related_links')
        ->assertJsonCount(0, 'history');

    $this->actingAs($this->mr)
        ->getJson(route('relations.proposals.show', $manualProposal))
        ->assertStatus(200)
        ->assertJsonPath('provenance', null);

    expect(AuditLog::count())->toBe(0);
});

test('hard-delete guard blocks deleting Document with active or archived official relations, but allows DocumentVersion delete', function () {
    $rel = DocumentRelation::create([
        'document_id'         => $this->docA->id,
        'related_document_id' => $this->docB->id,
        'relation_type'       => 'references',
        'origin'              => 'manual',
        'approved_by'         => $this->mr->id,
        'approved_at'         => now(),
    ]);

    // Active outgoing -> blocked
    expect(fn () => $this->docA->delete())->toThrow(DomainException::class);
    // Active incoming -> blocked
    expect(fn () => $this->docB->delete())->toThrow(DomainException::class);

    // Deleting a draft DocumentVersion on docA is still allowed!
    $draftVer = DocumentVersion::create([
        'document_id'   => $this->docA->id,
        'version_label' => 'v2-draft',
        'status'        => 'draft',
    ]);
    expect($draftVer->delete())->toBeTrue();

    // Archived official relation -> STILL blocked
    $rel->update(['archived_at' => now()]);
    expect(fn () => $this->docA->delete())->toThrow(DomainException::class);
    expect(fn () => $this->docB->delete())->toThrow(DomainException::class);

    // Document without any official relations -> allowed
    expect($this->docC->delete())->toBeTrue();
});
