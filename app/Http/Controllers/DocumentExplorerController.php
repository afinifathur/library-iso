<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Department;
use App\Services\DocumentInventoryService;
use Illuminate\Http\Request;

class DocumentExplorerController extends Controller
{
    public function __construct(
        protected DocumentInventoryService $inventoryService
    ) {}

    /**
     * Display the Master Document Inventory / Document Explorer.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $filters = $request->only([
            'search',
            'include_content',
            'department',
            'category',
            'version_status',
            'pdf_registered',
            'pdf_exists',
            'text_availability',
            'has_links',
            'per_page',
        ]);

        $docs = $this->inventoryService->getInventory($user, $filters);
        $summary = $this->inventoryService->getSummary($user);
        $canViewNoVersion = $this->inventoryService->canViewNoVersion($user);

        $departments = Department::orderBy('code')->get(['id', 'code', 'name']);
        $categories = Category::orderBy('code')->get(['id', 'code', 'name']);

        return view('documents.explorer', compact(
            'docs',
            'summary',
            'canViewNoVersion',
            'departments',
            'categories',
            'filters'
        ));
    }
}
