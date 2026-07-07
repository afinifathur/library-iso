<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\ReviewEvent;
use App\Models\AuditLog;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Carbon\Carbon;

uses(RefreshDatabase::class);

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'mr']);
    Role::firstOrCreate(['name' => 'director']);
    Role::firstOrCreate(['name' => 'kabag']);

    \App\Models\Department::create([
        'id' => 1,
        'code' => 'QA',
        'name' => 'Quality Assurance',
    ]);
});

test('scenario 1: still relevant workflow updates last_review_date and next_review_date', function () {
    $kabag = User::factory()->create();
    $kabag->assignRole('kabag');

    $doc = Document::create([
        'doc_code' => 'IK-QA-01',
        'title' => 'Document Title QA',
        'department_id' => 1,
        'review_frequency' => 12,
    ]);

    $version = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'approved',
        'approval_stage' => 'DONE',
    ]);
    $doc->update(['current_version_id' => $version->id]);

    $response = $this->actingAs($kabag)->post(route('reviews.stillRelevant', $doc->id), [
        'note' => 'Still relevant and up to date.',
    ]);

    $response->assertStatus(302);
    $doc->refresh();

    // Verify last_review_date is close to now
    expect($doc->last_review_date)->not->toBeNull();
    expect($doc->last_review_date->diffInSeconds(Carbon::now()))->toBeLessThan(5);

    // Verify next_review_date is exactly 12 months after last_review_date
    expect($doc->next_review_date->format('Y-m-d'))->toBe($doc->last_review_date->copy()->addMonths(12)->format('Y-m-d'));

    // Verify ReviewEvent is created
    $event = ReviewEvent::where('document_id', $doc->id)->first();
    expect($event)->not->toBeNull();
    expect($event->outcome)->toBe('still_relevant');
    expect($event->note)->toBe('Still relevant and up to date.');

    // Verify AuditLog is created
    $audit = AuditLog::where('event', 'document_review_still_relevant')->first();
    expect($audit)->not->toBeNull();
});

test('scenario 2: needs revision redirects to versions.create and does not duplicate drafts', function () {
    $kabag = User::factory()->create();
    $kabag->assignRole('kabag');

    $doc = Document::create([
        'doc_code' => 'IK-QA-01',
        'title' => 'Document Title QA',
        'department_id' => 1,
        'review_frequency' => 6,
    ]);

    $version = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'approved',
        'approval_stage' => 'DONE',
    ]);
    $doc->update(['current_version_id' => $version->id]);

    // First, Needs Revision -> redirects to create version draft
    $response = $this->actingAs($kabag)->post(route('reviews.needsRevision', $doc->id), [
        'note' => 'Needs minor updating.',
    ]);

    $response->assertRedirect(route('versions.create', ['document_id' => $doc->id]));

    // Verify review event created
    $event = ReviewEvent::where('document_id', $doc->id)->first();
    expect($event->outcome)->toBe('needs_revision');
    expect($event->note)->toBe('Needs minor updating.');

    // Now, create the draft version
    $draft = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v2',
        'status' => 'draft',
        'approval_stage' => 'KABAG',
    ]);

    // Second, if we click Needs Revision again when draft already exists
    $response2 = $this->actingAs($kabag)->post(route('reviews.needsRevision', $doc->id), [
        'note' => 'Needs minor updating again.',
    ]);

    // Should redirect to existing draft show page and NOT create another review event
    $response2->assertRedirect(route('versions.show', $draft->id));
    $response2->assertSessionHas('error', 'Dokumen ini sudah memiliki Draft Revision yang masih aktif. Silakan lanjutkan revisi tersebut.');
});

test('scenario 4: metadata updates do not modify approved version label or contents', function () {
    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $doc = Document::create([
        'doc_code' => 'IK-QA-01',
        'title' => 'Document Title QA',
        'department_id' => 1,
        'review_frequency' => 12,
    ]);

    $version = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v1',
        'status' => 'approved',
        'approval_stage' => 'DONE',
        'file_path' => 'old_path.pdf',
    ]);
    $doc->update(['current_version_id' => $version->id]);

    // Send metadata update request
    $response = $this->actingAs($admin)->put(route('documents.updateCombined', $doc->id), [
        'title' => 'Updated Metadata Title',
        'department_id' => 1,
        'version_id' => $version->id,
        'version_label' => 'v1', // Trying to submit approved version's details
        'review_frequency' => 12,
    ]);

    $response->assertRedirect(route('documents.show', $doc->id));
    $response->assertSessionHas('success', 'Metadata updated.');

    $doc->refresh();
    $version->refresh();

    // Verify document metadata is updated
    expect($doc->title)->toBe('Updated Metadata Title');

    // Verify version record is UNTOUCHED
    expect($version->version_label)->toBe('v1');
    expect($version->status)->toBe('approved');
});

test('director approval automatically recalculates dates', function () {
    $director = User::factory()->create();
    $director->assignRole('director');

    $doc = Document::create([
        'doc_code' => 'IK-QA-01',
        'title' => 'Document Title QA',
        'department_id' => 1,
        'review_frequency' => 6,
    ]);

    $version = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v2',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
    ]);

    $version->approveByDirector($director->id);

    $doc->refresh();
    $version->refresh();

    expect($version->status)->toBe('approved');
    expect($doc->last_review_date->format('Y-m-d'))->toBe($version->approved_at->format('Y-m-d'));
    expect($doc->next_review_date->format('Y-m-d'))->toBe($version->approved_at->copy()->addMonths(6)->format('Y-m-d'));
});
