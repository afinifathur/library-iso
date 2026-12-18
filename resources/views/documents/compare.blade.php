@extends('layouts.iso')

@section('title', 'Compare Versions: ' . ($doc->doc_code ?? 'Document'))

@section('content')

<style>
    /* Scope all styles under compare-page-container to avoid conflicts */
    .compare-page-container {
        font-family: 'Inter', system-ui, -apple-system, sans-serif;
        background-color: #FAFAFA;
        color: #111827;
        padding: 24px;
        width: 100%;
        max-width: none;
        margin: 0 auto;
        line-height: 1.6;
        font-size: 15px;
    }

    .compare-page-container * {
        box-sizing: border-box;
    }

    /* Header styling */
    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 14px;
        font-weight: 500;
        color: #6B7280;
        text-decoration: none;
        transition: color 0.2s;
        margin-bottom: 20px;
    }
    .back-link:hover {
        color: #111827;
    }
    .back-link .material-symbols-outlined {
        font-size: 18px;
    }

    .compare-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        gap: 32px;
        margin-bottom: 32px;
    }
    @media (max-width: 992px) {
        .compare-header {
            flex-direction: column;
            align-items: stretch;
            gap: 24px;
        }
    }

    .compare-header-left {
        flex: 1;
    }
    .compare-title {
        font-size: 36px;
        font-weight: 700;
        color: #111827;
        margin: 0 0 8px 0;
        letter-spacing: -0.02em;
    }
    .compare-subtitle {
        font-size: 16px;
        color: #6B7280;
        margin: 0;
    }

    .doc-info-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 20px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        min-width: 340px;
    }
    @media (max-width: 992px) {
        .doc-info-card {
            min-width: 0;
        }
    }
    .doc-info-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 8px 0;
        border-bottom: 1px solid #F3F4F6;
    }
    .doc-info-row:last-child {
        border-bottom: none;
        padding-bottom: 0;
    }
    .doc-info-row:first-child {
        padding-top: 0;
    }
    .doc-info-label {
        font-size: 13px;
        font-weight: 500;
        color: #6B7280;
    }
    .doc-info-value {
        font-size: 14px;
        color: #111827;
        font-weight: 600;
    }
    .code-badge {
        background: #F3F4F6;
        border: 1px solid #E5E7EB;
        padding: 2px 8px;
        border-radius: 6px;
        font-family: 'JetBrains Mono', ui-monospace, monospace;
        font-weight: 600;
        font-size: 12px;
    }

    /* Selector Card */
    .compare-selector-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        margin-bottom: 32px;
    }
    .section-title {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
        margin: 0 0 20px 0;
        letter-spacing: -0.01em;
    }
    .selector-form {
        display: flex;
        gap: 20px;
        align-items: flex-end;
    }
    @media (max-width: 768px) {
        .selector-form {
            flex-direction: column;
            align-items: stretch;
            gap: 16px;
        }
    }
    .selector-field {
        flex: 1;
    }
    .field-label {
        display: block;
        font-size: 13px;
        font-weight: 600;
        color: #4B5563;
        margin-bottom: 8px;
    }
    .select-wrapper {
        position: relative;
    }
    .modern-select {
        width: 100%;
        background-color: #ffffff;
        border: 1px solid #D1D5DB;
        border-radius: 8px;
        padding: 10px 32px 10px 14px;
        font-size: 14px;
        color: #111827;
        appearance: none;
        transition: border-color 0.2s, box-shadow 0.2s;
        outline: none;
    }
    .modern-select:focus {
        border-color: #3B82F6;
        box-shadow: 0 0 0 3px rgba(59, 130, 246, 0.1);
    }
    .select-wrapper::after {
        content: "";
        width: 0;
        height: 0;
        border-left: 5px solid transparent;
        border-right: 5px solid transparent;
        border-top: 5px solid #6B7280;
        position: absolute;
        right: 14px;
        top: 50%;
        transform: translateY(-50%);
        pointer-events: none;
    }

    .selector-actions {
        flex-shrink: 0;
    }
    .btn-compare {
        background-color: #2563EB;
        color: #ffffff;
        font-weight: 600;
        font-size: 14px;
        padding: 10px 24px;
        border: none;
        border-radius: 8px;
        cursor: pointer;
        transition: background-color 0.2s, transform 0.1s;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        height: 42px;
        width: 100%;
    }
    .btn-compare:hover {
        background-color: #1D4ED8;
    }
    .btn-compare:active {
        transform: scale(0.98);
    }

    /* Version Cards Grid */
    .version-cards-grid {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 24px;
        margin-bottom: 32px;
    }
    @media (max-width: 768px) {
        .version-cards-grid {
            grid-template-columns: 1fr;
        }
    }
    .version-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        display: flex;
        flex-direction: column;
    }
    .version-card-header {
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
        border-bottom: 1px solid #F3F4F6;
        padding-bottom: 16px;
        margin-bottom: 16px;
    }
    .version-card-meta-label {
        font-size: 11px;
        font-weight: 700;
        color: #9CA3AF;
        letter-spacing: 0.05em;
        display: block;
        margin-bottom: 4px;
    }
    .version-card-title {
        font-size: 20px;
        font-weight: 700;
        color: #111827;
        margin: 0;
    }
    .status-badge-modern {
        display: inline-flex;
        align-items: center;
        font-size: 11px;
        font-weight: 700;
        padding: 4px 10px;
        border-radius: 20px;
        letter-spacing: 0.02em;
    }
    .badge-approved {
        background-color: #DCFCE7;
        color: #15803D;
        border: 1px solid #BBF7D0;
    }
    .badge-submitted {
        background-color: #DBEAFE;
        color: #1D4ED8;
        border: 1px solid #BFDBFE;
    }
    .badge-draft {
        background-color: #F3F4F6;
        color: #4B5563;
        border: 1px solid #E5E7EB;
    }
    .badge-rejected {
        background-color: #FEE2E2;
        color: #B91C1C;
        border: 1px solid #FCA5A5;
    }

    .version-card-body {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 16px;
        margin-bottom: 20px;
        flex: 1;
    }
    .version-meta-item {
        display: flex;
        flex-direction: column;
    }
    .meta-label {
        font-size: 12px;
        color: #6B7280;
        font-weight: 500;
        margin-bottom: 4px;
    }
    .meta-value {
        font-size: 14px;
        color: #111827;
        font-weight: 600;
    }

    .version-card-footer {
        border-top: 1px solid #F3F4F6;
        padding-top: 16px;
    }
    .revision-note-box {
        background-color: #FAFAFA;
        border: 1px solid #E5E7EB;
        border-radius: 8px;
        padding: 12px;
        font-size: 13px;
        color: #4B5563;
        font-style: italic;
        margin-top: 6px;
        min-height: 48px;
    }

    /* Statistics Grid */
    .stats-section-grid {
        display: grid;
        grid-template-columns: repeat(3, 1fr);
        gap: 24px;
        margin-bottom: 32px;
    }
    @media (max-width: 768px) {
        .stats-section-grid {
            grid-template-columns: 1fr;
        }
    }
    .stat-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        text-align: center;
    }
    .stat-number {
        font-size: 36px;
        font-weight: 800;
        line-height: 1;
        margin-bottom: 8px;
    }
    .stat-label {
        font-size: 14px;
        font-weight: 600;
        color: #6B7280;
    }
    .stat-added {
        border-left: 4px solid #10B981;
    }
    .stat-added .stat-number {
        color: #10B981;
    }
    .stat-removed {
        border-left: 4px solid #EF4444;
    }
    .stat-removed .stat-number {
        color: #EF4444;
    }
    .stat-modified {
        border-left: 4px solid #3B82F6;
    }
    .stat-modified .stat-number {
        color: #3B82F6;
    }

    /* Summary Card */
    .summary-section-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        margin-bottom: 32px;
    }
    .summary-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }
    .summary-empty {
        font-size: 14px;
        color: #6B7280;
        font-style: italic;
    }
    .summary-item {
        display: flex;
        align-items: flex-start;
        gap: 8px;
    }
    .summary-chevron {
        color: #6366F1;
        font-size: 18px;
        margin-top: 2px;
        flex-shrink: 0;
    }
    .summary-text {
        font-size: 14px;
        color: #374151;
    }

    /* Diff Side-by-side Panes */
    .diff-container-card {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 24px;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
        margin-bottom: 32px;
    }

    .diff-side-by-side {
        display: flex;
        gap: 16px;
        margin-top: 16px;
    }
    @media (max-width: 768px) {
        .diff-side-by-side {
            flex-direction: column;
        }
    }
    .diff-pane {
        flex: 1;
        min-width: 0;
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        overflow: hidden;
        display: flex;
        flex-direction: column;
    }
    .diff-pane-header {
        background: #F9FAFB;
        border-bottom: 1px solid #E5E7EB;
        padding: 12px 16px;
        font-size: 13px;
        font-weight: 700;
        color: #4B5563;
        letter-spacing: 0.05em;
        position: sticky;
        top: 0;
        z-index: 10;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }
    .diff-pane-body {
        padding: 16px;
        overflow-y: auto;
        max-height: 600px;
        background: #fafafa;
    }

    .diff-output-wrapper pre {
        white-space: pre-wrap;
        word-wrap: break-word;
        font-family: 'JetBrains Mono', ui-monospace, SFMono-Regular, monospace;
        font-size: 13px;
        line-height: 1.7;
        color: #1f2937;
        margin: 0;
    }

    /* Hide insertions on Base column */
    .diff-base-column ins {
        display: none !important;
    }
    .diff-base-column del {
        background-color: #FEE2E2 !important;
        color: #991b1b !important;
        text-decoration: line-through !important;
        padding: 1px 4px;
        border-radius: 3px;
        font-weight: 500;
    }

    /* Hide deletions on Target column */
    .diff-target-column del {
        display: none !important;
    }
    .diff-target-column ins {
        background-color: #DCFCE7 !important;
        color: #065f46 !important;
        text-decoration: none !important;
        padding: 1px 4px;
        border-radius: 3px;
        font-weight: 500;
    }

    .no-comparison-box {
        background: #ffffff;
        border: 1px solid #E5E7EB;
        border-radius: 12px;
        padding: 48px;
        text-align: center;
        color: #6B7280;
        box-shadow: 0 1px 3px rgba(0,0,0,0.02);
    }
    .no-comparison-icon {
        font-size: 48px;
        color: #D1D5DB;
        margin-bottom: 16px;
    }
    .no-comparison-text {
        font-size: 15px;
    }
