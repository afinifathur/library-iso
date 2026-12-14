<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Models\DocumentRelation;
use App\Models\DocumentRelationProposal;
use App\Models\User;
use App\Services\DocumentRelationWorkflowService;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use InvalidArgumentException;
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
    $this->catPjm = Category::create(['code' => 'PJM', 'slug' => 'pjm', 'name' => 'Prosedur Jaminan Mutu']);

    $this->mr = User::factory()->create();
    $this->mr->assignRole('mr');

    $this->director = User::factory()->create();
    $this->director->assignRole('director');

    $this->admin = User::factory()->create();
    $this->admin->assignRole('admin');

    $this->kabagQa = User::factory()->create(['department_id' => $this->deptQa->id]);
    $this->kabagQa->assignRole('kabag');

    $this->kabagPrd = User::factory()->create(['department_id' => $this->deptPrd->id]);
    $this->kabagPrd->assignRole('kabag');

    $this->auditor = User::factory()->create();
    $this->auditor->assignRole('auditor');

    $this->viewer = User::factory()->create();
    $this->viewer->assignRole('viewer');

    $this->docQa = Document::create([
        'doc_code'      => 'PJM.QA.01',
        'title'         => 'Prosedur QA',
        'department_id' => $this->deptQa->id,
        'category_id'   => $this->catPjm->id,
        'related_links' => ['http://10.88.8.46:6003/documents/2'],
    ]);

    $this->docPrd = Document::create([
        'doc_code'      => 'PJM.PRD.01',
        'title'         => 'Prosedur Produksi',
        'department_id' => $this->deptPrd->id,
        'category_id'   => $this->catPjm->id,
    ]);

    $this->service = app(DocumentRelationWorkflowService::class);
});

test('mr and director can approve proposal without modification and audit log is complete', function () {
    $proposal = $this->service->createProposal(
        $this->kabagQa,
        $this->docQa,
        $this->docPrd,
        'references',
        'Original evidence quote',
        'Original rationale'
    );

    expect($proposal->status)->toBe('pending_review');
    expect($proposal->active_dedup_key)->toBe("{$this->docQa->id}:{$this->docPrd->id}:references");

    $official = $this->service->approveProposal($this->director, $proposal, null, 'Verified by Director');

    expect($official->relation_type)->toBe('references');
    expect($official->proposal_id)->toBe($proposal->id);
    expect($official->approved_by)->toBe($this->director->id);
    expect($official->archived_at)->toBeNull();

    $freshProposal = $proposal->fresh();
    expect($freshProposal->status)->toBe('approved');
    expect($freshProposal->active_dedup_key)->toBeNull();
    expect($freshProposal->reviewed_by)->toBe($this->director->id);

    $log = AuditLog::where('event', 'relation_approved')->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->detail['proposal_id'])->toBe($proposal->id);
    expect($log->detail['relation_id'])->toBe($official->id);
    expect($log->detail['actor_id'])->toBe($this->director->id);
    expect($log->detail['previous_status'])->toBe('pending_review');
    expect($log->detail['new_status'])->toBe('approved');
    expect($log->detail['initial_relation_type'])->toBe('references');
    expect($log->detail['final_relation_type'])->toBe('references');
    expect($log->detail['review_note'])->toBe('Verified by Director');
    expect($log->detail['timestamp'])->not->toBeEmpty();
});

test('mr can approve with type modification and initial type is preserved in proposal and audit log', function () {
    $proposal = $this->service->createProposal($this->admin, $this->docQa, $this->docPrd, 'related', 'Ev', 'Rat');

    // Requires review_note when modifying type
    expect(fn () => $this->service->approveProposal($this->mr, $proposal, 'references', ''))
        ->toThrow(InvalidArgumentException::class);

    $official = $this->service->approveProposal($this->mr, $proposal, 'references', 'Upgraded to formal reference');

    expect($official->relation_type)->toBe('references');
    expect($proposal->fresh()->proposed_relation_type)->toBe('related');

    $log = AuditLog::where('event', 'relation_modified_and_approved')->latest('id')->first();
    expect($log)->not->toBeNull();
    expect($log->detail['initial_relation_type'])->toBe('related');
    expect($log->detail['final_relation_type'])->toBe('references');
});

test('concurrent or double approval on the same proposal is blocked', function () {
    $proposal = $this->service->createProposal($this->mr, $this->docQa, $this->docPrd, 'related');
    $this->service->approveProposal($this->mr, $proposal);

    expect(fn () => $this->service->approveProposal($this->director, $proposal))
        ->toThrow(DomainException::class);
});

test('duplicate active official relation is blocked while archived relation is reactivated', function () {
    $p1 = $this->service->createProposal($this->mr, $this->docQa, $this->docPrd, 'references');
    $official1 = $this->service->approveProposal($this->mr, $p1, null, 'Initial approval');

    // Reject a second attempt? Wait: create another proposal for same (source, target, type) after p1 is approved
    $p2 = $this->service->createProposal($this->mr, $this->docQa, $this->docPrd, 'references');
    expect(fn () => $this->service->approveProposal($this->mr, $p2))
        ->toThrow(DomainException::class);

    // Archive requires non-empty reason
    expect(fn () => $this->service->archiveOfficialRelation($this->mr, $official1, ''))
        ->toThrow(InvalidArgumentException::class);

    $archived = $this->service->archiveOfficialRelation($this->mr, $official1, 'Temporarily suspended');
    expect($archived->archived_at)->not->toBeNull();
    expect(DocumentRelation::find($official1->id))->not->toBeNull();

    // Now approving p2 reactivates the existing archived row (same ID!)
    $reactivated = $this->service->approveProposal($this->director, $p2, null, 'Reactivated by Director');
    expect($reactivated->id)->toBe($official1->id);
    expect($reactivated->archived_at)->toBeNull();
    expect($reactivated->proposal_id)->toBe($p2->id);
    expect($reactivated->approved_by)->toBe($this->director->id);
});

