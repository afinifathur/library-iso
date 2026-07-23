<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\Document;
use App\Models\DocumentVersion;
use Spatie\Permission\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    // Set up database roles
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'mr']);
    Role::firstOrCreate(['name' => 'director']);
    Role::firstOrCreate(['name' => 'kabag']);
    Role::firstOrCreate(['name' => 'auditor']);
    Role::firstOrCreate(['name' => 'viewer']);

    // Create default department
    \App\Models\Department::create([
        'id' => 1,
        'code' => 'MR',
        'name' => 'Management Representative',
    ]);
});

test('viewer, kabag, and auditor cannot access approval queue', function () {
    $viewer = User::factory()->create();
    $viewer->assignRole('viewer');

    $response = $this->actingAs($viewer)->get(route('approval.index'));
    $response->assertStatus(403);

    $kabag = User::factory()->create();
    $kabag->assignRole('kabag');

    $response = $this->actingAs($kabag)->get(route('approval.index'));
    $response->assertStatus(403);

    $auditor = User::factory()->create();
    $auditor->assignRole('auditor');

    $response = $this->actingAs($auditor)->get(route('approval.index'));
    $response->assertStatus(403);
});

test('mr role can only view mr stage in approval queue', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $versionMR = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-mr-label-test',
        'status' => 'submitted',
        'approval_stage' => 'MR',
    ]);

    $versionDir = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-dir-label-test',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
    ]);

    $mr = User::factory()->create();
    $mr->assignRole('mr');

    $response = $this->actingAs($mr)->get(route('approval.index'));
    $response->assertStatus(200);

    // Verify it sees MR stage but not DIRECTOR stage
    $response->assertSee('v-mr-label-test');
    $response->assertDontSee('v-dir-label-test');
});

test('director role can only view director stage in approval queue', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $versionMR = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-mr-label-test',
        'status' => 'submitted',
        'approval_stage' => 'MR',
    ]);

    $versionDir = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-dir-label-test',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
    ]);

    $director = User::factory()->create();
    $director->assignRole('director');

    $response = $this->actingAs($director)->get(route('approval.index'));
    $response->assertStatus(200);

    // Verify it sees DIRECTOR stage but not MR stage
    $response->assertSee('v-dir-label-test');
    $response->assertDontSee('v-mr-label-test');
});

test('admin role can view both stages in approval queue', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $versionMR = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-mr-label-test',
        'status' => 'submitted',
        'approval_stage' => 'MR',
    ]);

    $versionDir = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-dir-label-test',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    $response = $this->actingAs($admin)->get(route('approval.index'));
    $response->assertStatus(200);

    // Verify it sees both MR stage and DIRECTOR stage
    $response->assertSee('v-mr-label-test');
    $response->assertSee('v-dir-label-test');
});

test('mr role cannot approve director stage and director role cannot approve mr stage', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $versionMR = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-mr-label-test',
        'status' => 'submitted',
        'approval_stage' => 'MR',
    ]);

    $versionDir = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-dir-label-test',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
    ]);

    $mr = User::factory()->create();
    $mr->assignRole('mr');

    $director = User::factory()->create();
    $director->assignRole('director');

    // MR tries to approve DIRECTOR stage -> must be forbidden and redirected back
    $response = $this->actingAs($mr)->post(route('approval.approve', $versionDir->id));
    $response->assertStatus(302);
    $response->assertSessionHas('error', 'Anda tidak memiliki wewenang untuk menyetujui dokumen pada tahap ini.');

    // Director tries to approve MR stage -> must be forbidden and redirected back
    $response = $this->actingAs($director)->post(route('approval.approve', $versionMR->id));
    $response->assertStatus(302);
    $response->assertSessionHas('error', 'Anda tidak memiliki wewenang untuk menyetujui dokumen pada tahap ini.');
});

test('admin role can approve any stage', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $versionMR = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-mr-label-test',
        'status' => 'submitted',
        'approval_stage' => 'MR',
    ]);

    $admin = User::factory()->create();
    $admin->assignRole('admin');

    // Admin approves MR stage -> forwards to DIRECTOR stage
    $response = $this->actingAs($admin)->post(route('approval.approve', $versionMR->id));
    $response->assertStatus(302);
    $versionMR->refresh();
    expect($versionMR->approval_stage)->toBe('DIRECTOR');
});

test('director can approve director stage and finalize', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $creatorUser = User::factory()->create();

    $versionDir = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-dir-label-test',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
        'created_by' => $creatorUser->id,
    ]);

    $director = User::factory()->create();
    $director->assignRole('director');

    $response = $this->actingAs($director)->post(route('approval.approve', $versionDir->id));
    
    // Check if there is an error in session
    if (session('error')) {
        dd(session('error'));
    }

    $response->assertStatus(302);
    $versionDir->refresh();
    expect($versionDir->status)->toBe('approved');
    expect($versionDir->approval_stage)->toBe('DONE');
});

test('mr user is permitted to self-approve version created by themselves and a correct audit log is recorded', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $mr = User::factory()->create();
    $mr->assignRole('mr');

    $versionMR = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-mr-self-test',
        'status' => 'submitted',
        'approval_stage' => 'MR',
        'created_by' => $mr->id,
    ]);

    // MR approves their own submitted version
    $response = $this->actingAs($mr)->post(route('approval.approve', $versionMR->id));
    $response->assertStatus(302);

    $versionMR->refresh();
    expect($versionMR->approval_stage)->toBe('DIRECTOR');

    // Verify approval log note is 'Approved by MR (Self)'
    $log = \DB::table('approval_logs')
        ->where('document_version_id', $versionMR->id)
        ->where('user_id', $mr->id)
        ->first();

    expect($log)->not->toBeNull();
    expect($log->note)->toBe('Approved by MR (Self)');
    expect($log->role)->toBe('mr');
    expect($log->action)->toBe('approve');
});

test('director user is still blocked from self-approving version created by themselves', function () {
    $doc = Document::create([
        'doc_code' => 'DP-MR-01',
        'title' => 'Doc 1',
        'department_id' => 1,
    ]);

    $director = User::factory()->create();
    $director->assignRole('director');

    $versionDir = DocumentVersion::create([
        'document_id' => $doc->id,
        'version_label' => 'v-dir-self-test',
        'status' => 'submitted',
        'approval_stage' => 'DIRECTOR',
        'created_by' => $director->id,
    ]);

    // Director tries to approve their own submitted version -> must be blocked
    $response = $this->actingAs($director)->post(route('approval.approve', $versionDir->id));
    $response->assertStatus(302);
    $response->assertSessionHas('error', 'Self-approval is prohibited for Director reviews.');

    $versionDir->refresh();
    expect($versionDir->status)->toBe('submitted'); // remains unchanged
});