</style>

<div class="compare-page-container">
    <!-- Header -->
    <div class="compare-header">
        <div class="compare-header-left">
            <a href="{{ route('documents.show', $doc->id) }}" class="back-link">
                <span class="material-symbols-outlined">arrow_back</span>
                {{ \App\Support\UiLocale::t('labels.back_to_document', 'Kembali ke Detail Dokumen') }}
            </a>
            <h1 class="compare-title">{{ \App\Support\UiLocale::t('compare.title', 'Compare Versions') }}</h1>
            <p class="compare-subtitle">{{ \App\Support\UiLocale::t('compare.subtitle', 'Review document revisions before approval.') }}</p>
        </div>
        
        <div class="compare-header-right">
            <div class="doc-info-card">
                <div class="doc-info-row">
                    <span class="doc-info-label">{{ \App\Support\UiLocale::t('labels.doc_code', 'Kode Dokumen') }}</span>
                    <span class="doc-info-value code-badge">{{ $doc->doc_code ?? '-' }}</span>
                </div>
                <div class="doc-info-row">
                    <span class="doc-info-label">{{ \App\Support\UiLocale::t('labels.department', 'Departemen') }}</span>
                    <span class="doc-info-value">{{ $doc->department ? \App\Support\UiLocale::department($doc->department->code, $doc->department->name) : '-' }}</span>
                </div>
                <div class="doc-info-row">
                    <span class="doc-info-label">{{ \App\Support\UiLocale::t('labels.category', 'Kategori') }}</span>
                    <span class="doc-info-value">{{ is_object($doc->category) ? \App\Support\UiLocale::category($doc->category->code, $doc->category->name) : \App\Support\UiLocale::category($doc->category, $doc->category ?? '-') }}</span>
                </div>
                <div class="doc-info-row">
                    <span class="doc-info-label">{{ \App\Support\UiLocale::t('labels.total_versions', 'Total Versi') }}</span>
                    <span class="doc-info-value font-semibold">{{ $versions->count() }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Dropdown Selector Card -->
    <div class="compare-selector-card">
        <h2 class="section-title">{{ \App\Support\UiLocale::t('compare.select_versions', 'Pilih Versi Perbandingan') }}</h2>
        <form id="compareForm" action="{{ route('documents.compare', $doc->id) }}" method="get" class="selector-form">
            <div class="selector-field">
                <label for="v1" class="field-label">{{ \App\Support\UiLocale::t('compare.left_version', 'Base Version (Versi Lebih Lama)') }}</label>
                <div class="select-wrapper">
                    <select id="v1" name="v1" class="modern-select">
                        <option value="">-- Pilih Base (Lebih Lama) --</option>
                        @foreach($versions as $ver)
                            <option value="{{ $ver->id }}" @if(optional($ver1)->id == $ver->id) selected @endif
                                data-status="{{ strtolower($ver->status ?? '') }}"
                                data-created-at="{{ optional($ver->created_at)->toDateString() }}">
                                {{ $ver->version_label }} [{{ strtoupper($ver->status ?? 'N/A') }}] — {{ optional($ver->created_at)->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="selector-field">
                <label for="v2" class="field-label">Target Version (Versi Lebih Baru)</label>
                <div class="select-wrapper">
                    <select id="v2" name="v2" class="modern-select">
                        <option value="">-- Pilih Target (Lebih Baru) --</option>
                        @foreach($versions as $ver)
                            <option value="{{ $ver->id }}" @if(optional($ver2)->id == $ver->id) selected @endif
                                data-status="{{ strtolower($ver->status ?? '') }}"
                                data-created-at="{{ optional($ver->created_at)->toDateString() }}">
                                {{ $ver->version_label }} [{{ strtoupper($ver->status ?? 'N/A') }}] — {{ optional($ver->created_at)->format('d M Y') }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div class="selector-actions">
                <button type="submit" class="btn-compare">Bandingkan</button>
            </div>
        </form>
    </div>

    <!-- Comparison Results Area -->
    <div id="diffResult">
        @if(isset($ver1) && isset($ver2))
            
            <!-- Side-by-Side Metadata Summary Cards -->
            <div class="version-cards-grid">
                <!-- Version A (Base) -->
                <div class="version-card">
                    <div class="version-card-header">
                        <div>
                            <span class="version-card-meta-label">VERSION A (BASE)</span>
                            <h3 class="version-card-title">{{ $ver1->version_label }}</h3>
                        </div>
                        <div>
                            @php
                                $status1 = strtolower($ver1->status ?? 'draft');
                                $badgeClass1 = 'badge-draft';
                                if($status1 === 'approved') $badgeClass1 = 'badge-approved';
                                elseif(in_array($status1, ['submitted', 'pending', 'in_progress'])) $badgeClass1 = 'badge-submitted';
                                elseif($status1 === 'rejected') $badgeClass1 = 'badge-rejected';
                            @endphp
                            <span class="status-badge-modern {{ $badgeClass1 }}">
                                {{ strtoupper($ver1->status ?? 'N/A') }}
                            </span>
                        </div>
                    </div>

                    <div class="version-card-body">
                        <div class="version-meta-item">
                            <span class="meta-label">Created By</span>
                            <span class="meta-value">{{ $ver1CreatorName }}</span>
                        </div>
                        <div class="version-meta-item">
                            <span class="meta-label">Created Date</span>
                            <span class="meta-value">{{ optional($ver1->created_at)->format('d M Y, H:i') ?? '-' }}</span>
                        </div>
                        <div class="version-meta-item">
                            <span class="meta-label">Approved By</span>
                            <span class="meta-value">{{ $ver1ApproverName }}</span>
                        </div>
                        <div class="version-meta-item">
                            <span class="meta-label">Approved Date</span>
                            <span class="meta-value">{{ $ver1->approved_at ? optional($ver1->approved_at)->format('d M Y, H:i') : 'N/A' }}</span>
                        </div>
                    </div>

                    <div class="version-card-footer">
                        <span class="meta-label">Revision Note</span>
                        <div class="revision-note-box">
                            {{ $ver1->change_note ?: 'Tidak ada catatan revisi.' }}
                        </div>
                    </div>
                </div>

                <!-- Version B (Target) -->
                <div class="version-card">
                    <div class="version-card-header">
                        <div>
                            <span class="version-card-meta-label">VERSION B (TARGET)</span>
                            <h3 class="version-card-title">{{ $ver2->version_label }}</h3>
                        </div>
                        <div>
                            @php
                                $status2 = strtolower($ver2->status ?? 'draft');
                                $badgeClass2 = 'badge-draft';
                                if($status2 === 'approved') $badgeClass2 = 'badge-approved';
                                elseif(in_array($status2, ['submitted', 'pending', 'in_progress'])) $badgeClass2 = 'badge-submitted';
                                elseif($status2 === 'rejected') $badgeClass2 = 'badge-rejected';
                            @endphp
                            <span class="status-badge-modern {{ $badgeClass2 }}">
                                {{ strtoupper($ver2->status ?? 'N/A') }}
                            </span>
                        </div>
                    </div>

                    <div class="version-card-body">
                        <div class="version-meta-item">
                            <span class="meta-label">Created By</span>
                            <span class="meta-value">{{ $ver2CreatorName }}</span>
                        </div>
                        <div class="version-meta-item">
                            <span class="meta-label">Created Date</span>
                            <span class="meta-value">{{ optional($ver2->created_at)->format('d M Y, H:i') ?? '-' }}</span>
                        </div>
                        <div class="version-meta-item">
                            <span class="meta-label">Approved By</span>
                            <span class="meta-value">{{ $ver2ApproverName }}</span>
                        </div>
                        <div class="version-meta-item">
                            <span class="meta-label">Approved Date</span>
                            <span class="meta-value">{{ $ver2->approved_at ? optional($ver2->approved_at)->format('d M Y, H:i') : 'N/A' }}</span>
                        </div>
                    </div>

                    <div class="version-card-footer">
                        <span class="meta-label">Revision Note</span>
                        <div class="revision-note-box">
                            {{ $ver2->change_note ?: 'Tidak ada catatan revisi.' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Statistics Grid -->
            <div class="stats-section-grid">
                <div class="stat-card stat-added">
                    <div class="stat-number">+{{ $stats['added_words'] ?? 0 }}</div>
                    <div class="stat-label">Words Added</div>
                </div>
                <div class="stat-card stat-removed">
                    <div class="stat-number">-{{ $stats['removed_words'] ?? 0 }}</div>
                    <div class="stat-label">Words Removed</div>
                </div>
                <div class="stat-card stat-modified">
                    <div class="stat-number">~{{ $stats['modified_blocks'] ?? 0 }}</div>
                    <div class="stat-label">Modified Blocks</div>
                </div>
            </div>

            <!-- Change Summary Card -->
            <div class="summary-section-card">
                <h3 class="section-title">Ringkasan Perubahan Utama (Otomatis)</h3>
                <div class="summary-list">
                    @if(empty($summary))
                        <div class="summary-empty">Tidak ditemukan perubahan signifikan.</div>
                    @else
                        @foreach($summary as $bullet)
                            <div class="summary-item">
                                <span class="material-symbols-outlined summary-chevron">chevron_right</span>
                                <span class="summary-text">{{ $bullet }}</span>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>

            <!-- Side-by-Side Diff Panes -->
            <div class="diff-container-card">
                <h3 class="section-title">Perbandingan Teks Dokumen</h3>
                <div class="diff-side-by-side">
                    <!-- Left Column: Base Version -->
                    <div class="diff-pane diff-base-pane">
                        <div class="diff-pane-header">
                            <span>BASE: {{ $ver1->version_label }}</span>
                            <span class="status-badge-modern {{ $badgeClass1 }}">{{ strtoupper($ver1->status ?? 'N/A') }}</span>
                        </div>
                        <div class="diff-pane-body">
                            <div class="diff-output-wrapper">
                                <pre class="diff-output diff-base-column">@if(!empty($diffHtml)) {!! $diffHtml !!} @elseif(!empty($diff)) {!! $diff !!} @else<span class="text-gray-400 italic">- tidak ada perbandingan -</span>@endif</pre>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Target Version -->
                    <div class="diff-pane diff-target-pane">
                        <div class="diff-pane-header">
                            <span>TARGET: {{ $ver2->version_label }}</span>
                            <span class="status-badge-modern {{ $badgeClass2 }}">{{ strtoupper($ver2->status ?? 'N/A') }}</span>
                        </div>
                        <div class="diff-pane-body">
                            <div class="diff-output-wrapper">
                                <pre class="diff-output diff-target-column">@if(!empty($diffHtml)) {!! $diffHtml !!} @elseif(!empty($diff)) {!! $diff !!} @else<span class="text-gray-400 italic">- tidak ada perbandingan -</span>@endif</pre>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

        @else
            <!-- Placeholder state -->
            <div class="no-comparison-box">
                <span class="material-symbols-outlined no-comparison-icon">difference</span>
                <div class="no-comparison-text">Pilih dua versi untuk menampilkan laporan perbandingan.</div>
            </div>
        @endif
    </div>
</div>
@endsection

@section('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const selectV1 = document.getElementById('v1');
    const selectV2 = document.getElementById('v2');

    // helper: cari option berdasarkan predicate (NodeList -> array)
    const optionsArray = (select) => Array.from(select.options).filter(o => o.value);

    // fungsi auto-select:
    // - base (v1): latest option dengan status 'approved' (jika ada)
    // - target (v2): latest option dengan status 'submitted' or 'pending' or 'draft'
    function autoSelectDefaults() {
        // jika user sudah memilih, jangan override
        const v1Selected = selectV1.value;
        const v2Selected = selectV2.value;

        if (!v1Selected) {
            let approved = optionsArray(selectV1).filter(o => o.dataset.status === 'approved');
            if (approved.length === 0) {
                approved = optionsArray(selectV1);
            }
            if (approved.length) {
                const chosen = approved[approved.length - 1];
                selectV1.value = chosen.value;
            }
        }

        if (!v2Selected) {
            const targetStatuses = ['submitted', 'pending', 'in_progress', 'draft'];
            let targets = optionsArray(selectV2).filter(o => targetStatuses.includes(o.dataset.status));
            if (targets.length === 0) {
                targets = optionsArray(selectV2);
            }
            if (targets.length) {
                const chosen = targets[targets.length - 1];
                if (chosen.value === selectV1.value && targets.length > 1) {
                    selectV2.value = targets[targets.length - 2].value;
                } else {
                    selectV2.value = chosen.value;
                }
            }
        }
    }

    const urlParams = new URLSearchParams(window.location.search);
    if (!urlParams.has('v1') && !urlParams.has('v2')) {
        autoSelectDefaults();
    }

    document.getElementById('compareForm').addEventListener('submit', function (e) {
        if (selectV1.value && selectV2.value && selectV1.value === selectV2.value) {
            e.preventDefault();
            alert('Pilih dua versi yang berbeda untuk membandingkan.');
        }
    });

    // Synchronize scrolling of both side-by-side panes
    const basePaneBody = document.querySelector('.diff-base-pane .diff-pane-body');
    const targetPaneBody = document.querySelector('.diff-target-pane .diff-pane-body');

    if (basePaneBody && targetPaneBody) {
        let isSyncingBase = false;
        let isSyncingTarget = false;

        basePaneBody.onscroll = function() {
            if (!isSyncingTarget) {
                isSyncingBase = true;
                targetPaneBody.scrollTop = basePaneBody.scrollTop;
                isSyncingBase = false;
            }
        };

        targetPaneBody.onscroll = function() {
            if (!isSyncingBase) {
                isSyncingTarget = true;
                basePaneBody.scrollTop = basePaneBody.scrollTop;
                isSyncingTarget = false;
            }
        };
    }
});
</script>
@endsection
