<?php

use App\Models\User;
use App\Models\Department;
use App\Models\MeasurementAsset;
use Carbon\Carbon;

beforeEach(function () {
    $this->user = User::factory()->create();
    $this->department = Department::create([
        'code' => 'QC',
        'name' => 'Quality Control'
    ]);
});

test('guest is redirected to login for measurement assets', function () {
    $this->get(route('measurement-assets.index'))->assertRedirect('/login');
    $this->get(route('measurement-assets.create'))->assertRedirect('/login');
    $this->post(route('measurement-assets.store'), [])->assertRedirect('/login');
    $this->get(route('measurement-assets.show', 1))->assertRedirect('/login');
    $this->get(route('measurement-assets.edit', 1))->assertRedirect('/login');
    $this->put(route('measurement-assets.update', 1), [])->assertRedirect('/login');
    $this->delete(route('measurement-assets.destroy', 1))->assertRedirect('/login');
});

test('authenticated user can view index page with default Active filter', function () {
    // Create an active asset
    $activeAsset = MeasurementAsset::create([
        'asset_code' => 'EQ-ACT-01',
        'equipment_name' => 'Active Caliper',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'department_id' => $this->department->id,
        'owner_id' => $this->user->id,
        'calibration_interval_months' => 12,
        'last_calibration_date' => '2026-01-01',
        'next_calibration_date' => '2027-01-01',
        'status' => 'Active',
    ]);

    // Create an inactive asset
    $inactiveAsset = MeasurementAsset::create([
        'asset_code' => 'EQ-INA-02',
        'equipment_name' => 'Inactive Gauge',
        'equipment_category' => 'Pressure',
        'equipment_type' => 'Working Equipment',
        'department_id' => $this->department->id,
        'owner_id' => $this->user->id,
        'calibration_interval_months' => 12,
        'status' => 'Inactive',
    ]);

    $response = $this->actingAs($this->user)->get(route('measurement-assets.index'));

    $response->assertStatus(200);
    $response->assertSee('Active Caliper');
    $response->assertDontSee('Inactive Gauge'); // Because default filter is status=Active
});

test('authenticated user can filter index page by status or department', function () {
    $activeAsset = MeasurementAsset::create([
        'asset_code' => 'EQ-ACT-01',
        'equipment_name' => 'Active Caliper',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'department_id' => $this->department->id,
        'owner_id' => $this->user->id,
        'calibration_interval_months' => 12,
        'status' => 'Active',
    ]);

    $inactiveAsset = MeasurementAsset::create([
        'asset_code' => 'EQ-INA-02',
        'equipment_name' => 'Inactive Gauge',
        'equipment_category' => 'Pressure',
        'equipment_type' => 'Working Equipment',
        'department_id' => $this->department->id,
        'owner_id' => $this->user->id,
        'calibration_interval_months' => 12,
        'status' => 'Inactive',
    ]);

    // Filter status = All
    $responseAll = $this->actingAs($this->user)->get(route('measurement-assets.index', ['status' => 'All']));
    $responseAll->assertSee('Active Caliper');
    $responseAll->assertSee('Inactive Gauge');

    // Filter status = Inactive
    $responseInactive = $this->actingAs($this->user)->get(route('measurement-assets.index', ['status' => 'Inactive']));
    $responseInactive->assertDontSee('Active Caliper');
    $responseInactive->assertSee('Inactive Gauge');
});

test('authenticated user can search by asset code or equipment name', function () {
    MeasurementAsset::create([
        'asset_code' => 'EQ-SEARCH-01',
        'equipment_name' => 'Target Caliper',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'status' => 'Active',
    ]);

    MeasurementAsset::create([
        'asset_code' => 'EQ-OTHER-02',
        'equipment_name' => 'Other Micrometer',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'status' => 'Active',
    ]);

    // Search by code
    $responseCode = $this->actingAs($this->user)->get(route('measurement-assets.index', ['search' => 'EQ-SEARCH']));
    $responseCode->assertSee('Target Caliper');
    $responseCode->assertDontSee('Other Micrometer');

    // Search by name
    $responseName = $this->actingAs($this->user)->get(route('measurement-assets.index', ['search' => 'Micrometer']));
    $responseName->assertDontSee('Target Caliper');
    $responseName->assertSee('Other Micrometer');
});

test('index sorting defaults to next_calibration_date ASC with nulls last', function () {
    $cal1 = MeasurementAsset::create([
        'asset_code' => 'EQ-01',
        'equipment_name' => 'Caliper 1',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'next_calibration_date' => '2026-08-01',
        'status' => 'Active',
    ]);

    $cal2 = MeasurementAsset::create([
        'asset_code' => 'EQ-02',
        'equipment_name' => 'Caliper 2',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'next_calibration_date' => '2026-07-15',
        'status' => 'Active',
    ]);

    $cal3 = MeasurementAsset::create([
        'asset_code' => 'EQ-03',
        'equipment_name' => 'Caliper 3',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'next_calibration_date' => null,
        'status' => 'Active',
    ]);

    $response = $this->actingAs($this->user)->get(route('measurement-assets.index'));
    
    // We expect Caliper 2 (July 15) then Caliper 1 (August 1) then Caliper 3 (Null)
    $response->assertSeeInOrder([
        'EQ-02',
        'EQ-01',
        'EQ-03'
    ]);
});

test('authenticated user can view create form', function () {
    $response = $this->actingAs($this->user)->get(route('measurement-assets.create'));
    $response->assertStatus(200);
    $response->assertSee('Form Tambah Alat Ukur');
});

