<!-- resources/views/dashboard/index.blade.php -->
@extends('layouts.iso')

@section('title', \App\Support\UiLocale::t('nav.dashboard', 'Dashboard'))

@section('content')
<div class="dashboard-container">
  <div class="dashboard-header" style="display:flex; justify-content:flex-end; margin-bottom:16px;">
    <div>
      <a class="btn btn-primary" href="{{ route('documents.create') }}"><span class="material-symbols-outlined" style="font-size:18px;">add</span> {{ \App\Support\UiLocale::t('dashboard.new_document', 'New Document') }}</a>
    </div>
  </div>

  <!-- 1. Executive Summary Cards (6 Cards) -->
  <div class="executive-cards">
    <!-- Card 1: Draft -->
    <div class="exec-card card-draft">
      <div class="exec-card-header">
        <span class="material-symbols-outlined icon-draft">description</span>
        <span class="exec-card-title">{{ \App\Support\UiLocale::status('draft', 'Draft') }}</span>
      </div>
      <div class="exec-card-body">
        <span class="exec-card-value">{{ number_format($draftCount) }}</span>
        <span class="exec-card-unit">{{ \App\Support\UiLocale::t('dashboard.documents_unit', 'Documents') }}</span>
      </div>
      <div class="exec-card-footer">
        <div class="progress-bar-container">
          <div class="progress-bar-fill" style="width: {{ $totalDocCount > 0 ? min(100, ($draftCount / $totalDocCount) * 100) : 0 }}%"></div>
        </div>
      </div>
    </div>
    
    <!-- Card 2: Waiting MR -->
    <div class="exec-card card-waiting-mr">
      <div class="exec-card-header">
        <span class="material-symbols-outlined icon-waiting-mr">hourglass_empty</span>
        <span class="exec-card-title">{{ \App\Support\UiLocale::t('dashboard.waiting_mr', 'Waiting MR') }}</span>
      </div>
      <div class="exec-card-body">
        <span class="exec-card-value">{{ number_format($waitingMrCount) }}</span>
        <span class="exec-card-unit">{{ \App\Support\UiLocale::t('dashboard.in_approval_unit', 'In Approval') }}</span>
      </div>
      <div class="exec-card-footer">
        <div class="progress-bar-container">
          <div class="progress-bar-fill" style="width: {{ $totalDocCount > 0 ? min(100, ($waitingMrCount / $totalDocCount) * 100) : 0 }}%"></div>
        </div>
      </div>
    </div>

    <!-- Card 3: Waiting Director -->
    <div class="exec-card card-waiting-dir">
      <div class="exec-card-header">
        <span class="material-symbols-outlined icon-waiting-dir">verified_user</span>
        <span class="exec-card-title">{{ \App\Support\UiLocale::t('dashboard.waiting_director', 'Waiting Director') }}</span>
      </div>
      <div class="exec-card-body">
        <span class="exec-card-value">{{ number_format($waitingDirectorCount) }}</span>
        <span class="exec-card-unit">{{ \App\Support\UiLocale::t('dashboard.in_approval_unit', 'In Approval') }}</span>
      </div>
      <div class="exec-card-footer">
        <div class="progress-bar-container">
          <div class="progress-bar-fill" style="width: {{ $totalDocCount > 0 ? min(100, ($waitingDirectorCount / $totalDocCount) * 100) : 0 }}%"></div>
        </div>
      </div>
    </div>

    <!-- Card 4: Approved -->
    <div class="exec-card card-approved">
      <div class="exec-card-header">
        <span class="material-symbols-outlined icon-approved">check_circle</span>
        <span class="exec-card-title">{{ \App\Support\UiLocale::status('approved', 'Approved') }}</span>
      </div>
      <div class="exec-card-body">
        <span class="exec-card-value">{{ number_format($approvedCount) }}</span>
        <span class="exec-card-unit">{{ \App\Support\UiLocale::t('dashboard.documents_unit', 'Documents') }}</span>
      </div>
      <div class="exec-card-footer">
        <div class="progress-bar-container">
          <div class="progress-bar-fill" style="width: {{ $totalDocCount > 0 ? min(100, ($approvedCount / $totalDocCount) * 100) : 0 }}%"></div>
        </div>
      </div>
    </div>

    <!-- Card 5: Rejected -->
    <div class="exec-card card-rejected">
      <div class="exec-card-header">
        <span class="material-symbols-outlined icon-rejected">cancel</span>
        <span class="exec-card-title">{{ \App\Support\UiLocale::status('rejected', 'Rejected') }}</span>
      </div>
      <div class="exec-card-body">
        <span class="exec-card-value">{{ number_format($rejectedCount) }}</span>
        <span class="exec-card-unit">{{ \App\Support\UiLocale::t('dashboard.documents_unit', 'Documents') }}</span>
      </div>
      <div class="exec-card-footer">
        <div class="progress-bar-container">
          <div class="progress-bar-fill" style="width: {{ $totalDocCount > 0 ? min(100, ($rejectedCount / $totalDocCount) * 100) : 0 }}%"></div>
        </div>
      </div>
    </div>

    <!-- Card 6: Review Due -->
    <div class="exec-card card-review-due">
      <div class="exec-card-header">
        <span class="material-symbols-outlined icon-review-due">calendar_month</span>
        <span class="exec-card-title">{{ \App\Support\UiLocale::t('dashboard.review_due', 'Review Due') }}</span>
      </div>
      <div class="exec-card-body">
        <span class="exec-card-value">{{ number_format($reviewDue30) }}</span>
        <span class="exec-card-unit">{{ \App\Support\UiLocale::t('dashboard.next_30_days', 'Next 30 Days') }}</span>
      </div>
      <div class="exec-card-footer">
        <div class="progress-bar-container">
          <div class="progress-bar-fill" style="width: {{ $totalDocCount > 0 ? min(100, ($reviewDue30 / $totalDocCount) * 100) : 0 }}%"></div>
        </div>
      </div>
    </div>
  </div>

  <!-- 2. Charts Row (2 Charts) -->
  <div class="charts-row">
    <!-- Left Panel: Approval Activity -->
    <div class="chart-container-card chart-main">
      <h3 class="chart-card-title">{{ \App\Support\UiLocale::t('dashboard.approval_activity', 'Approval Activity') }}</h3>
      <div class="chart-wrapper">
        <canvas id="approvalActivityChart"></canvas>
      </div>
    </div>

    <!-- Right Panel: Category Distribution -->
    <div class="chart-container-card chart-donut">
      <h3 class="chart-card-title">{{ \App\Support\UiLocale::t('dashboard.category_dist', 'Category Distribution') }}</h3>
      <div class="chart-wrapper donut-wrapper" style="position: relative;">
        <canvas id="categoryDonutChart"></canvas>
        <div class="donut-center-text">
          <span class="donut-center-value">{{ number_format($totalDocCount) }}</span>
          <span class="donut-center-label">{{ \App\Support\UiLocale::t('labels.total_documents', 'Total Documents') }}</span>
        </div>
      </div>
    </div>
  </div>

  <!-- 3. Insight Row (4 Cards) -->
  <div class="insight-row">
    <!-- Card A: Compliance Health -->
    <div class="insight-card">
      <h4 class="insight-card-title">{{ \App\Support\UiLocale::t('dashboard.compliance_health', 'Compliance Health') }}</h4>
      <div class="insight-list">
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.review_due_30', 'Review Due (Next 30 Days)') }}</span>
          <span class="insight-value value-blue">{{ number_format($reviewDue30) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.overdue_review', 'Overdue Review') }}</span>
          <span class="insight-value {{ $overdueReview > 0 ? 'value-red' : 'value-gray' }}">{{ number_format($overdueReview) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.expired_docs', 'Expired Documents') }}</span>
          <span class="insight-value value-gray">{{ number_format($expiredDocuments) }}</span>
        </div>
      </div>
    </div>

    <!-- Card B: Distribution Today -->
    <div class="insight-card">
      <h4 class="insight-card-title">{{ \App\Support\UiLocale::t('dashboard.dist_today', 'Distribution Today') }}</h4>
      <div class="insight-list">
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.preview', 'Preview') }}</span>
          <span class="insight-value">{{ number_format($previewToday) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.download', 'Download') }}</span>
          <span class="insight-value">{{ number_format($downloadToday) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.controlled_copies', 'Controlled Copies') }}</span>
          <span class="insight-value">{{ number_format($controlledCopyToday) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.master_downloads', 'Master Downloads') }}</span>
          <span class="insight-value">{{ number_format($masterDownloadToday) }}</span>
        </div>
      </div>
    </div>

    <!-- Card C: Approval Performance -->
    <div class="insight-card">
      <h4 class="insight-card-title">{{ \App\Support\UiLocale::t('dashboard.approval_perf', 'Approval Performance') }}</h4>
      <div class="insight-list">
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.pending_mr', 'Pending MR') }}</span>
          <span class="insight-value">{{ number_format($pendingMrCount) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.pending_director', 'Pending Director') }}</span>
          <span class="insight-value">{{ number_format($pendingDirectorCount) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.approved_today', 'Approved Today') }}</span>
          <span class="insight-value value-green">{{ number_format($approvedToday) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">{{ \App\Support\UiLocale::t('dashboard.rejected_today', 'Rejected Today') }}</span>
          <span class="insight-value value-red">{{ number_format($rejectedToday) }}</span>
        </div>
      </div>
    </div>

    <!-- Card D: Quick Actions -->
    <div class="insight-card">
      <h4 class="insight-card-title">{{ \App\Support\UiLocale::t('dashboard.quick_actions', 'Quick Actions') }}</h4>
      <div class="quick-actions-list">
        <a href="{{ route('documents.create') }}" class="btn btn-primary btn-block">
          <span class="material-symbols-outlined" style="font-size: 18px;">upload_file</span>
          {{ \App\Support\UiLocale::t('dashboard.upload_new_doc', 'Upload New Document') }}
        </a>
        <a href="{{ route('documents.index', ['status' => 'draft']) }}" class="btn btn-secondary btn-block">
          <span class="material-symbols-outlined" style="font-size: 18px;">draft</span>
          {{ \App\Support\UiLocale::t('nav.draft_container', 'Draft Container') }}
        </a>
        <a href="{{ route('approval.index') }}" class="btn btn-secondary btn-block">
          <span class="material-symbols-outlined" style="font-size: 18px;">playlist_add_check</span>
          {{ \App\Support\UiLocale::t('nav.approval_queue', 'Approval Queue') }}
        </a>
        <a href="{{ route('documents.index') }}" class="btn btn-secondary btn-block">
          <span class="material-symbols-outlined" style="font-size: 18px;">search</span>
          {{ \App\Support\UiLocale::t('dashboard.browse_docs', 'Browse Documents') }}
        </a>
      </div>
    </div>
  </div>

  <!-- 4. Bottom Row -->
  <div class="bottom-row-grid">
    <!-- Left: Recent Activity -->
    <div class="bottom-card bottom-left">
      <h3 class="bottom-card-title">{{ \App\Support\UiLocale::t('dashboard.recent_activity', 'Recent Activity') }}</h3>
      <div class="table-container">
        <table class="table">
          <thead>
            <tr>
              <th>{{ \App\Support\UiLocale::t('dashboard.date', 'Date') }}</th>
              <th>{{ \App\Support\UiLocale::t('distribution.document', 'Document') }}</th>
              <th>{{ \App\Support\UiLocale::t('recycle.version', 'Version') }}</th>
              <th>{{ \App\Support\UiLocale::t('dashboard.by', 'By') }}</th>
              <th>{{ \App\Support\UiLocale::t('labels.status', 'Status') }}</th>
            </tr>
          </thead>
          <tbody>
            @php
              $statusBadge = [
                'draft' => 'status-draft',
                'pending' => 'status-submitted',
                'submitted' => 'status-submitted',
                'approved' => 'status-approved',
                'published' => 'status-approved',
                'rejected' => 'status-rejected',
              ];
            @endphp
            @forelse($recentActivity as $rv)
              <tr>
                <td class="cell-date">{{ $rv->created_at ? $rv->created_at->format('Y-m-d H:i') : '-' }}</td>
                <td class="cell-doc">
                  @if(optional($rv->document)->id)
                    <a href="{{ route('documents.show', $rv->document->id) }}" class="doc-link">
                      {{ $rv->document->doc_code ?? '-' }} — {{ \Illuminate\Support\Str::limit($rv->document->title ?? '-', 50) }}
                    </a>
                  @else
                    -
                  @endif
                </td>
                <td class="cell-version">{{ $rv->version_label ?? '-' }}</td>
                <td class="cell-by">{{ optional($rv->creator)->name ?? ($rv->created_by ?? '—') }}</td>
                <td class="cell-status">
                  @php $s = strtolower($rv->status ?? 'other'); @endphp
                  <span class="status-badge {{ $statusBadge[$s] ?? '' }}">
                    {{ $rv->status === 'submitted' ? 'Pending Review' : ($rv->status === 'approved' ? 'Active' : ucfirst($rv->status ?? 'Other')) }}
                  </span>
                </td>
              </tr>
            @empty
              <tr>
                <td colspan="5" class="empty-state">No recent activity</td>
              </tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </div>

    <!-- Right: System Overview -->
    <div class="bottom-card bottom-right">
      <h3 class="bottom-card-title">System Overview</h3>
      <div class="insight-list">
        <div class="insight-item">
          <span class="insight-label">Active Users</span>
          <span class="insight-value">{{ number_format($activeUsers) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">Documents Accessed</span>
          <span class="insight-value">{{ number_format($documentsAccessed) }}</span>
        </div>
        <div class="insight-item">
          <span class="insight-label">Audit Trail Events</span>
          <span class="insight-value">{{ number_format($auditTrailEvents) }}</span>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Inline CSS for styling -->
<style>
:root {
  --brand-blue: #0ea5ff;
  --muted: #6b7280;
  --panel-border: #eef3f8;
}
.dashboard-container { width: 100%; max-width: none; margin: 0; padding: 0; box-sizing: border-box; min-width: 0; }
.executive-cards > *, .charts-grid > *, .bottom-row-grid > *, .kpi-grid > * { min-width: 0; max-width: 100%; box-sizing: border-box; }
.dashboard-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px; }
.dashboard-header h1 { margin: 0; font-size: 20px; }

/* Executive Cards Styling */
.executive-cards {
  display: grid;
  grid-template-columns: repeat(6, 1fr);
  gap: 16px;
  margin-bottom: 24px;
}
@media (max-width: 1200px) {
  .executive-cards {
    grid-template-columns: repeat(3, 1fr);
  }
}
@media (max-width: 768px) {
  .executive-cards {
    grid-template-columns: repeat(2, 1fr);
  }
}
@media (max-width: 480px) {
  .executive-cards {
    grid-template-columns: 1fr;
  }
}

.exec-card {
  background: #ffffff;
  border: 1px solid #f1f5f9;
  border-radius: 12px;
  padding: 16px;
  box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
  display: flex;
  flex-direction: column;
  justify-content: space-between;
  position: relative;
  overflow: hidden;
  transition: all 0.2s ease;
  min-height: 106px;
}
.exec-card:hover {
  transform: translateY(-1px);
  box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
}
.exec-card-header {
  display: flex;
  align-items: center;
  gap: 8px;
  margin-bottom: 12px;
}
.exec-card-title {
  font-size: 11px;
  font-weight: 600;
  color: #475569;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
.exec-card-body {
  display: flex;
  align-items: baseline;
  gap: 6px;
  margin-bottom: 8px;
}
.exec-card-value {
  font-size: 28px;
  font-weight: 700;
  line-height: 1;
  color: #1e293b;
}
.exec-card-unit {
  font-size: 11px;
  color: #64748b;
}
.exec-card-footer {
  width: 100%;
}
.progress-bar-container {
  height: 4px;
  background: #f1f5f9;
  border-radius: 2px;
  overflow: hidden;
  width: 100%;
}
.progress-bar-fill {
  height: 100%;
  border-radius: 2px;
  transition: width 0.4s ease;
}

/* Card-specific pastels */
.card-draft { background: #f8fafc; border-color: #e2e8f0; }
.card-draft .icon-draft { color: #64748b; }
.card-draft .progress-bar-fill { background: #94a3b8; }

.card-waiting-mr { background: #fffbeb; border-color: #fef3c7; }
.card-waiting-mr .icon-waiting-mr { color: #d97706; }
.card-waiting-mr .progress-bar-fill { background: #fbbf24; }

.card-waiting-dir { background: #fff7ed; border-color: #ffedd5; }
.card-waiting-dir .icon-waiting-dir { color: #ea580c; }
.card-waiting-dir .progress-bar-fill { background: #f97316; }

.card-approved { background: #f0fdf4; border-color: #dcfce7; }
.card-approved .icon-approved { color: #16a34a; }
.card-approved .progress-bar-fill { background: #4ade80; }

.card-rejected { background: #fef2f2; border-color: #fee2e2; }
.card-rejected .icon-rejected { color: #dc2626; }
.card-rejected .progress-bar-fill { background: #f87171; }

.card-review-due { background: #eff6ff; border-color: #dbeafe; }
.card-review-due .icon-review-due { color: #2563eb; }
.card-review-due .progress-bar-fill { background: #60a5fa; }

/* Charts Layout */
.charts-row {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 20px;
  margin-bottom: 24px;
}
@media (max-width: 992px) {
  .charts-row {
    grid-template-columns: 1fr;
  }
}
.chart-container-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.chart-card-title {
  font-size: 14px;
  font-weight: 600;
  color: #1e293b;
  margin-top: 0;
  margin-bottom: 16px;
}
.chart-wrapper {
  height: 280px;
  position: relative;
}
.donut-wrapper {
  display: flex;
  justify-content: center;
  align-items: center;
}
.donut-center-text {
  position: absolute;
  top: 50%;
  left: 50%;
  transform: translate(-50%, -50%);
  text-align: center;
  pointer-events: none;
  display: flex;
  flex-direction: column;
  justify-content: center;
}
.donut-center-value {
  font-size: 24px;
  font-weight: 700;
  color: #1e293b;
  line-height: 1;
}
.donut-center-label {
  font-size: 10px;
  color: #64748b;
  margin-top: 4px;
  text-transform: uppercase;
  letter-spacing: 0.05em;
}

/* Insight Row Layout */
.insight-row {
  display: grid;
  grid-template-columns: repeat(4, 1fr);
  gap: 20px;
  margin-bottom: 24px;
}
@media (max-width: 1200px) {
  .insight-row {
    grid-template-columns: repeat(2, 1fr);
  }
}
@media (max-width: 600px) {
  .insight-row {
    grid-template-columns: 1fr;
  }
}
.insight-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 18px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
  display: flex;
  flex-direction: column;
  justify-content: flex-start;
  min-height: 210px;
}
.insight-card-title {
  font-size: 13px;
  font-weight: 600;
  color: #475569;
  margin-top: 0;
  margin-bottom: 14px;
  text-transform: uppercase;
  letter-spacing: 0.03em;
}
.insight-list {
  display: flex;
  flex-direction: column;
  gap: 10px;
}
.insight-item {
  display: flex;
  justify-content: space-between;
  align-items: center;
  font-size: 13px;
  border-bottom: 1px dashed #f1f5f9;
  padding-bottom: 8px;
}
.insight-item:last-child {
  border-bottom: none;
  padding-bottom: 0;
}
.insight-label {
  color: #64748b;
}
.insight-value {
  font-weight: 600;
  color: #1e293b;
}
.value-blue { color: #2563eb; }
.value-red { color: #dc2626; }
.value-green { color: #16a34a; }
.value-gray { color: #64748b; }

.quick-actions-list {
  display: flex;
  flex-direction: column;
  gap: 8px;
}
.btn-block {
  width: 100%;
  justify-content: flex-start !important;
}

/* Bottom Row Layout */
.bottom-row-grid {
  display: grid;
  grid-template-columns: 2fr 1fr;
  gap: 20px;
}
@media (max-width: 992px) {
  .bottom-row-grid {
    grid-template-columns: 1fr;
  }
}
.bottom-card {
  background: #ffffff;
  border: 1px solid #e2e8f0;
  border-radius: 12px;
  padding: 20px;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
}
.bottom-card-title {
  font-size: 14px;
  font-weight: 600;
  color: #1e293b;
  margin-top: 0;
  margin-bottom: 16px;
}
.table-container {
  width: 100%;
  max-width: 100%;
  overflow-x: auto;
  -webkit-overflow-scrolling: touch;
}
.table { width: 100%; border-collapse: collapse; }
.table th, .table td { padding: 8px 10px; border-bottom: 1px solid #f1f5f9; text-align: left; font-size: 13px; }
.table th { color: #475569; font-weight: 600; background: transparent; }

.doc-link {
  color: #004ac6;
  text-decoration: none;
  font-weight: 500;
}
.doc-link:hover {
  text-decoration: underline;
}
.cell-date {
  color: #64748b;
  font-size: 12px;
  white-space: nowrap;
}
.cell-doc {
  max-width: 250px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
.cell-version {
  font-weight: 600;
  color: #475569;
}
.cell-by {
  color: #475569;
}
.cell-status {
  white-space: nowrap;
}
.empty-state {
  text-align: center;
  color: #64748b;
  padding: 20px !important;
}
</style>

@push('scripts')
  <!-- Chart.js (LOCAL) -->
  <script src="{{ asset('vendor/chartjs/chart.umd.min.js') }}"></script>

  <script>
  document.addEventListener('DOMContentLoaded', function(){
    // 1. Approval Activity Stacked Bar Chart
    const approvalCtx = document.getElementById('approvalActivityChart');
    if (approvalCtx && typeof Chart !== 'undefined') {
      new Chart(approvalCtx, {
        type: 'bar',
        data: {
          labels: @json($weeks),
          datasets: [
            {
              label: 'Draft',
              data: @json($draftSeries),
              backgroundColor: '#94a3b8',
              borderRadius: 4
            },
            {
              label: 'Waiting MR',
              data: @json($mrSeries),
              backgroundColor: '#fbbf24',
              borderRadius: 4
            },
            {
              label: 'Waiting Director',
              data: @json($dirSeries),
              backgroundColor: '#f97316',
              borderRadius: 4
            },
            {
              label: 'Approved',
              data: @json($approvedSeries),
              backgroundColor: '#4ade80',
              borderRadius: 4
            }
          ]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'top',
              labels: { boxWidth: 10, font: { size: 11 }, color: '#64748b' }
            }
          },
          scales: {
            x: { stacked: true, grid: { display: false }, ticks: { color: '#64748b', font: { size: 10 } } },
            y: { stacked: true, grid: { color: '#f1f5f9' }, ticks: { color: '#64748b', font: { size: 10 }, stepSize: 1 } }
          }
        }
      });
    }

    // 2. Category Distribution Donut Chart
    const categoryCtx = document.getElementById('categoryDonutChart');
    if (categoryCtx && typeof Chart !== 'undefined') {
      const rawData = @json($categoryCounts);
      const labels = Object.keys(rawData);
      const dataValues = Object.values(rawData);
      
      new Chart(categoryCtx, {
        type: 'doughnut',
        data: {
          labels: labels,
          datasets: [{
            data: dataValues,
            backgroundColor: ['#60a5fa', '#34d399', '#fbbf24', '#f87171', '#a78bfa', '#f472b6', '#94a3b8'],
            borderWidth: 2,
            borderColor: '#ffffff'
          }]
        },
        options: {
          responsive: true,
          maintainAspectRatio: false,
          plugins: {
            legend: {
              position: 'right',
              labels: { boxWidth: 10, font: { size: 11 }, color: '#64748b' }
            }
          },
          cutout: '75%',
        }
      });
    }
  });
  </script>
@endpush
@endsection
