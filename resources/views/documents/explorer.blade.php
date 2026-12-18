@extends('layouts.iso')

@section('title', 'Document Explorer — Master Inventory')

@section('content')
<style>
  @media (min-width: 640px) {
    .pagination-wrapper nav > div:first-child { display: none !important; }
    .exp-search-col { grid-column: span 2; }
  }
  @media (max-width: 639px) {
    .pagination-wrapper nav > div:last-child { display: none !important; }
    .exp-card { padding: 14px !important; }
  }
  .exp-table-wrap { width: 100%; max-width: 100%; overflow-x: auto; -webkit-overflow-scrolling: touch; }
  .pagination-wrapper { max-width: 100%; overflow-x: auto; }
  .pagination-wrapper nav p { display: none !important; }
  .pagination-wrapper nav > div:last-child { display: flex !important; justify-content: flex-end !important; }
  .pagination-wrapper nav span.relative.z-0 {
    display: inline-flex !important; gap: 8px !important; box-shadow: none !important; background: transparent !important; border: none !important;
  }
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
  .exp-input, .exp-select {
    width: 100%; height: 40px; padding: 0 12px; border: 1px solid #cbd5e1; border-radius: 8px;
    font-size: 0.875rem; box-sizing: border-box; background: #fff; color: #0f172a; outline: none;
  }
  .exp-input:focus, .exp-select:focus {
    border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29,78,216,0.12);
  }
  .summary-grid {
    display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; margin-bottom: 20px;
  }
  .summary-card {
    background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px 16px;
  }
  .summary-label {
    font-size: 0.75rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.04em; color: #64748b; margin-bottom: 6px;
  }
  .summary-value {
    font-size: 1.5rem; font-weight: 700; color: #0f172a; line-height: 1.2;
  }
  .badge-pill {
    display: inline-flex; align-items: center; padding: 3px 8px; border-radius: 999px; font-size: 0.74rem; font-weight: 600; white-space: nowrap;
  }
</style>

