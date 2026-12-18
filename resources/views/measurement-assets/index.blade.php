@extends('layouts.iso')

@section('title', \App\Support\UiLocale::t('admin.measurement_assets_title', 'Monitoring & Measuring Resources'))

@section('content')
<style>
  /* Clean pagination styles */
  @media (min-width: 640px) {
      .pagination-wrapper nav > div:first-child { display: none !important; }
  }
  @media (max-width: 639px) {
      .pagination-wrapper nav > div:last-child { display: none !important; }
  }
  .pagination-wrapper nav p { display: none !important; }
  .pagination-wrapper nav > div:last-child {
      display: flex !important;
      justify-content: flex-end !important;
  }
  .pagination-wrapper nav span.relative.z-0 {
      display: inline-flex !important;
      gap: 8px !important;
      box-shadow: none !important;
      background: transparent !important;
      border: none !important;
  }
  .pagination-wrapper nav span.relative.z-0 a,
  .pagination-wrapper nav span.relative.z-0 span[aria-disabled="true"] > span,
  .pagination-wrapper nav span.relative.z-0 span.cursor-default {
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      width: 36px !important;
      height: 36px !important;
      padding: 0 !important;
      font-size: 0.85rem !important;
      font-weight: 600 !important;
      border: 1px solid #e2e8f0 !important;
      border-radius: 50% !important;
      background-color: #f8fafc !important;
      color: #64748b !important;
      text-decoration: none !important;
      transition: all 0.15s ease-in-out !important;
      box-sizing: border-box !important;
  }
  .pagination-wrapper nav span.relative.z-0 span[aria-current="page"] > span {
      display: inline-flex !important;
      align-items: center !important;
      justify-content: center !important;
      width: 36px !important;
      height: 36px !important;
      padding: 0 !important;
      font-size: 0.85rem !important;
      font-weight: 700 !important;
      border: 1px solid #1d4ed8 !important;
      border-radius: 50% !important;
      background-color: #1d4ed8 !important;
      color: #ffffff !important;
      box-shadow: 0 4px 12px rgba(29, 78, 216, 0.2) !important;
      box-sizing: border-box !important;
  }
  .pagination-wrapper nav span.relative.z-0 a:hover {
      border-color: #cbd5e1 !important;
      background-color: #e2e8f0 !important;
      color: #0f172a !important;
      transform: translateY(-1px);
  }

  /* Modern Inputs and Selects */
  .input-modern {
      width: 100%;
      height: 42px;
      padding: 0 14px;
      border: 1px solid #cbd5e1 !important;
      border-radius: 8px !important;
      font-size: 0.9rem;
      box-sizing: border-box;
      outline: none;
      background-color: #ffffff;
      transition: all 0.15s ease-in-out !important;
  }
  .input-modern:hover { border-color: #94a3b8 !important; }
  .input-modern:focus {
      border-color: #1d4ed8 !important;
      box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.15);
  }

  .select-modern {
      width: 100%;
      height: 42px;
      padding: 0 40px 0 14px !important;
      border: 1px solid #cbd5e1 !important;
      border-radius: 8px !important;
      font-size: 0.9rem;
      box-sizing: border-box;
      outline: none;
      color: #0f172a;
      background-color: #ffffff;
      cursor: pointer;
      appearance: none !important;
      -webkit-appearance: none !important;
      -moz-appearance: none !important;
      background-image: url("data:image/svg+xml;charset=UTF-8,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%2364748b' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") !important;
      background-repeat: no-repeat !important;
      background-position: right 14px center !important;
      background-size: 16px !important;
      transition: all 0.15s ease-in-out !important;
  }
  .select-modern:hover {
      border-color: #94a3b8 !important;
      background-color: #f8fafc;
  }
  .select-modern:focus {
      border-color: #1d4ed8 !important;
      box-shadow: 0 0 0 3px rgba(29, 78, 216, 0.15);
      background-color: #ffffff;
  }

  /* Badge Styles */
  .badge-remaining {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 4px 10px;
      border-radius: 9999px;
      font-size: 0.82rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.02em;
  }
  .badge-remaining.overdue {
      background-color: #fef2f2;
      color: #dc2626;
      border: 1px solid #fee2e2;
  }
  .badge-remaining.orange {
      background-color: #fff7ed;
      color: #ea580c;
      border: 1px solid #ffedd5;
  }
  .badge-remaining.yellow {
      background-color: #fefce8;
      color: #ca8a04;
      border: 1px solid #fef9c3;
  }
  .badge-remaining.green {
      background-color: #f0fdf4;
      color: #16a34a;
      border: 1px solid #dcfce7;
  }
  .badge-remaining.none {
      background-color: #f1f5f9;
      color: #64748b;
      border: 1px solid #e2e8f0;
  }

  .badge-status {
      display: inline-block;
      padding: 3px 8px;
      border-radius: 6px;
      font-size: 0.8rem;
      font-weight: 600;
      text-align: center;
  }
  .badge-status.active { background-color: #dcfce7; color: #15803d; }
  .badge-status.under-calibration { background-color: #dbeafe; color: #1d4ed8; }
  .badge-status.inactive { background-color: #f1f5f9; color: #475569; }
  .badge-status.retired { background-color: #e2e8f0; color: #1e293b; }

  /* KPI Cards grid */
  .kpi-grid {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
      gap: 16px;
      margin-bottom: 24px;
  }
  .kpi-card {
      background: #fff;
      border-radius: 12px;
      padding: 20px;
      border: 1px solid #e2e8f0;
      box-shadow: 0 1px 3px rgba(0,0,0,0.02);
      display: flex;
      align-items: center;
      gap: 16px;
      transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .kpi-card:hover {
      transform: translateY(-2px);
      box-shadow: 0 4px 12px rgba(0,0,0,0.04);
  }
  .kpi-icon {
      width: 48px;
      height: 48px;
      border-radius: 10px;
      display: flex;
      align-items: center;
      justify-content: center;
  }
  .kpi-icon span { font-size: 26px; }
  .kpi-value { font-size: 1.6rem; font-weight: 700; color: #0f172a; margin: 0; line-height: 1.2; }
  .kpi-label { font-size: 0.82rem; font-weight: 600; color: #64748b; margin: 0; text-transform: uppercase; letter-spacing: 0.02em; }
</style>

<div style="width:100%;max-width:none;margin:0;padding:0;box-sizing:border-box;">

  {{-- Header Area --}}
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;flex-wrap:wrap;gap:12px;">
    <div>
      <h2 style="margin:0;font-size:1.35rem;font-weight:600;color:#0f172a;">
        Master Register Alat Ukur & Pemantauan
      </h2>
      <p style="margin:4px 0 0 0;font-size:0.85rem;color:#64748b;font-weight:500;">
        ISO 9001:2015 Clause 7.1.5 — Monitoring & Measuring Resources
      </p>
    </div>
    <div>
      <a class="btn btn-primary" href="{{ route('measurement-assets.create') }}" style="display:inline-flex;align-items:center;gap:6px;padding:8px 18px;background:#1d4ed8;color:#ffffff;border-radius:999px;font-weight:600;text-decoration:none;font-size:0.88rem;border:1px solid #1d4ed8;transition:0.15s;" onmouseover="this.style.background='#1e40af'" onmouseout="this.style.background='#1d4ed8'">
        <span class="material-symbols-outlined" style="font-size:18px;">add</span> Tambah Alat Ukur
      </a>
    </div>
  </div>

  {{-- Top KPI Cards --}}
  <div class="kpi-grid">
    {{-- Card 1: Total --}}
    <div class="kpi-card">
      <div class="kpi-icon" style="background:#eff6ff;color:#2563eb;">
        <span class="material-symbols-outlined">devices</span>
      </div>
      <div>
        <p class="kpi-value">{{ $totalCount }}</p>
        <p class="kpi-label">Total Alat Ukur</p>
      </div>
    </div>

    {{-- Card 2: Overdue --}}
    <div class="kpi-card">
      <div class="kpi-icon" style="background:#fef2f2;color:#dc2626;">
        <span class="material-symbols-outlined">warning</span>
      </div>
      <div>
        <p class="kpi-value">{{ $overdueCount }}</p>
        <p class="kpi-label">Terlambat Kalibrasi</p>
      </div>
    </div>

    {{-- Card 3: Due within 30 days --}}
    <div class="kpi-card">
      <div class="kpi-icon" style="background:#fff7ed;color:#ea580c;">
        <span class="material-symbols-outlined">schedule</span>
      </div>
      <div>
        <p class="kpi-value">{{ $dueSoonCount }}</p>
        <p class="kpi-label">Jatuh Tempo &lt; 30 Hari</p>
      </div>
    </div>

    {{-- Card 4: Under Calibration --}}
    <div class="kpi-card">
      <div class="kpi-icon" style="background:#f0f9ff;color:#0284c7;">
        <span class="material-symbols-outlined">build</span>
      </div>
      <div>
        <p class="kpi-value">{{ $underCalibrationCount }}</p>
        <p class="kpi-label">Sedang Dikalibrasi</p>
      </div>
    </div>
  </div>

  {{-- Filters Card --}}
  <div style="background:#fff;border-radius:16px;padding:20px;box-shadow:0 8px 24px rgba(20,40,80,0.02);border:1px solid #e2e8f0;margin-bottom:24px;">
    <form method="get" action="{{ route('measurement-assets.index') }}" style="margin:0;">
      <div style="display:flex;gap:12px;flex-wrap:wrap;align-items:center;">
        
        {{-- Search Input --}}
        <div style="flex:1;min-width:260px;">
          <input
            type="text"
            name="search"
            placeholder="Cari kode aset atau nama alat ukur..."
            value="{{ request('search') }}"
            class="input-modern"
          >
        </div>

        {{-- Department filter --}}
        <div style="min-width:200px;">
          <select name="department_id" class="select-modern">
            <option value="">-- Semua Departemen --</option>
            @foreach($departments as $d)
              <option value="{{ $d->id }}" {{ request('department_id') == $d->id ? 'selected' : '' }}>
                {{ $d->code }} - {{ $d->name }}
              </option>
            @endforeach
          </select>
        </div>

        {{-- Status filter --}}
        <div style="min-width:180px;">
          <select name="status" class="select-modern">
            <option value="All" {{ $statusFilter === 'All' ? 'selected' : '' }}>-- Semua Status --</option>
            <option value="Active" {{ $statusFilter === 'Active' ? 'selected' : '' }}>Aktif</option>
            <option value="Under Calibration" {{ $statusFilter === 'Under Calibration' ? 'selected' : '' }}>Sedang Kalibrasi</option>
            <option value="Inactive" {{ $statusFilter === 'Inactive' ? 'selected' : '' }}>Tidak Aktif</option>
            <option value="Retired" {{ $statusFilter === 'Retired' ? 'selected' : '' }}>Retired</option>
          </select>
        </div>

        {{-- Buttons --}}
        <div style="display:flex;gap:8px;align-items:center;">
          <button type="submit" style="height:42px;padding:0 24px;background:#1d4ed8;color:#ffffff;border:1px solid #1d4ed8;border-radius:8px;font-weight:600;font-size:0.9rem;cursor:pointer;transition:0.15s;box-sizing:border-box;" onmouseover="this.style.background='#1e40af'" onmouseout="this.style.background='#1d4ed8'">
            Filter
          </button>

          <a href="{{ route('measurement-assets.index') }}" style="display:inline-flex;align-items:center;justify-content:center;height:42px;padding:0 24px;background:#ffffff;color:#64748b;border:1px solid #e2e8f0;border-radius:8px;font-weight:600;font-size:0.9rem;text-decoration:none;transition:0.15s;box-sizing:border-box;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#ffffff'">
            Reset
          </a>
        </div>

      </div>
    </form>
  </div>

  {{-- Master Register Data Grid --}}
  <div style="background:#fff;border-radius:16px;padding:24px;box-shadow:0 8px 24px rgba(20,40,80,0.03);border:1px solid #e2e8f0;">
    <div style="overflow:auto;">
      <table style="width:100%;border-collapse:collapse;min-width:1000px;font-size:0.92rem;">
        <thead>
          <tr style="text-align:left;border-bottom:2px solid #e2e8f0;background:#f8fafc;">
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;border-top-left-radius:8px;border-bottom-left-radius:8px;">Asset Code</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">Equipment Name</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">Dept</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">PIC</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">Category</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">Last Cal</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">Next Cal</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">Remaining</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;">Status</th>
            <th style="padding:14px 12px;font-weight:600;color:#475569;font-size:0.82rem;text-transform:uppercase;letter-spacing:0.04em;text-align:right;border-top-right-radius:8px;border-bottom-right-radius:8px;">Actions</th>
          </tr>
        </thead>

        <tbody>
        @forelse($assets as $asset)
          <tr style="border-bottom:1px solid #f1f5f9;transition:background-color 0.15s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
            
            {{-- Asset Code --}}
            <td style="padding:12px;font-weight:700;color:#0f172a;font-family:Consolas, Monaco, monospace;">
              <a href="{{ route('measurement-assets.show', $asset->id) }}" style="color:#1d4ed8;text-decoration:none;">
                {{ $asset->asset_code }}
              </a>
            </td>

            {{-- Equipment Name --}}
            <td style="padding:12px;font-weight:500;color:#1e293b;">
              <a href="{{ route('measurement-assets.show', $asset->id) }}" style="color:#1e293b;text-decoration:none;font-weight:600;" onmouseover="this.style.color='#1d4ed8'" onmouseout="this.style.color='#1e293b'">
                {{ $asset->equipment_name }}
              </a>
            </td>

            {{-- Department --}}
            <td style="padding:12px;color:#475569;">
              <span style="background:#f1f5f9;color:#475569;padding:3px 7px;border-radius:6px;font-weight:600;font-size:0.8rem;">
                {{ $asset->department->code ?? '-' }}
              </span>
            </td>

            {{-- PIC --}}
            <td style="padding:12px;color:#64748b;font-size:0.85rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:120px;">
              {{ $asset->owner->name ?? '-' }}
            </td>

            {{-- Category --}}
            <td style="padding:12px;color:#475569;">
              {{ $asset->equipment_category }}
            </td>

            {{-- Last Calibration --}}
            <td style="padding:12px;color:#475569;white-space:nowrap;">
              {{ $asset->last_calibration_date ? $asset->last_calibration_date->format('Y-m-d') : '-' }}
            </td>

            {{-- Next Calibration --}}
            <td style="padding:12px;color:#0f172a;font-weight:600;white-space:nowrap;">
              {{ $asset->next_calibration_date ? $asset->next_calibration_date->format('Y-m-d') : '-' }}
            </td>

            {{-- Remaining Days Status Badge --}}
            <td style="padding:12px;white-space:nowrap;">
              @php
                $status = $asset->remaining_days_status;
                $days = $asset->remaining_days;
              @endphp

              @if($status === 'overdue')
                <span class="badge-remaining overdue">🔴 OVERDUE</span>
              @elseif($status === 'orange')
                <span class="badge-remaining orange">🟠 {{ $days }} hari</span>
              @elseif($status === 'yellow')
                <span class="badge-remaining yellow">🟡 {{ $days }} hari</span>
              @elseif($status === 'green')
                <span class="badge-remaining green">🟢 {{ $days }} hari</span>
              @else
                <span class="badge-remaining none">⚪ N/A</span>
              @endif
            </td>

            {{-- Status Badge --}}
            <td style="padding:12px;white-space:nowrap;">
              @php
                $statusClass = strtolower(str_replace(' ', '-', $asset->status));
              @endphp
              <span class="badge-status {{ $statusClass }}">
                {{ $asset->status }}
              </span>
            </td>

            {{-- Actions --}}
            <td style="padding:12px;text-align:right;white-space:nowrap;">
              <div style="display:inline-flex;gap:6px;align-items:center;">
                <a href="{{ route('measurement-assets.show', $asset->id) }}" class="btn btn-sm btn-outline-secondary" style="display:inline-flex;align-items:center;padding:4px 8px;border:1px solid #cbd5e1;background:#fff;color:#475569;border-radius:6px;text-decoration:none;font-weight:600;font-size:0.8rem;transition:0.15s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='#fff'">
                  Detail
                </a>
                <a href="{{ route('measurement-assets.edit', $asset->id) }}" class="btn btn-sm btn-outline-primary" style="display:inline-flex;align-items:center;padding:4px 8px;border:1px solid #cbd5e1;background:#fff;color:#1d4ed8;border-radius:6px;text-decoration:none;font-weight:600;font-size:0.8rem;transition:0.15s;" onmouseover="this.style.background='#eff6ff'" onmouseout="this.style.background='#fff'">
                  Edit
                </a>
                <form action="{{ route('measurement-assets.destroy', $asset->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus alat ukur {{ $asset->asset_code }}?')">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-sm btn-danger" style="display:inline-flex;align-items:center;padding:4px 8px;border:1px solid #fee2e2;background:#fef2f2;color:#dc2626;border-radius:6px;font-weight:600;font-size:0.8rem;cursor:pointer;transition:0.15s;" onmouseover="this.style.background='#fecaca'" onmouseout="this.style.background='#fef2f2'">
                    Hapus
                  </button>
                </form>
              </div>
            </td>

          </tr>
        @empty
          <tr>
            <td colspan="10" style="text-align:center;color:#64748b;padding:40px 12px;font-size:0.95rem;">
              Tidak ada aset pengukuran yang ditemukan.
            </td>
          </tr>
        @endforelse
        </tbody>
      </table>
    </div>

    {{-- Pagination Layout --}}
    @if($assets->total() > 0)
      <div class="pagination-wrapper" style="display:flex;justify-content:space-between;align-items:center;margin-top:24px;flex-wrap:wrap;gap:12px;border-top:1px solid #f1f5f9;padding-top:20px;">
        <div style="color:#94a3b8;font-size:0.78rem;font-weight:600;letter-spacing:0.04em;text-transform:uppercase;">
          {{ $assets->total() }} Alat Ukur &bull; Halaman {{ $assets->currentPage() }} dari {{ $assets->lastPage() }}
        </div>
        <div style="box-sizing:border-box;">
          {{ $assets->links() }}
        </div>
      </div>
    @endif

  </div>
</div>
@endsection
