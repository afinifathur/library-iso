@extends('layouts.iso')

@section('title', 'Relationship Review Workspace')

@section('content')
<style>
  @media (min-width: 640px) { .pagination-wrapper nav > div:first-child { display: none !important; } .rw-search-col { grid-column: span 2; } }
  @media (max-width: 639px) { .pagination-wrapper nav > div:last-child { display: none !important; } .rw-card { padding: 14px !important; } }
  .rw-table-wrap { width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
  .pagination-wrapper { max-width: 100%; overflow-x: auto; }
  .pagination-wrapper nav p { display: none !important; }
  .pagination-wrapper nav > div:last-child { display: flex !important; justify-content: flex-end !important; }
  .pagination-wrapper nav span.relative.z-0 { display: inline-flex !important; gap: 8px !important; box-shadow: none !important; background: transparent !important; border: none !important; }
  .pagination-wrapper nav span.relative.z-0 a,
  .pagination-wrapper nav span.relative.z-0 span[aria-disabled="true"] > span,
  .pagination-wrapper nav span.relative.z-0 span.cursor-default {
    display: inline-flex !important; align-items: center !important; justify-content: center !important;
    width: 36px !important; height: 36px !important; padding: 0 !important; font-size: 0.85rem !important; font-weight: 600 !important;
    border: 1px solid #e2e8f0 !important; border-radius: 50% !important; background-color: #f8fafc !important; color: #64748b !important; text-decoration: none !important;
  }
  .pagination-wrapper nav span.relative.z-0 span[aria-current="page"] > span {
    display: inline-flex !important; align-items: center !important; justify-content: center !important;
    width: 36px !important; height: 36px !important; padding: 0 !important; font-size: 0.85rem !important; font-weight: 700 !important;
    border: 1px solid #1d4ed8 !important; border-radius: 50% !important; background-color: #1d4ed8 !important; color: #ffffff !important;
  }
  .rw-input, .rw-select, .rw-textarea {
    width: 100%; padding: 8px 12px; border: 1px solid #cbd5e1; border-radius: 8px;
    font-size: 0.875rem; box-sizing: border-box; background: #fff; color: #0f172a; outline: none;
  }
  .rw-input, .rw-select { height: 40px; padding: 0 12px; }
  .rw-input:focus, .rw-select:focus, .rw-textarea:focus {
    border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29,78,216,0.12);
  }
  .summary-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(175px, 1fr)); gap: 14px; margin-bottom: 20px; }
  .summary-card { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px; }
  .summary-label { font-size: 0.74rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 6px; }
  .summary-value { font-size: 1.5rem; font-weight: 700; color: #0f172a; line-height: 1.2; }
  .badge-pill { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 999px; font-size: 0.74rem; font-weight: 600; white-space: nowrap; }

  /* Slide-over Drawer & Modal */
  .rw-backdrop {
    position: fixed; inset: 0; background: rgba(15, 23, 42, 0.45); z-index: 900; display: none;
  }
  .rw-drawer {
    position: fixed; top: 0; right: 0; bottom: 0; width: 100%; max-width: 620px; background: #fff;
    z-index: 910; box-shadow: -8px 0 30px rgba(15,23,42,0.18); display: none; flex-direction: column;
  }
  .rw-modal {
    position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 92%; max-width: 560px;
    background: #fff; border-radius: 16px; z-index: 920; box-shadow: 0 20px 50px rgba(15,23,42,0.22); display: none; max-height: 90vh; overflow-y: auto;
  }
</style>

<div style="width:100%;max-width:none;margin:0;padding:0;box-sizing:border-box;">
  <div class="rw-card" style="background:#fff;border-radius:16px;padding:24px;box-shadow:0 8px 24px rgba(20,40,80,0.04);min-width:0;max-width:100%;box-sizing:border-box;">

    {{-- Header --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
      <div>
        <h2 style="margin:0;font-size:1.35rem;font-weight:700;color:#0f172a;">{{ \App\Support\UiLocale::t('pages.proposals_title', 'Relationship Review Workspace') }}</h2>
        <p style="margin:4px 0 0;font-size:0.86rem;color:#64748b;">
          {{ \App\Support\UiLocale::t('pages.proposals_subtitle', 'Validasi usulan hubungan antar dokumen ISO/QMS sebelum masuk ke struktur resmi document_relations.') }}
        </p>
      </div>
      @if($canCreateProposal)
        <button type="button" onclick="openManualModal()" style="display:inline-flex;align-items:center;gap:6px;padding:9px 18px;background:#1d4ed8;color:#fff;border:none;border-radius:999px;font-weight:600;font-size:0.86rem;cursor:pointer;">
          <span class="material-symbols-outlined" style="font-size:18px;">add_link</span>
          {{ \App\Support\UiLocale::t('labels.create_manual_proposal', 'Create Manual Proposal') }}
        </button>
      @endif
    </div>

    {{-- Summary Cards --}}
    <div class="summary-grid">
      <div class="summary-card" style="border-color:#fde68a;background:#fffbeb;">
        <div class="summary-label" style="color:#92400e;">{{ \App\Support\UiLocale::t('labels.pending_review', 'Pending Review') }}</div>
        <div class="summary-value" style="color:#b45309;">{{ number_format($summary['pending_review']) }}</div>
      </div>
      <div class="summary-card" style="border-color:#fed7aa;background:#fff7ed;">
        <div class="summary-label" style="color:#9a3412;">{{ \App\Support\UiLocale::t('labels.clarification_needed', 'Clarification Needed') }}</div>
        <div class="summary-value" style="color:#c2410c;">{{ number_format($summary['clarification_needed']) }}</div>
      </div>
      <div class="summary-card" style="border-color:#bbf7d0;background:#f0fdf4;">
        <div class="summary-label" style="color:#166534;">{{ \App\Support\UiLocale::t('labels.approved_proposals', 'Approved Proposals') }}</div>
        <div class="summary-value" style="color:#15803d;">{{ number_format($summary['approved']) }}</div>
      </div>
      <div class="summary-card" style="border-color:#fecaca;background:#fef2f2;">
        <div class="summary-label" style="color:#991b1b;">{{ \App\Support\UiLocale::t('labels.rejected_proposals', 'Rejected') }}</div>
        <div class="summary-value" style="color:#b91c1c;">{{ number_format($summary['rejected']) }}</div>
      </div>
      <div class="summary-card" style="border-color:#bfdbfe;background:#eff6ff;">
        <div class="summary-label" style="color:#1e40af;">{{ \App\Support\UiLocale::t('labels.official_active_rels', 'Official Active Relations') }}</div>
        <div class="summary-value" style="color:#1d4ed8;">{{ number_format($summary['official_active']) }}</div>
      </div>
    </div>

    {{-- Filter Bar --}}
    <form method="get" action="{{ route('relations.proposals.index') }}" style="margin-bottom:20px;padding:16px;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(170px, 1fr));gap:10px;align-items:end;">
        <div class="rw-search-col" style="min-width:0;">
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('proposals.search_label', 'Cari Source / Target (Kode atau Judul)') }}</label>
          <input type="text" name="search" class="rw-input" placeholder="{{ \App\Support\UiLocale::t('proposals.search_placeholder', 'Contoh: PJM.GUD-BHN.01 atau Kalibrasi...') }}" value="{{ $filters['search'] ?? '' }}">
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.relation_type', 'Relation Type') }}</label>
          <select name="relation_type" class="rw-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_types', '-- Semua Tipe --') }}</option>
            @foreach(['references', 'supersedes', 'related'] as $rt)
              <option value="{{ $rt }}" {{ ($filters['relation_type'] ?? '') === $rt ? 'selected' : '' }}>{{ \App\Support\UiLocale::relationType($rt) }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.semantic_role', 'Semantic Role') }}</label>
          <select name="semantic_role" class="rw-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_semantic_roles', '-- Semua Semantic Role --') }}</option>
            @foreach($semanticRoles as $sr)
              <option value="{{ $sr['value'] }}" {{ ($filters['semantic_role'] ?? '') === $sr['value'] ? 'selected' : '' }}>{{ \App\Support\UiLocale::semanticRole($sr['value'], $sr['label']) }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.origin', 'Origin') }}</label>
          <select name="origin" class="rw-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_origins', '-- Semua Origin --') }}</option>
            <option value="legacy_import" {{ ($filters['origin'] ?? '') === 'legacy_import' ? 'selected' : '' }}>{{ \App\Support\UiLocale::origin('legacy_import') }}</option>
            <option value="ai_suggested" {{ ($filters['origin'] ?? '') === 'ai_suggested' ? 'selected' : '' }}>{{ \App\Support\UiLocale::origin('ai_suggested') }}</option>
            <option value="manual" {{ ($filters['origin'] ?? '') === 'manual' ? 'selected' : '' }}>{{ \App\Support\UiLocale::origin('manual') }}</option>
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.department', 'Departemen') }}</label>
          <select name="department" class="rw-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_departments', '-- Semua Departemen --') }}</option>
            @foreach($departments as $dept)
              <option value="{{ $dept->code }}" {{ ($filters['department'] ?? '') === $dept->code ? 'selected' : '' }}>{{ $dept->code }} - {{ \App\Support\UiLocale::department($dept->code, $dept->name) }}</option>
            @endforeach
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('proposals.proposal_status', 'Status Proposal') }}</label>
          <select name="status" class="rw-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_statuses', '-- Semua Status --') }}</option>
            <option value="pending_review" {{ ($filters['status'] ?? '') === 'pending_review' ? 'selected' : '' }}>{{ \App\Support\UiLocale::status('pending_review', 'Pending Review') }}</option>
            <option value="clarification_needed" {{ ($filters['status'] ?? '') === 'clarification_needed' ? 'selected' : '' }}>{{ \App\Support\UiLocale::status('clarification_needed', 'Clarification Needed') }}</option>
            <option value="approved" {{ ($filters['status'] ?? '') === 'approved' ? 'selected' : '' }}>{{ \App\Support\UiLocale::status('approved', 'Approved') }}</option>
            <option value="rejected" {{ ($filters['status'] ?? '') === 'rejected' ? 'selected' : '' }}>{{ \App\Support\UiLocale::status('rejected', 'Rejected') }}</option>
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.per_page', 'Per Halaman') }}</label>
          <select name="per_page" class="rw-select">
            @foreach([25, 50, 100] as $pp)
              <option value="{{ $pp }}" {{ (int)($filters['per_page'] ?? 25) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
            @endforeach
          </select>
        </div>

        <div style="display:flex;gap:8px;">
          <button type="submit" style="height:40px;padding:0 18px;background:#1d4ed8;color:#fff;border:none;border-radius:8px;font-weight:600;font-size:0.875rem;cursor:pointer;">Filter</button>
          <a href="{{ route('relations.proposals.index') }}" style="display:inline-flex;align-items:center;justify-content:center;height:40px;padding:0 14px;background:#fff;color:#64748b;border:1px solid #cbd5e1;border-radius:8px;font-weight:600;font-size:0.875rem;text-decoration:none;">Reset</a>
        </div>
      </div>
    </form>

    {{-- Proposals Table --}}
    <div class="rw-table-wrap">
      <table style="width:100%;border-collapse:collapse;min-width:1040px;">
        <thead>
          <tr style="text-align:left;border-bottom:2px solid #e2e8f0;background:#f8fafc;">
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.source_document', 'Source Document') }}</th>
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.target_document', 'Target Document') }}</th>
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.relation_type', 'Type') }}</th>
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.origin', 'Origin') }}</th>
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.confidence', 'Conf.') }}</th>
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.status', 'Status') }}</th>
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.proposed_date', 'Proposed') }}</th>
            <th style="padding:12px;font-size:0.76rem;font-weight:700;color:#334155;text-transform:uppercase;text-align:right;">{{ \App\Support\UiLocale::t('labels.action', 'Action') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($proposals as $p)
            @php
              $statusBadge = match($p->status) {
                'approved' => ['bg' => '#dcfce7', 'fg' => '#166534', 'label' => 'Approved'],
                'rejected' => ['bg' => '#fee2e2', 'fg' => '#991b1b', 'label' => 'Rejected'],
                'clarification_needed' => ['bg' => '#ffedd5', 'fg' => '#9a3412', 'label' => 'Clarification'],
                default => ['bg' => '#fef3c7', 'fg' => '#92400e', 'label' => 'Pending Review'],
              };
            @endphp
            <tr style="border-bottom:1px solid #f1f5f9;">
              <td style="padding:10px 12px;max-width:260px;">
                <div style="font-weight:700;color:#0f172a;font-family:Consolas,Monaco,monospace;font-size:0.85rem;">
                  {{ $p->sourceDocument->doc_code ?? '-' }}
                  <span class="badge-pill" style="background:#f1f5f9;color:#475569;margin-left:4px;">{{ $p->sourceDocument->department->code ?? '-' }}</span>
                </div>
                <div style="font-size:0.82rem;color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $p->sourceDocument->title ?? '' }}">
                  {{ $p->sourceDocument->title ?? '-' }}
                </div>
              </td>
              <td style="padding:10px 12px;max-width:260px;">
                <div style="font-weight:700;color:#0f172a;font-family:Consolas,Monaco,monospace;font-size:0.85rem;">
                  {{ $p->targetDocument->doc_code ?? '-' }}
                  <span class="badge-pill" style="background:#f1f5f9;color:#475569;margin-left:4px;">{{ $p->targetDocument->department->code ?? '-' }}</span>
                </div>
                <div style="font-size:0.82rem;color:#475569;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;" title="{{ $p->targetDocument->title ?? '' }}">
                  {{ $p->targetDocument->title ?? '-' }}
                </div>
              </td>
              <td style="padding:10px 12px;">
                <span class="badge-pill" style="background:#eef2ff;color:#3730a3;">{{ \App\Support\UiLocale::relationType($p->proposed_relation_type) }}</span>
                @if($p->semantic_role)
                  <div style="margin-top:4px;">
                    <span class="badge-pill" style="background:#f0fdfa;color:#0f766e;">{{ \App\Support\UiLocale::semanticRole($p->semantic_role->value, $p->semantic_role->label()) }}</span>
                  </div>
                @endif
              </td>
              <td style="padding:10px 12px;font-size:0.82rem;color:#475569;">{{ \App\Support\UiLocale::origin($p->origin) }}</td>
              <td style="padding:10px 12px;font-size:0.84rem;font-weight:600;color:#334155;">
                {{ $p->confidence !== null ? number_format((float)$p->confidence, 2) : '-' }}
              </td>
              <td style="padding:10px 12px;">
                <span class="badge-pill" style="background:{{ $statusBadge['bg'] }};color:{{ $statusBadge['fg'] }};">{{ \App\Support\UiLocale::status($p->status, $statusBadge['label']) }}</span>
              </td>
              <td style="padding:10px 12px;font-size:0.8rem;color:#64748b;white-space:nowrap;">
                {{ $p->created_at?->format('d M Y') ?? '-' }}
              </td>
              <td style="padding:10px 12px;text-align:right;white-space:nowrap;">
                <button type="button" onclick="openReviewDrawer({{ $p->id }})" style="padding:6px 14px;background:#1d4ed8;color:#fff;border:none;border-radius:999px;font-weight:600;font-size:0.82rem;cursor:pointer;">
                  Review
                </button>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="8" style="text-align:center;color:#64748b;padding:32px 12px;">
                Tidak ada usulan relasi yang sesuai filter.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Pagination --}}
    @if($proposals->total() > 0)
      <div class="pagination-wrapper" style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;flex-wrap:wrap;gap:12px;border-top:1px solid #f1f5f9;padding-top:16px;">
        <div style="color:#64748b;font-size:0.8rem;font-weight:600;">
          Menampilkan {{ $proposals->firstItem() }}–{{ $proposals->lastItem() }} dari {{ $proposals->total() }} usulan &bull; Halaman {{ $proposals->currentPage() }} / {{ $proposals->lastPage() }}
        </div>
        <div>{{ $proposals->links() }}</div>
      </div>
    @endif

  </div>
</div>

{{-- Backdrop --}}
<div id="rwBackdrop" class="rw-backdrop" onclick="closeAllOverlays()"></div>

{{-- Review Detail Slide-Over Drawer --}}
<div id="rwDrawer" class="rw-drawer" role="dialog" aria-modal="true">
  <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;">
    <div>
      <div id="drawerTitle" style="font-size:1.05rem;font-weight:700;color:#0f172a;">Review Proposal</div>
      <div id="drawerSubtitle" style="font-size:0.8rem;color:#64748b;">Memuat detail...</div>
    </div>
    <button type="button" onclick="closeAllOverlays()" style="background:#f1f5f9;border:none;border-radius:8px;width:32px;height:32px;cursor:pointer;font-weight:700;color:#475569;">✕</button>
  </div>
  <div id="drawerBody" style="padding:20px;overflow-y:auto;flex:1;font-size:0.88rem;color:#1e293b;"></div>
</div>

{{-- Create Manual Proposal Modal --}}
@if($canCreateProposal)
<div id="rwManualModal" class="rw-modal" role="dialog" aria-modal="true">
  <div style="padding:16px 20px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;">
    <div style="font-size:1.05rem;font-weight:700;color:#0f172a;">Create Manual Relationship Proposal</div>
    <button type="button" onclick="closeAllOverlays()" style="background:#f1f5f9;border:none;border-radius:8px;width:32px;height:32px;cursor:pointer;font-weight:700;color:#475569;">✕</button>
  </div>
  <form method="POST" action="{{ route('relations.proposals.store') }}" style="padding:20px;display:flex;flex-direction:column;gap:14px;">
    @csrf
    <div>
      <label style="display:block;font-size:0.78rem;font-weight:600;color:#475569;margin-bottom:4px;">Source Document *</label>
      <select name="source_document_id" class="rw-select" required>
        <option value="">-- Pilih Dokumen Sumber --</option>
        @foreach($sourceDocuments as $doc)
          <option value="{{ $doc->id }}">{{ $doc->doc_code }} — {{ $doc->title }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label style="display:block;font-size:0.78rem;font-weight:600;color:#475569;margin-bottom:4px;">Target Document *</label>
      <select name="target_document_id" class="rw-select" required>
        <option value="">-- Pilih Dokumen Target --</option>
        @foreach($targetDocuments as $doc)
          <option value="{{ $doc->id }}">{{ $doc->doc_code }} — {{ $doc->title }}</option>
        @endforeach
      </select>
    </div>
    <div>
      <label style="display:block;font-size:0.78rem;font-weight:600;color:#475569;margin-bottom:4px;">Proposed Relationship Type *</label>
      <select name="proposed_relation_type" class="rw-select" required>
        <option value="references">references</option>
        <option value="related">related</option>
        <option value="supersedes">supersedes</option>
      </select>
    </div>
    <div>
      <label style="display:block;font-size:0.78rem;font-weight:600;color:#475569;margin-bottom:4px;">Semantic Role (Opsional)</label>
      <select name="semantic_role" class="rw-select">
        <option value="">-- Tidak Ditentukan --</option>
        @foreach($semanticRoles as $sr)
          <option value="{{ $sr['value'] }}">{{ $sr['label'] }} ({{ $sr['compatible_relation_type'] }})</option>
        @endforeach
      </select>
    </div>
    <div>
      <label style="display:block;font-size:0.78rem;font-weight:600;color:#475569;margin-bottom:4px;">Evidence (Kutipan / Referensi Bagian Dokumen)</label>
      <textarea name="evidence" rows="2" class="rw-textarea" placeholder="Kutipan atau nomor bagian dokumen yang mendukung..."></textarea>
    </div>
    <div>
      <label style="display:block;font-size:0.78rem;font-weight:600;color:#475569;margin-bottom:4px;">Rationale</label>
      <textarea name="rationale" rows="2" class="rw-textarea" placeholder="Alasan operasional usulan hubungan ini..."></textarea>
    </div>
    <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:6px;">
      <button type="button" onclick="closeAllOverlays()" style="padding:8px 16px;background:#fff;border:1px solid #cbd5e1;border-radius:8px;font-weight:600;cursor:pointer;color:#64748b;">Batal</button>
      <button type="submit" style="padding:8px 18px;background:#1d4ed8;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;">Kirim Usulan</button>
    </div>
  </form>
</div>
@endif

<script>
const csrfToken = @json(csrf_token());
const baseProposalsUrl = @json(url('/relations/proposals'));
const baseOfficialArchiveUrl = @json(url('/relations/official'));

function closeAllOverlays() {
  document.getElementById('rwBackdrop').style.display = 'none';
  document.getElementById('rwDrawer').style.display = 'none';
  const modal = document.getElementById('rwManualModal');
  if (modal) modal.style.display = 'none';
}

function openManualModal() {
  closeAllOverlays();
  document.getElementById('rwBackdrop').style.display = 'block';
  document.getElementById('rwManualModal').style.display = 'block';
}

function escapeHtml(str) {
  if (str === null || str === undefined) return '';
  return String(str).replace(/[&<>"']/g, s => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[s]));
}

async function openReviewDrawer(proposalId) {
  closeAllOverlays();
  document.getElementById('rwBackdrop').style.display = 'block';
  document.getElementById('rwDrawer').style.display = 'flex';
  document.getElementById('drawerTitle').textContent = 'Review Proposal #' + proposalId;
  document.getElementById('drawerSubtitle').textContent = 'Memuat data dari server...';
  document.getElementById('drawerBody').innerHTML = '<p style="color:#64748b;">Loading...</p>';

  try {
    const res = await fetch(`${baseProposalsUrl}/${proposalId}`, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const data = await res.json();
    renderDrawer(data);
  } catch (err) {
    if (d.official_relation && !d.official_relation.archived_at && d.permissions.can_archive) {
    actionsHtml += `
      <div style="margin-top:16px;padding:14px;background:#fef2f2;border:1px solid #fecaca;border-radius:12px;">
        <div style="font-weight:700;color:#991b1b;margin-bottom:6px;">Official Relation #${d.official_relation.id} (${escapeHtml(d.official_relation.relation_type)}) — Aktif</div>
        <button type="button" onclick="confirmArchiveFromDrawer(${d.official_relation.id})" style="padding:8px 14px;background:#b91c1c;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:0.82rem;">
          Archive Official Relation
        </button>
      </div>
    `;
  }

  document.getElementById('drawerBody').innerHTML = `<div style="color:#b91c1c;background:#fef2f2;padding:12px;border-radius:8px;">Gagal memuat detail proposal (${escapeHtml(err.message)}).</div>`;
  }
}

function renderDrawer(d) {
  document.getElementById('drawerTitle').textContent = `Proposal #${d.id} — ${d.proposed_relation_type}`;
  document.getElementById('drawerSubtitle').textContent = `Status: ${d.status} | Origin: ${d.origin} | Conf: ${d.confidence ?? '-'}`;

  const provenanceHtml = d.provenance ? `
    <div style="margin-bottom:12px;padding:10px 12px;background:#f0f9ff;border:1px solid #bae6fd;border-radius:8px;font-size:0.8rem;color:#0c4a6e;">
      <div style="font-weight:700;margin-bottom:4px;">${escapeHtml(d.provenance.label)}</div>
      <div><strong>Sumber:</strong> ${escapeHtml(d.provenance.source_field)} (${escapeHtml(d.provenance.source_doc)} → ${escapeHtml(d.provenance.target_doc)}, tipe awal: <code>${escapeHtml(d.provenance.initial_type)}</code>)</div>
      <div><strong>Status Awal Import:</strong> ${escapeHtml(d.provenance.imported_status)} &bull; <strong>Waktu Import:</strong> ${escapeHtml(d.provenance.created_at ?? '-')}</div>
      <div style="margin-top:4px;color:#0369a1;">${escapeHtml(d.provenance.note)}</div>
    </div>
  ` : '';

  const historyHtml = (d.history || []).length === 0
    ? '<div style="color:#94a3b8;font-size:0.82rem;">Belum ada individual AuditLog keputusan MR/Director.</div>'
    : d.history.map(h => `
        <div style="border-left:2px solid #cbd5e1;padding-left:10px;margin-bottom:8px;">
          <div style="font-size:0.78rem;font-weight:700;color:#0f172a;">${escapeHtml(h.action)} <span style="font-weight:400;color:#64748b;">(${escapeHtml(h.timestamp)})</span></div>
          <div style="font-size:0.78rem;color:#475569;">Oleh: ${escapeHtml(h.actor_name)} | ${escapeHtml(h.previous ?? '-')} → ${escapeHtml(h.new ?? '-')}</div>
          ${h.note ? `<div style="font-size:0.8rem;color:#1e293b;margin-top:2px;">Note: "${escapeHtml(h.note)}"</div>` : ''}
          ${h.extra_evidence ? `<div style="font-size:0.78rem;color:#334155;">Extra Evidence: "${escapeHtml(h.extra_evidence)}"</div>` : ''}
        </div>
      `).join('');

  let actionsHtml = '';
  const isActive = d.status === 'pending_review' || d.status === 'clarification_needed';

  if (isActive && d.permissions.can_approve) {
    actionsHtml += `
      <div style="margin-top:18px;padding:16px;background:#f8fafc;border:1px solid #cbd5e1;border-radius:12px;">
        <div style="font-weight:700;color:#0f172a;margin-bottom:10px;">Keputusan MR / Director</div>

        <form id="approveForm" method="POST" action="${baseProposalsUrl}/${d.id}/approve" style="margin-bottom:12px;">
          <input type="hidden" name="_token" value="${csrfToken}">
          <label style="display:block;font-size:0.76rem;font-weight:600;color:#475569;margin-bottom:4px;">Final Relationship Type (Ubah jika perlu modifikasi)</label>
          <select id="finalTypeSelect" name="final_relation_type" class="rw-select" style="margin-bottom:8px;">
            <option value="references" ${d.proposed_relation_type === 'references' ? 'selected' : ''}>references</option>
            <option value="supersedes" ${d.proposed_relation_type === 'supersedes' ? 'selected' : ''}>supersedes</option>
            <option value="related" ${d.proposed_relation_type === 'related' ? 'selected' : ''}>related</option>
          </select>
          <label style="display:block;font-size:0.76rem;font-weight:600;color:#475569;margin-bottom:4px;">Final Semantic Role (Opsional)</label>
          <select id="finalSemanticRoleSelect" name="final_semantic_role" class="rw-select" style="margin-bottom:8px;">
            <option value="">-- Tidak Ditentukan --</option>
            @foreach($semanticRoles as $sr)
              <option value="{{ $sr['value'] }}" ${d.semantic_role === '{{ $sr['value'] }}' ? 'selected' : ''}>{{ $sr['label'] }} ({{ $sr['compatible_relation_type'] }})</option>
            @endforeach
          </select>
          <label style="display:block;font-size:0.76rem;font-weight:600;color:#475569;margin-bottom:4px;">Review Note (wajib jika tipe diubah)</label>
          <textarea id="approveNote" name="review_note" rows="2" class="rw-textarea" placeholder="Catatan persetujuan / alasan perubahan tipe..."></textarea>
          <button type="button" onclick="submitApprove('${escapeHtml(d.proposed_relation_type)}')" style="margin-top:8px;width:100%;padding:9px 14px;background:#15803d;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;">
            Approve Official Relation
          </button>
        </form>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
          ${d.status === 'pending_review' && d.permissions.can_clarify ? `
          <form id="clarifyForm" method="POST" action="${baseProposalsUrl}/${d.id}/clarify">
            <input type="hidden" name="_token" value="${csrfToken}">
            <textarea id="clarifyNote" name="review_note" rows="2" class="rw-textarea" placeholder="Pertanyaan klarifikasi untuk Kabag..." required></textarea>
            <button type="button" onclick="confirmAction('clarifyForm', 'clarifyNote', 'Kirim permintaan klarifikasi?')" style="margin-top:6px;width:100%;padding:8px;background:#ea580c;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:0.82rem;">
              Request Clarification
            </button>
          </form>
          ` : ''}

          <form id="rejectForm" method="POST" action="${baseProposalsUrl}/${d.id}/reject">
            <input type="hidden" name="_token" value="${csrfToken}">
            <textarea id="rejectNote" name="review_note" rows="2" class="rw-textarea" placeholder="Alasan penolakan (wajib)..." required></textarea>
            <button type="button" onclick="confirmAction('rejectForm', 'rejectNote', 'Tolak usulan relasi ini?')" style="margin-top:6px;width:100%;padding:8px;background:#dc2626;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:0.82rem;">
              Reject Proposal
            </button>
          </form>
        </div>
      </div>
    `;
  }

  if (d.status === 'clarification_needed' && d.permissions.can_respond) {
    actionsHtml += `
      <div style="margin-top:18px;padding:16px;background:#fff7ed;border:1px solid #fdba74;border-radius:12px;">
        <div style="font-weight:700;color:#9a3412;margin-bottom:6px;">Permintaan Klarifikasi</div>
        <div style="font-size:0.84rem;color:#7c2d12;margin-bottom:10px;">"${escapeHtml(d.review_note || '-')}"</div>
        <form method="POST" action="${baseProposalsUrl}/${d.id}/respond">
          <input type="hidden" name="_token" value="${csrfToken}">
          <label style="display:block;font-size:0.76rem;font-weight:600;color:#7c2d12;margin-bottom:4px;">Jawaban Klarifikasi * (tidak menimpa evidence/rationale asli)</label>
          <textarea name="response_note" rows="2" class="rw-textarea" required placeholder="Jelaskan dasar operasional atau bagian dokumen terkait..."></textarea>
          <label style="display:block;font-size:0.76rem;font-weight:600;color:#7c2d12;margin:8px 0 4px;">Additional Evidence (opsional)</label>
          <textarea name="additional_evidence" rows="2" class="rw-textarea" placeholder="Kutipan tambahan jika ada..."></textarea>
          <button type="submit" style="margin-top:8px;width:100%;padding:9px;background:#c2410c;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;">
            Kirim Jawaban Klarifikasi
          </button>
        </form>
      </div>
    `;
  }

  if (d.official_relation && !d.official_relation.archived_at && d.permissions.can_archive) {
    actionsHtml += `
      <div style="margin-top:16px;padding:14px;background:#fef2f2;border:1px solid #fecaca;border-radius:12px;">
        <div style="font-weight:700;color:#991b1b;margin-bottom:6px;">Official Relation #${d.official_relation.id} (${escapeHtml(d.official_relation.relation_type)}) — Aktif</div>
        <button type="button" onclick="confirmArchiveFromDrawer(${d.official_relation.id})" style="padding:8px 14px;background:#b91c1c;color:#fff;border:none;border-radius:8px;font-weight:600;cursor:pointer;font-size:0.82rem;">
          Archive Official Relation
        </button>
      </div>
    `;
  }

  document.getElementById('drawerBody').innerHTML = `
    <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:14px;">
      <div style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
        <div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase;">Source Document</div>
        <div style="font-weight:700;color:#0f172a;margin-top:4px;">${escapeHtml(d.source.doc_code)}</div>
        <div style="font-size:0.82rem;color:#334155;margin:2px 0 6px;">${escapeHtml(d.source.title)}</div>
        <div style="font-size:0.76rem;color:#64748b;">Dept: ${escapeHtml(d.source.department)} &bull; <a href="${d.source.url}" target="_blank" style="color:#2563eb;font-weight:600;">Detail ↗</a></div>
      </div>
      <div style="padding:12px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:10px;">
        <div style="font-size:0.72rem;font-weight:700;color:#64748b;text-transform:uppercase;">Target Document</div>
        <div style="font-weight:700;color:#0f172a;margin-top:4px;">${escapeHtml(d.target.doc_code)}</div>
        <div style="font-size:0.82rem;color:#334155;margin:2px 0 6px;">${escapeHtml(d.target.title)}</div>
        <div style="font-size:0.76rem;color:#64748b;">Dept: ${escapeHtml(d.target.department)} &bull; <a href="${d.target.url}" target="_blank" style="color:#2563eb;font-weight:600;">Detail ↗</a></div>
      </div>
    </div>

    <div style="margin-bottom:12px;font-size:0.82rem;color:#475569;">
      <strong>Semantic Role:</strong> ${d.semantic_role_label ? `<span style="color:#0f766e;font-weight:600;">${escapeHtml(d.semantic_role_label)}</span>` : 'Unassigned'}
      ${d.semantic_role_description ? `<div style="font-size:0.78rem;color:#64748b;margin-top:2px;">${escapeHtml(d.semantic_role_description)}</div>` : ''}
    </div>

    <div style="margin-bottom:12px;font-size:0.82rem;color:#475569;">
      <strong>Proposed By:</strong> ${escapeHtml(d.proposed_by_name)} &bull; <strong>Created:</strong> ${escapeHtml(d.created_at ?? '-')}
      ${d.reviewed_by_name ? `<br><strong>Last Reviewed By:</strong> ${escapeHtml(d.reviewed_by_name)} (${escapeHtml(d.reviewed_at ?? '-')})` : ''}
    </div>

    <div style="margin-bottom:12px;">
      <div style="font-size:0.75rem;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:4px;">Original Evidence</div>
      <div style="padding:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:0.83rem;color:#1e293b;">${escapeHtml(d.evidence || '(Tidak ada kutipan)')}</div>
    </div>

    <div style="margin-bottom:12px;">
      <div style="font-size:0.75rem;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:4px;">Original Rationale</div>
      <div style="padding:10px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;font-size:0.83rem;color:#1e293b;">${escapeHtml(d.rationale || '(Tidak ada rationale)')}</div>
    </div>

    <div style="margin-bottom:12px;">
      <div style="font-size:0.75rem;font-weight:700;color:#475569;text-transform:uppercase;margin-bottom:6px;">Review History (Provenance &amp; audit_logs)</div>
      ${provenanceHtml}
      ${historyHtml}
    </div>

    ${actionsHtml}
  `;
}

const rwI18n = {{ \Illuminate\Support\Js::from([
  'sourceDoc'       => \App\Support\UiLocale::t('labels.source_document', 'Source Document'),
  'targetDoc'       => \App\Support\UiLocale::t('labels.target_document', 'Target Document'),
  'semanticRole'    => \App\Support\UiLocale::t('labels.semantic_role', 'Semantic Role'),
  'unassigned'      => \App\Support\UiLocale::t('graph.unassigned', 'Unassigned'),
  'origEvidence'    => \App\Support\UiLocale::t('proposals.original_evidence', 'Original Evidence'),
  'origRationale'   => \App\Support\UiLocale::t('proposals.original_rationale', 'Original Rationale'),
  'reviewHistory'   => \App\Support\UiLocale::t('proposals.review_history', 'Review History (Provenance & audit_logs)'),
  'noteRequired'    => \App\Support\UiLocale::t('proposals.note_required', 'Catatan Wajib'),
  'confirmApprove'  => \App\Support\UiLocale::t('proposals.confirm_approve', 'Setujui Hubungan Resmi?'),
  'confirmYes'      => \App\Support\UiLocale::t('alerts.confirm_yes', 'Ya, Approve'),
  'confirmCancel'   => \App\Support\UiLocale::t('alerts.confirm_cancel', 'Batal'),
]) }};

function submitApprove(originalType) {
  const finalType = document.getElementById('finalTypeSelect').value;
  const note = document.getElementById('approveNote').value.trim();
  if (finalType !== originalType && !note) {
    Swal.fire({ icon: 'warning', title: rwI18n.noteRequired, text: 'Isi Review Note ketika mengubah relationship type.' });
    return;
  }
  Swal.fire({
    icon: 'question',
    title: rwI18n.confirmApprove,
    text: finalType !== originalType ? `Tipe diubah dari ${originalType} menjadi ${finalType}.` : `Tipe hubungan: ${finalType}.`,
    showCancelButton: true,
    confirmButtonText: rwI18n.confirmYes,
    cancelButtonText: rwI18n.confirmCancel
  }).then(r => { if (r.isConfirmed) document.getElementById('approveForm').submit(); });
}

function confirmAction(formId, noteId, titleText) {
  const note = document.getElementById(noteId).value.trim();
  if (!note) {
    Swal.fire({ icon: 'warning', title: rwI18n.noteRequired, text: 'Harap isi catatan / alasan terlebih dahulu.' });
    return;
  }
  Swal.fire({
    icon: 'warning',
    title: titleText,
    showCancelButton: true,
    confirmButtonText: 'Ya, Lanjutkan',
    cancelButtonText: 'Batal'
  }).then(r => { if (r.isConfirmed) document.getElementById(formId).submit(); });
}

function confirmArchiveFromDrawer(relationId) {
  Swal.fire({
    icon: 'warning',
    title: 'Archive Official Relationship?',
    input: 'textarea',
    inputLabel: 'Alasan Archive (Wajib)',
    inputPlaceholder: 'Tuliskan alasan pengarsipan...',
    showCancelButton: true,
    confirmButtonText: 'Ya, Archive',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#b91c1c',
    preConfirm: (val) => {
      if (!val || !val.trim()) {
        Swal.showValidationMessage('Alasan archive wajib diisi.');
        return false;
      }
      return val.trim();
    }
  }).then((res) => {
    if (res.isConfirmed) {
      const f = document.createElement('form');
      f.method = 'POST';
      f.action = `${baseOfficialArchiveUrl}/${relationId}/archive`;
      f.innerHTML = `<input type="hidden" name="_token" value="${csrfToken}"><input type="hidden" name="archive_reason" value="${escapeHtml(res.value)}">`;
      document.body.appendChild(f);
      f.submit();
    }
  });
}
</script>
@endsection
