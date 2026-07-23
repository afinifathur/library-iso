<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\MeasurementAsset;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Request;
use Carbon\Carbon;

class MeasurementAssetController extends Controller
{
    /**
     * Display a listing of the measurement assets.
     */
    public function index(Request $request)
    {
        $query = MeasurementAsset::with(['department', 'owner']);

        // 1. Default Filter: Show Active equipment only if no status filter is provided
        $statusFilter = $request->input('status', 'Active');
        if ($statusFilter !== 'All') {
            $query->where('status', $statusFilter);
        }

        // 2. Department Filter
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->input('department_id'));
        }

        // 3. Search Filter (Asset Code or Equipment Name)
        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('asset_code', 'like', "%{$search}%")
                  ->orWhere('equipment_name', 'like', "%{$search}%");
            });
        }

        // 4. Default Sorting: next_calibration_date ASC
        // Null values should preferably be at the end, so let's sort nulls last
        $assets = $query->orderByRaw('next_calibration_date IS NULL, next_calibration_date ASC')
                        ->paginate(15);

        // 5. Global KPI statistics calculations (independent of status/search filters)
        $todayStr = Carbon::today()->toDateString();
        $dueSoonStr = Carbon::today()->addDays(30)->toDateString();

        $totalCount = MeasurementAsset::count();
        
        $overdueCount = MeasurementAsset::whereIn('status', ['Active', 'Under Calibration'])
            ->whereNotNull('next_calibration_date')
            ->where('next_calibration_date', '<=', $todayStr)
            ->count();

        $dueSoonCount = MeasurementAsset::whereIn('status', ['Active', 'Under Calibration'])
            ->whereNotNull('next_calibration_date')
            ->whereBetween('next_calibration_date', [
                Carbon::today()->addDay()->toDateString(), 
                $dueSoonStr
            ])
            ->count();

        $underCalibrationCount = MeasurementAsset::where('status', 'Under Calibration')->count();

        // Fetch lists for filter dropdowns
        $departments = Department::orderBy('code')->get();

        return view('measurement-assets.index', compact(
            'assets',
            'departments',
            'statusFilter',
            'totalCount',
            'overdueCount',
            'dueSoonCount',
            'underCalibrationCount'
        ));
    }

    /**
     * Show the form for creating a new measurement asset.
     */
    public function create()
    {
        $departments = Department::orderBy('code')->get();
        $users = User::orderBy('name')->get();

        $categories = ['Dimensional', 'Pressure', 'Temperature', 'Mass', 'Chemical', 'Viscosity', 'Electrical', 'Hardness', 'Other'];
        $types = ['Master Reference', 'Working Equipment', 'Reference Standard', 'Inspection Equipment'];
        $methods = ['External Calibration', 'Internal Verification', 'Reference Comparison', 'Functional Check', 'Visual Inspection'];
        $statuses = ['Active', 'Under Calibration', 'Inactive', 'Retired'];

        return view('measurement-assets.create', compact('departments', 'users', 'categories', 'types', 'methods', 'statuses'));
    }

    /**
     * Store a newly created measurement asset in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'asset_code' => 'required|string|unique:measurement_assets,asset_code',
            'equipment_name' => 'required|string|max:255',
            'equipment_category' => 'required|string|in:Dimensional,Pressure,Temperature,Mass,Chemical,Viscosity,Electrical,Hardness,Other',
            'equipment_type' => 'required|string|in:Master Reference,Working Equipment,Reference Standard,Inspection Equipment',
            'department_id' => 'nullable|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'location' => 'nullable|string|max:255',
            'provider' => 'nullable|string|max:255',
            'calibration_method' => 'nullable|string|in:External Calibration,Internal Verification,Reference Comparison,Functional Check,Visual Inspection',
            'calibration_interval_months' => 'required|integer|min:1',
            'last_calibration_date' => 'nullable|date',
            'next_calibration_date' => 'nullable|date',
            'certificate_number' => 'nullable|string|max:255',
            'status' => 'required|string|in:Active,Under Calibration,Inactive,Retired',
            'remarks' => 'nullable|string',
        ]);

        MeasurementAsset::create($validated);

        return redirect()
            ->route('measurement-assets.index')
            ->with('success', 'Aset pengukuran berhasil ditambahkan.');
    }

    /**
     * Display the specified measurement asset.
     */
    public function show($id)
    {
        $asset = MeasurementAsset::with(['department', 'owner'])->findOrFail($id);

        return view('measurement-assets.show', compact('asset'));
    }

    /**
     * Show the form for editing the specified measurement asset.
     */
    public function edit($id)
    {
        $asset = MeasurementAsset::findOrFail($id);
        $departments = Department::orderBy('code')->get();
        $users = User::orderBy('name')->get();

        $categories = ['Dimensional', 'Pressure', 'Temperature', 'Mass', 'Chemical', 'Viscosity', 'Electrical', 'Hardness', 'Other'];
        $types = ['Master Reference', 'Working Equipment', 'Reference Standard', 'Inspection Equipment'];
        $methods = ['External Calibration', 'Internal Verification', 'Reference Comparison', 'Functional Check', 'Visual Inspection'];
        $statuses = ['Active', 'Under Calibration', 'Inactive', 'Retired'];

        return view('measurement-assets.edit', compact('asset', 'departments', 'users', 'categories', 'types', 'methods', 'statuses'));
    }

    /**
     * Update the specified measurement asset in storage.
     */
    public function update(Request $request, $id)
    {
        $asset = MeasurementAsset::findOrFail($id);

        $validated = $request->validate([
            'equipment_name' => 'required|string|max:255',
            'equipment_category' => 'required|string|in:Dimensional,Pressure,Temperature,Mass,Chemical,Viscosity,Electrical,Hardness,Other',
            'equipment_type' => 'required|string|in:Master Reference,Working Equipment,Reference Standard,Inspection Equipment',
            'department_id' => 'nullable|exists:departments,id',
            'owner_id' => 'nullable|exists:users,id',
            'location' => 'nullable|string|max:255',
            'provider' => 'nullable|string|max:255',
            'calibration_method' => 'nullable|string|in:External Calibration,Internal Verification,Reference Comparison,Functional Check,Visual Inspection',
            'calibration_interval_months' => 'required|integer|min:1',
            'last_calibration_date' => 'nullable|date',
            'next_calibration_date' => 'nullable|date',
            'certificate_number' => 'nullable|string|max:255',
            'status' => 'required|string|in:Active,Under Calibration,Inactive,Retired',
            'remarks' => 'nullable|string',
        ]);

        // asset_code is read-only after creation, so we explicitly do not update it.
        $asset->update($validated);

        return redirect()
            ->route('measurement-assets.index')
            ->with('success', 'Aset pengukuran berhasil diperbarui.');
    }

    /**
     * Remove the specified measurement asset from storage.
     */
    public function destroy($id)
    {
        $asset = MeasurementAsset::findOrFail($id);
        $asset->delete();

        return redirect()
            ->route('measurement-assets.index')
            ->with('success', 'Aset pengukuran berhasil dihapus.');
    }
}