test('reject clears active_dedup_key and does not create official relation', function () {
    $proposal = $this->service->createProposal($this->kabagQa, $this->docQa, $this->docPrd, 'related');

    expect(fn () => $this->service->rejectProposal($this->mr, $proposal, ''))
        ->toThrow(InvalidArgumentException::class);

    $rejected = $this->service->rejectProposal($this->mr, $proposal, 'Not relevant');
    expect($rejected->status)->toBe('rejected');
    expect($rejected->active_dedup_key)->toBeNull();
    expect(DocumentRelation::count())->toBe(0);

    // Can re-propose after rejection
    $reproposed = $this->service->createProposal($this->kabagQa, $this->docQa, $this->docPrd, 'related');
    expect($reproposed->id)->not->toBe($proposal->id);
});

test('repeated clarification rounds preserve original evidence and rationale and log each response', function () {
    $proposal = $this->service->createProposal(
        $this->kabagQa,
        $this->docQa,
        $this->docPrd,
        'references',
        'Original evidence text',
        'Original rationale text'
    );

    // Round 1
    $this->service->requestClarification($this->mr, $proposal, 'Which section cites PJM.PRD.01?');
    expect($proposal->fresh()->active_dedup_key)->not->toBeNull();

    $this->service->respondClarification($this->kabagQa, $proposal->fresh(), 'Section 4.2 mentions it', 'Extra snippet 1');

    // Round 2
    $this->service->requestClarification($this->director, $proposal->fresh(), 'Please also confirm effective date');
    $this->service->respondClarification($this->kabagQa, $proposal->fresh(), 'Confirmed effective Jan 2026', 'Extra snippet 2');

    $fresh = $proposal->fresh();
    expect($fresh->status)->toBe('pending_review');
    expect($fresh->evidence)->toBe('Original evidence text');
    expect($fresh->rationale)->toBe('Original rationale text');

    $responses = AuditLog::where('event', 'relation_clarification_responded')->orderBy('id')->get();
    expect($responses)->toHaveCount(2);
    expect($responses[0]->detail['clarification_response'])->toBe('Section 4.2 mentions it');
    expect($responses[1]->detail['clarification_response'])->toBe('Confirmed effective Jan 2026');
});

test('authorization enforces 6-role matrix and kabag cross-department boundaries', function () {
    // Kabag cannot propose for another department's source document
    expect(fn () => $this->service->createProposal($this->kabagPrd, $this->docQa, $this->docPrd, 'related'))
        ->toThrow(AuthorizationException::class);

    // Director, Auditor, Viewer cannot create proposals
    expect(fn () => $this->service->createProposal($this->director, $this->docQa, $this->docPrd, 'related'))
        ->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->createProposal($this->auditor, $this->docQa, $this->docPrd, 'related'))
        ->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->createProposal($this->viewer, $this->docQa, $this->docPrd, 'related'))
        ->toThrow(AuthorizationException::class);

    // Admin can create proposal, but cannot approve/reject/clarify/archive
    $proposal = $this->service->createProposal($this->admin, $this->docQa, $this->docPrd, 'related');
    expect(fn () => $this->service->approveProposal($this->admin, $proposal))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->rejectProposal($this->admin, $proposal, 'no'))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->requestClarification($this->admin, $proposal, 'why'))->toThrow(AuthorizationException::class);

    // Kabag, Auditor, Viewer cannot approve
    expect(fn () => $this->service->approveProposal($this->kabagQa, $proposal))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->approveProposal($this->auditor, $proposal))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->approveProposal($this->viewer, $proposal))->toThrow(AuthorizationException::class);

    // Cross-department Kabag cannot respond to clarification for QA source
    $this->service->requestClarification($this->mr, $proposal, 'Clarify please');
    expect(fn () => $this->service->respondClarification($this->kabagPrd, $proposal->fresh(), 'Attempt'))
        ->toThrow(AuthorizationException::class);

    // Multi-department Kabag via departments.manager_id CAN respond
    $this->deptQa->update(['manager_id' => $this->kabagPrd->id]);
    $responded = $this->service->respondClarification($this->kabagPrd->fresh(), $proposal->fresh(), 'Managed dept response');
    expect($responded->status)->toBe('pending_review');

    // Admin/Kabag/Auditor/Viewer cannot archive official relation
    $official = $this->service->approveProposal($this->mr, $responded);
    expect(fn () => $this->service->archiveOfficialRelation($this->admin, $official, 'no'))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->archiveOfficialRelation($this->kabagQa, $official, 'no'))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->archiveOfficialRelation($this->auditor, $official, 'no'))->toThrow(AuthorizationException::class);
    expect(fn () => $this->service->archiveOfficialRelation($this->viewer, $official, 'no'))->toThrow(AuthorizationException::class);

    // related_links untouched
    expect($this->docQa->fresh()->related_links)->toBe(['http://10.88.8.46:6003/documents/2']);
});
