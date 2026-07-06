<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Document;
use App\Models\DocumentVersion;
use App\Models\Department;
use App\Models\DocumentDistributionLog;
use App\Models\AuditLog;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Show Executive QMS Dashboard.
     */
    public function index(Request $request)
    {
        $now = Carbon::now();

        // 1. Executive Summary Cards (6 Cards)
        $draftCount           = DocumentVersion::where('status', 'draft')->count();
        $waitingMrCount       = DocumentVersion::where('status', 'submitted')->where('approval_stage', 'MR')->count();
        $waitingDirectorCount = DocumentVersion::where('status', 'submitted')->where('approval_stage', 'DIRECTOR')->count();
        $approvedCount        = DocumentVersion::whereIn('status', ['approved', 'published'])->count();
        $rejectedCount        = DocumentVersion::where('status', 'rejected')->count();
        $reviewDue30          = Document::whereBetween('next_review_date', [$now, $now->copy()->addDays(30)])->count();

        // 2. Weekly Approval Activity Stacked Bar Chart (Last 12 weeks)
        $weeks = [];
        $draftSeries = [];
        $mrSeries = [];
        $dirSeries = [];
        $approvedSeries = [];

        $startLimit = $now->copy()->startOfWeek()->subWeeks(11)->startOfDay();
        $endLimit = $now->copy()->endOfWeek()->endOfDay();

        $versions = DocumentVersion::whereBetween('created_at', [$startLimit, $endLimit])
            ->get(['status', 'approval_stage', 'created_at']);

        for ($i = 11; $i >= 0; $i--) {
            $start = $now->copy()->startOfWeek()->subWeeks($i)->startOfDay();
            $end   = $start->copy()->endOfWeek()->endOfDay();
            $weeks[] = $start->format('d M');

            $inWeek = $versions->filter(function ($v) use ($start, $end) {
                return $v->created_at >= $start && $v->created_at <= $end;
            });

            $draftSeries[] = $inWeek->filter(function ($v) {
                return in_array($v->status, ['draft', 'rejected']);
            })->count();

            $mrSeries[] = $inWeek->filter(function ($v) {
                return $v->status === 'submitted' && $v->approval_stage === 'MR';
            })->count();

            $dirSeries[] = $inWeek->filter(function ($v) {
                return $v->status === 'submitted' && $v->approval_stage === 'DIRECTOR';
            })->count();

            $approvedSeries[] = $inWeek->filter(function ($v) {
                return in_array($v->status, ['approved', 'published']);
            })->count();
        }

        // 3. Document Category Distribution Donut Chart
        $categoryCounts = Document::join('categories', 'documents.category_id', '=', 'categories.id')
            ->groupBy('categories.code')
            ->select('categories.code', DB::raw('count(*) as count'))
            ->pluck('count', 'code')
            ->toArray();
        $totalDocCount = array_sum($categoryCounts);

        // 4. Insight Row Cards
        // Card A: Compliance Health
        $overdueReview    = Document::where('next_review_date', '<', $now)->count();
        $expiredDocuments = DocumentVersion::where('status', 'expired')->count();

        // Card B: Distribution Today
        $previewToday        = DocumentDistributionLog::where('action', 'preview_pdf')->whereDate('created_at', Carbon::today())->count();
        $downloadToday       = DocumentDistributionLog::where('action', 'download_pdf')->whereDate('created_at', Carbon::today())->count();
        $controlledCopyToday = DocumentDistributionLog::whereDate('created_at', Carbon::today())->count();
        $masterDownloadToday = AuditLog::where('event', 'download_master')->whereDate('created_at', Carbon::today())->count();

        // Card C: Approval Performance (Lightweight counters)
        $pendingMrCount       = $waitingMrCount;
        $pendingDirectorCount = $waitingDirectorCount;
        $approvedToday        = DocumentVersion::whereIn('status', ['approved', 'published'])->whereDate('approved_at', Carbon::today())->count();
        $rejectedToday        = DocumentVersion::where('status', 'rejected')->whereDate('rejected_at', Carbon::today())->count();

        // 5. Recent Activity (Latest 10)
        $recentActivity = DocumentVersion::with(['document', 'creator'])
            ->orderByDesc('created_at')
            ->limit(10)
            ->get();

        // 6. System Overview Card
        $activeUsers      = User::count();
        $documentsAccessed = DocumentDistributionLog::count();
        $auditTrailEvents = AuditLog::count();

        return view('dashboard.index', compact(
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
        ));
    }
}