test('authenticated user can store a new asset', function () {
    $payload = [
        'asset_code' => 'EQ-NEW-99',
        'equipment_name' => 'Super Thermometer',
        'equipment_category' => 'Temperature',
        'equipment_type' => 'Reference Standard',
        'department_id' => $this->department->id,
        'owner_id' => $this->user->id,
        'location' => 'Zone B',
        'provider' => 'KAN Lab',
        'calibration_method' => 'External Calibration',
        'calibration_interval_months' => 6,
        'last_calibration_date' => '2026-06-01',
        'next_calibration_date' => '2026-12-01',
        'certificate_number' => 'CERT-9988',
        'status' => 'Active',
        'remarks' => 'Handle with care'
    ];

    $response = $this->actingAs($this->user)->post(route('measurement-assets.store'), $payload);

    $response->assertRedirect(route('measurement-assets.index'));
    $this->assertDatabaseHas('measurement_assets', [
        'asset_code' => 'EQ-NEW-99',
        'equipment_name' => 'Super Thermometer',
        'status' => 'Active',
    ]);
});

test('authenticated user can view asset detail page', function () {
    $asset = MeasurementAsset::create([
        'asset_code' => 'EQ-DET-01',
        'equipment_name' => 'Detail Gauge',
        'equipment_category' => 'Pressure',
        'equipment_type' => 'Master Reference',
        'department_id' => $this->department->id,
        'owner_id' => $this->user->id,
        'calibration_interval_months' => 24,
        'status' => 'Active',
    ]);

    $response = $this->actingAs($this->user)->get(route('measurement-assets.show', $asset->id));

    $response->assertStatus(200);
    $response->assertSee('EQ-DET-01');
    $response->assertSee('Detail Gauge');
    $response->assertSee('Master Reference');
});

test('authenticated user can view edit form', function () {
    $asset = MeasurementAsset::create([
        'asset_code' => 'EQ-EDIT-01',
        'equipment_name' => 'Edit Caliper',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'calibration_interval_months' => 12,
        'status' => 'Active',
    ]);

    $response = $this->actingAs($this->user)->get(route('measurement-assets.edit', $asset->id));

    $response->assertStatus(200);
    $response->assertSee('Edit Alat Ukur: EQ-EDIT-01');
    $response->assertSee('value="Edit Caliper"', false);
});

test('authenticated user can update asset but asset_code is ignored', function () {
    $asset = MeasurementAsset::create([
        'asset_code' => 'EQ-PERM-01',
        'equipment_name' => 'Original Name',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'calibration_interval_months' => 12,
        'status' => 'Active',
    ]);

    $payload = [
        'asset_code' => 'EQ-CHANGED-02', // Try to change code
        'equipment_name' => 'Updated Name',
        'equipment_category' => 'Pressure',
        'equipment_type' => 'Working Equipment',
        'calibration_interval_months' => 6,
        'status' => 'Under Calibration',
    ];

    $response = $this->actingAs($this->user)->put(route('measurement-assets.update', $asset->id), $payload);

    $response->assertRedirect(route('measurement-assets.index'));
    
    $asset->refresh();
    
    // Name, category, and status should change, but asset_code MUST remain the original
    expect($asset->equipment_name)->toBe('Updated Name');
    expect($asset->equipment_category)->toBe('Pressure');
    expect($asset->status)->toBe('Under Calibration');
    expect($asset->asset_code)->toBe('EQ-PERM-01');
});

test('authenticated user can delete an asset', function () {
    $asset = MeasurementAsset::create([
        'asset_code' => 'EQ-DEL-01',
        'equipment_name' => 'To Delete',
        'equipment_category' => 'Dimensional',
        'equipment_type' => 'Working Equipment',
        'calibration_interval_months' => 12,
        'status' => 'Active',
    ]);

    $response = $this->actingAs($this->user)->delete(route('measurement-assets.destroy', $asset->id));

    $response->assertRedirect(route('measurement-assets.index'));
    $this->assertDatabaseMissing('measurement_assets', [
        'id' => $asset->id
    ]);
});

test('remaining days status accessors calculate correctly', function () {
    $asset = new MeasurementAsset();

    // 1. Null next date
    $asset->next_calibration_date = null;
    expect($asset->remaining_days)->toBeNull();
    expect($asset->remaining_days_status)->toBe('none');

    // 2. Overdue (yesterday)
    $asset->next_calibration_date = Carbon::yesterday()->toDateString();
    expect($asset->remaining_days)->toBe(-1);
    expect($asset->remaining_days_status)->toBe('overdue');

    // 3. Today (overdue)
    $asset->next_calibration_date = Carbon::today()->toDateString();
    expect($asset->remaining_days)->toBe(0);
    expect($asset->remaining_days_status)->toBe('overdue');

    // 4. Orange (1-30 days) e.g., tomorrow is 1 day remaining
    $asset->next_calibration_date = Carbon::tomorrow()->toDateString();
    expect($asset->remaining_days)->toBe(1);
    expect($asset->remaining_days_status)->toBe('orange');

    // 5. Yellow (31-60 days) e.g., in 40 days
    $asset->next_calibration_date = Carbon::today()->addDays(40)->toDateString();
    expect($asset->remaining_days)->toBe(40);
    expect($asset->remaining_days_status)->toBe('yellow');

    // 6. Green (>60 days) e.g., in 90 days
    $asset->next_calibration_date = Carbon::today()->addDays(90)->toDateString();
    expect($asset->remaining_days)->toBe(90);
    expect($asset->remaining_days_status)->toBe('green');
});
