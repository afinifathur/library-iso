<?php

use App\Models\User;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    Role::firstOrCreate(['name' => 'admin']);
    Role::firstOrCreate(['name' => 'mr']);
    Role::firstOrCreate(['name' => 'viewer']);
});

test('unauthenticated users are redirected to login from dashboard', function () {
    $response = $this->get('/dashboard');
    $response->assertRedirect('/login');
});

test('authenticated users with mr role can view dashboard', function () {
    $mr = User::factory()->create();
    $mr->assignRole('mr');

    $response = $this->actingAs($mr)->get('/dashboard');
    $response->assertStatus(200);
    $response->assertViewHas([
        'draftCount',
        'waitingMrCount',
        'waitingDirectorCount',
        'approvedCount',
        'rejectedCount',
        'reviewDue30',
        'weeks',
        'draftSeries',
        'mrSeries',
        'dirSeries',
        'approvedSeries',
        'categoryCounts',
        'totalDocCount',
        'overdueReview',
        'expiredDocuments',
        'previewToday',
        'downloadToday',
        'controlledCopyToday',
        'masterDownloadToday',
        'pendingMrCount',
        'pendingDirectorCount',
        'approvedToday',
        'rejectedToday',
        'recentActivity',
        'activeUsers',
        'documentsAccessed',
        'auditTrailEvents'
    ]);
});
