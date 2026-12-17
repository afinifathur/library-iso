<?php

namespace App\Http\Controllers;

use App\Enums\DocumentSemanticRole;
use App\Models\Category;
use App\Models\Department;
use App\Models\Document;
use App\Services\DocumentGraphService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DocumentGraphController extends Controller
{
    public function __construct(
        protected DocumentGraphService $graphService
    ) {}

    /**
     * Render the Graph View shell page (Cytoscape.js UI will be added in Phase 5E.2).
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $canViewProposals = $this->graphService->canViewProposals($user);

        $departments = Department::orderBy('code')->get(['id', 'code', 'name']);
        $categories = Category::orderBy('code')->get(['id', 'code', 'name']);
        $semanticRoles = DocumentSemanticRole::options();

        return view('documents.graph', compact(
            'departments',
            'categories',
            'canViewProposals',
            'semanticRoles'
        ));
    }

    /**
     * Return JSON graph payload { meta, nodes, edges }.
     */
    public function data(Request $request): JsonResponse
    {
        $filters = $request->only([
            'search',
            'department',
            'category',
            'relation_type',
            'semantic_role',
            'hierarchy_only',
            'show_official',
            'show_pending',
            'include_isolated',
            'focus_id',
            'depth',
            'direction',
        ]);

        return response()->json(
            $this->graphService->getGraphData($request->user(), $filters)
        );
    }

    /**
     * Return concise detail for a single document node.
     */
    public function node(Request $request, Document $document): JsonResponse
    {
        try {
            return response()->json(
                $this->graphService->getNodeDetail($document, $request->user())
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }
    }

    /**
     * Return detail for a single official or proposal edge.
     */
    public function edge(Request $request, string $kind, int $id): JsonResponse
    {
        if (!in_array($kind, ['official', 'proposal'], true)) {
            abort(404);
        }

        try {
            return response()->json(
                $this->graphService->getEdgeDetail($kind, $id, $request->user())
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }
    }
}