<div style="width:100%;max-width:none;margin:0;padding:0;box-sizing:border-box;">
  <div class="exp-card" style="background:#fff;border-radius:16px;padding:24px;box-shadow:0 8px 24px rgba(20,40,80,0.04);min-width:0;max-width:100%;box-sizing:border-box;">

    {{-- Header --}}
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
      <div>
        <h2 style="margin:0;font-size:1.35rem;font-weight:700;color:#0f172a;">{{ \App\Support\UiLocale::t('pages.explorer_title', 'Master Document Inventory') }}</h2>
        <p style="margin:4px 0 0;font-size:0.86rem;color:#64748b;">
          {{ \App\Support\UiLocale::t('pages.explorer_subtitle', 'Document Explorer read-only untuk inventaris dokumen, versi aktif, kelengkapan file/teks, dan relasi historis.') }}
        </p>
      </div>
      <div style="display:flex;gap:8px;align-items:center;">
        <a href="{{ route('documents.index') }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#f8fafc;color:#334155;border:1px solid #cbd5e1;border-radius:999px;font-weight:600;text-decoration:none;font-size:0.85rem;">
          {{ \App\Support\UiLocale::t('labels.legacy_list', 'Daftar Dokumen Lama') }}
        </a>
      </div>
    </div>

    {{-- Summary Cards --}}
    <div class="summary-grid">
      <div class="summary-card">
        <div class="summary-label">{{ \App\Support\UiLocale::t('labels.total_documents', 'Total Documents') }}</div>
        <div class="summary-value">{{ number_format($summary['total_documents']) }}</div>
      </div>
      <div class="summary-card" style="border-color:#bbf7d0;background:#f0fdf4;">
        <div class="summary-label" style="color:#166534;">{{ \App\Support\UiLocale::t('labels.approved_active', 'Approved Active') }}</div>
        <div class="summary-value" style="color:#15803d;">{{ number_format($summary['approved_active']) }}</div>
      </div>
      @if($canViewNoVersion)
      <div class="summary-card" style="border-color:#fecaca;background:#fef2f2;">
        <div class="summary-label" style="color:#991b1b;">{{ \App\Support\UiLocale::t('labels.no_version', 'No Version') }}</div>
        <div class="summary-value" style="color:#b91c1c;">{{ number_format($summary['no_version']) }}</div>
      </div>
      @endif
      <div class="summary-card" style="border-color:#bfdbfe;background:#eff6ff;">
        <div class="summary-label" style="color:#1e40af;">{{ \App\Support\UiLocale::t('labels.historical_links', 'Historical Related Links') }}</div>
        <div class="summary-value" style="color:#1d4ed8;">{{ number_format($summary['with_historical_links']) }}</div>
      </div>
      <div class="summary-card" style="border-color:#fde68a;background:#fffbeb;">
        <div class="summary-label" style="color:#92400e;">Without Extracted Text</div>
        <div class="summary-value" style="color:#b45309;">{{ number_format($summary['without_extracted_text']) }}</div>
      </div>
    </div>

    {{-- Multi-Criteria Filter Form --}}
    <form method="get" action="{{ route('documents.explorer') }}" style="margin-bottom:20px;padding:16px;background:#f8fafc;border-radius:12px;border:1px solid #e2e8f0;">
      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(180px, 1fr));gap:10px;align-items:end;">

        <div class="exp-search-col" style="min-width:0;">
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('explorer.search_label', 'Cari (Kode / Judul / Isi Aktif)') }}</label>
          <input type="text" name="search" class="exp-input" placeholder="{{ \App\Support\UiLocale::t('explorer.search_placeholder', 'Ketik kode, judul, atau kata kunci...') }}" value="{{ $filters['search'] ?? '' }}">
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.department', 'Departemen') }}</label>
          <select name="department" class="exp-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_departments', '-- Semua Departemen --') }}</option>
            @foreach($departments as $dept)
              <option value="{{ $dept->code }}" {{ ($filters['department'] ?? '') == $dept->code || ($filters['department'] ?? '') == (string)$dept->id ? 'selected' : '' }}>
                {{ $dept->code }} - {{ \App\Support\UiLocale::department($dept->code, $dept->name) }}
              </option>
            @endforeach
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.category', 'Kategori') }}</label>
          <select name="category" class="exp-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_categories', '-- Semua Kategori --') }}</option>
            @foreach($categories as $cat)
              <option value="{{ $cat->code }}" {{ ($filters['category'] ?? '') == $cat->code || ($filters['category'] ?? '') == (string)$cat->id ? 'selected' : '' }}>
                {{ $cat->code }} - {{ \App\Support\UiLocale::category($cat->code, $cat->name) }}
              </option>
            @endforeach
            <option value="none" {{ ($filters['category'] ?? '') === 'none' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('labels.no_category', 'Tanpa Kategori') }}</option>
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('explorer.version_status', 'Status Versi') }}</label>
          <select name="version_status" class="exp-select">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_statuses', '-- Semua Status --') }}</option>
            <option value="approved" {{ ($filters['version_status'] ?? '') === 'approved' ? 'selected' : '' }}>{{ \App\Support\UiLocale::status('approved', 'Approved') }}</option>
            @if($canViewNoVersion)
              <option value="no_version" {{ ($filters['version_status'] ?? '') === 'no_version' ? 'selected' : '' }}>{{ \App\Support\UiLocale::status('no_version', 'No Version') }}</option>
            @endif
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('explorer.pdf_registered', 'PDF Path Terdaftar') }}</label>
          <select name="pdf_registered" class="exp-select">
            <option value="">-- {{ \App\Support\UiLocale::t('labels.all', 'Semua') }} --</option>
            <option value="yes" {{ ($filters['pdf_registered'] ?? '') === 'yes' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.registered', 'Terdaftar') }}</option>
            <option value="no" {{ ($filters['pdf_registered'] ?? '') === 'no' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.not_registered', 'Belum Ada') }}</option>
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('explorer.pdf_exists', 'Status Fisik PDF') }}</label>
          <select name="pdf_exists" class="exp-select">
            <option value="">-- {{ \App\Support\UiLocale::t('labels.all', 'Semua') }} --</option>
            <option value="exists" {{ in_array($filters['pdf_exists'] ?? '', ['exists', 'yes'], true) ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.pdf_found', 'Terdaftar & File Ditemukan') }}</option>
            <option value="missing" {{ ($filters['pdf_exists'] ?? '') === 'missing' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.pdf_missing', 'Terdaftar, File Hilang') }}</option>
            <option value="unregistered" {{ ($filters['pdf_exists'] ?? '') === 'unregistered' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.pdf_unregistered', 'PDF Path Belum Terdaftar') }}</option>
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('explorer.text_availability', 'Ketersediaan Teks') }}</label>
          <select name="text_availability" class="exp-select">
            <option value="">-- {{ \App\Support\UiLocale::t('labels.all', 'Semua') }} --</option>
            <option value="yes" {{ ($filters['text_availability'] ?? '') === 'yes' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.has_text', 'Ada Teks') }}</option>
            <option value="no" {{ ($filters['text_availability'] ?? '') === 'no' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.no_text', 'Tanpa Teks') }}</option>
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.historical_links', 'Historical Links') }}</label>
          <select name="has_links" class="exp-select">
            <option value="">-- {{ \App\Support\UiLocale::t('labels.all', 'Semua') }} --</option>
            <option value="yes" {{ ($filters['has_links'] ?? '') === 'yes' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.has_links', 'Memiliki Links') }}</option>
            <option value="no" {{ ($filters['has_links'] ?? '') === 'no' ? 'selected' : '' }}>{{ \App\Support\UiLocale::t('explorer.no_links', 'Tanpa Links') }}</option>
          </select>
        </div>

        <div>
          <label style="display:block;font-size:0.75rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.per_page', 'Per Halaman') }}</label>
          <select name="per_page" class="exp-select">
            @foreach([25, 50, 100] as $pp)
              <option value="{{ $pp }}" {{ (int)($filters['per_page'] ?? 25) === $pp ? 'selected' : '' }}>{{ $pp }}</option>
            @endforeach
          </select>
        </div>

        <div style="display:flex;gap:8px;align-items:center;">
          <label style="display:inline-flex;align-items:center;gap:6px;font-size:0.8rem;color:#334155;cursor:pointer;">
            <input type="hidden" name="include_content" value="0">
            <input type="checkbox" name="include_content" value="1" {{ ($filters['include_content'] ?? '1') !== '0' ? 'checked' : '' }}>
            {{ \App\Support\UiLocale::t('explorer.include_content', 'Cari isi aktif') }}
          </label>
        </div>

        <div style="display:flex;gap:8px;">
          <button type="submit" style="height:40px;padding:0 20px;background:#1d4ed8;color:#fff;border:1px solid #1d4ed8;border-radius:8px;font-weight:600;font-size:0.875rem;cursor:pointer;">
            {{ \App\Support\UiLocale::t('labels.filter', 'Filter') }}
          </button>
          <a href="{{ route('documents.explorer') }}" style="display:inline-flex;align-items:center;justify-content:center;height:40px;padding:0 16px;background:#fff;color:#64748b;border:1px solid #cbd5e1;border-radius:8px;font-weight:600;font-size:0.875rem;text-decoration:none;">
            {{ \App\Support\UiLocale::t('labels.reset', 'Reset') }}
          </a>
        </div>

      </div>
    </form>

    {{-- Inventory Table --}}
    <div class="exp-table-wrap">
      <table style="width:100%;border-collapse:collapse;min-width:1050px;">
        <thead>
          <tr style="text-align:left;border-bottom:2px solid #e2e8f0;background:#f8fafc;">
            <th style="padding:12px;font-size:0.78rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.doc_code', 'Doc Code') }}</th>
            <th style="padding:12px;font-size:0.78rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.doc_title', 'Title') }}</th>
            <th style="padding:12px;font-size:0.78rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.category', 'Category') }}</th>
            <th style="padding:12px;font-size:0.78rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.department', 'Department') }}</th>
            <th style="padding:12px;font-size:0.78rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.active_version', 'Active Version') }}</th>
            <th style="padding:12px;font-size:0.78rem;font-weight:700;color:#334155;text-transform:uppercase;">{{ \App\Support\UiLocale::t('labels.readiness', 'Readiness') }}</th>
            <th style="padding:12px;font-size:0.78rem;font-weight:700;color:#334155;text-transform:uppercase;text-align:right;">{{ \App\Support\UiLocale::t('labels.action', 'Action') }}</th>
          </tr>
        </thead>
        <tbody>
          @forelse($docs as $d)
            @php
              $ver = $d->activeVersion;
              $cat = $d->categoryRecord;
              $hasText = $ver && ((int)($ver->has_plain_text ?? 0) === 1 || (int)($ver->has_pasted_text ?? 0) === 1);
            @endphp
            <tr style="border-bottom:1px solid #f1f5f9;">
              <td style="padding:10px 12px;font-weight:600;color:#0f172a;font-family:Consolas,Monaco,monospace;font-size:0.88rem;white-space:nowrap;">
                {{ $d->doc_code }}
              </td>
              <td style="padding:10px 12px;max-width:340px;">
                <a href="{{ route('documents.show', $d->id) }}" style="color:#2563eb;text-decoration:none;font-weight:600;font-size:0.9rem;">
                  {{ $d->title }}
                </a>
              </td>
              <td style="padding:10px 12px;">
                @if($cat)
                  <span class="badge-pill" style="background:#eef2ff;color:#3730a3;">{{ $cat->code }}</span>
                @else
                  <span class="badge-pill" style="background:#f1f5f9;color:#64748b;">NONE</span>
                @endif
              </td>
              <td style="padding:10px 12px;">
                <span class="badge-pill" style="background:#f1f5f9;color:#334155;">{{ $d->department->code ?? '-' }}</span>
              </td>
              <td style="padding:10px 12px;white-space:nowrap;">
                @if($ver)
                  <span style="font-weight:600;color:#0f172a;font-size:0.86rem;">{{ $ver->version_label }}</span>
                  <span class="badge-pill" style="margin-left:4px;background:{{ $ver->status === 'approved' ? '#dcfce7' : '#fef3c7' }};color:{{ $ver->status === 'approved' ? '#166534' : '#92400e' }};">
                    {{ \App\Support\UiLocale::status($ver->status, ucfirst($ver->status)) }}
                  </span>
                @else
                  <span class="badge-pill" style="background:#fee2e2;color:#991b1b;">{{ \App\Support\UiLocale::status('no_version', 'NO_VERSION') }}</span>
                @endif
              </td>
              <td style="padding:10px 12px;">
                <div style="display:flex;gap:4px;flex-wrap:wrap;">
                  @if($d->pdf_state === 'exists')
                    <span class="badge-pill" style="background:#dcfce7;color:#166534;">PDF: Ditemukan</span>
                  @elseif($d->pdf_state === 'missing')
                    <span class="badge-pill" style="background:#fee2e2;color:#991b1b;">PDF: File Hilang</span>
                  @else
                    <span class="badge-pill" style="background:#f1f5f9;color:#64748b;">PDF: Belum Terdaftar</span>
                  @endif
                  <span class="badge-pill" style="background:{{ $hasText ? '#dbeafe' : '#fef3c7' }};color:{{ $hasText ? '#1e40af' : '#92400e' }};">
                    Text: {{ $hasText ? 'Yes' : 'No' }}
                  </span>
                  @if($d->historical_links_count > 0)
                    <span class="badge-pill" style="background:#f3e8ff;color:#6b21a8;">
                      Links: {{ $d->historical_links_count }}
                    </span>
                  @endif
                </div>
              </td>
              <td style="padding:10px 12px;text-align:right;white-space:nowrap;">
                <a href="{{ route('documents.show', $d->id) }}" style="display:inline-block;padding:6px 14px;background:#1d4ed8;color:#fff;border-radius:999px;font-weight:600;text-decoration:none;font-size:0.82rem;">
                  Detail
                </a>
              </td>
            </tr>
          @empty
            <tr>
              <td colspan="7" style="text-align:center;color:#64748b;padding:32px 12px;">
                Tidak ada dokumen yang sesuai dengan filter.
              </td>
            </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Pagination --}}
    @if($docs->total() > 0)
      <div class="pagination-wrapper" style="display:flex;justify-content:space-between;align-items:center;margin-top:20px;flex-wrap:wrap;gap:12px;border-top:1px solid #f1f5f9;padding-top:16px;">
        <div style="color:#64748b;font-size:0.8rem;font-weight:600;">
          Menampilkan {{ $docs->firstItem() }}–{{ $docs->lastItem() }} dari {{ $docs->total() }} dokumen &bull; Halaman {{ $docs->currentPage() }} / {{ $docs->lastPage() }}
        </div>
        <div>
          {{ $docs->links() }}
        </div>
      </div>
    @endif

  </div>
</div>
@endsection
