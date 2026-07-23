@extends('layouts.iso')

@section('title', 'Detail Alat Ukur - ' . $asset->asset_code)

@section('content')
<style>
  .detail-card {
      background: #fff;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 8px 24px rgba(20,40,80,0.03);
      border: 1px solid #e2e8f0;
      margin-bottom: 24px;
  }
  .info-group {
      margin-bottom: 18px;
      border-bottom: 1px solid #f8fafc;
      padding-bottom: 12px;
  }
  .info-group:last-child {
      border-bottom: none;
      padding-bottom: 0;
  }
  .info-label {
      font-size: 0.8rem;
      font-weight: 700;
      color: #64748b;
      text-transform: uppercase;
      letter-spacing: 0.04em;
      margin-bottom: 4px;
  }
  .info-value {
      font-size: 0.95rem;
      font-weight: 600;
      color: #0f172a;
  }
  .grid-3 {
      display: grid;
      grid-template-columns: repeat(3, 1fr);
      gap: 24px;
  }
  @media (max-width: 768px) {
      .grid-3 { grid-template-columns: 1fr; gap: 16px; }
  }
  .badge-remaining {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 6px 14px;
      border-radius: 9999px;
      font-size: 0.85rem;
      font-weight: 700;
      text-transform: uppercase;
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
      padding: 5px 12px;
      border-radius: 6px;
      font-size: 0.85rem;
      font-weight: 700;
      text-transform: uppercase;
  }
  .badge-status.active { background-color: #dcfce7; color: #15803d; }
  .badge-status.under-calibration { background-color: #dbeafe; color: #1d4ed8; }
  .badge-status.inactive { background-color: #f1f5f9; color: #475569; }
  .badge-status.retired { background-color: #e2e8f0; color: #1e293b; }
</style>

<div style="max-width:900px;margin:28px auto;padding:0 16px;box-sizing:border-box;">

  {{-- Back Button & Actions --}}
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:16px;flex-wrap:wrap;gap:12px;">
    <a href="{{ route('measurement-assets.index') }}" style="display:inline-flex;align-items:center;gap:6px;color:#64748b;font-weight:600;font-size:0.9rem;text-decoration:none;transition:0.15s;" onmouseover="this.style.color='#1d4ed8'" onmouseout="this.style.color='#64748b'">
      <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span> Kembali ke Master Register
    </a>
    <div style="display:inline-flex;gap:8px;">
      <a href="{{ route('measurement-assets.edit', $asset->id) }}" class="btn" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#1d4ed8;color:#ffffff;border-radius:8px;font-weight:600;text-decoration:none;font-size:0.88rem;border:1px solid #1d4ed8;transition:0.15s;" onmouseover="this.style.background='#1e40af'" onmouseout="this.style.background='#1d4ed8'">
        <span class="material-symbols-outlined" style="font-size:18px;">edit</span> Edit Alat Ukur
      </a>
      <form action="{{ route('measurement-assets.destroy', $asset->id) }}" method="POST" style="display:inline-block;" onsubmit="return confirm('Apakah Anda yakin ingin menghapus alat ukur {{ $asset->asset_code }}?')">
        @csrf
        @method('DELETE')
        <button type="submit" class="btn" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;background:#fef2f2;color:#dc2626;border-radius:8px;font-weight:600;font-size:0.88rem;border:1px solid #fee2e2;cursor:pointer;transition:0.15s;" onmouseover="this.style.background='#fecaca'" onmouseout="this.style.background='#fef2f2'">
          <span class="material-symbols-outlined" style="font-size:18px;">delete</span> Hapus
        </button>
      </form>
    </div>
  </div>

  {{-- Summary Header Card --}}
  <div class="detail-card" style="background: linear-gradient(135deg, #f8fafc 0%, #edf2f7 100%); border-left: 5px solid #1d4ed8; padding: 24px;">
    <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:16px;">
      <div>
        <span style="font-size: 0.8rem; font-weight: 700; color: #475569; text-transform: uppercase; letter-spacing: 0.05em;">Aset Pengukuran</span>
        <h2 style="margin: 4px 0 2px; font-size: 1.6rem; font-weight: 700; color: #0f172a; font-family: Consolas, Monaco, monospace;">
          {{ $asset->asset_code }}
        </h2>
        <p style="margin: 0; font-size: 1.05rem; font-weight: 600; color: #334155;">
          {{ $asset->equipment_name }}
        </p>
      </div>
      <div style="display:inline-flex; gap:10px; align-items:center;">
        @php
          $statusClass = strtolower(str_replace(' ', '-', $asset->status));
        @endphp
        <span class="badge-status {{ $statusClass }}">
          {{ $asset->status }}
        </span>

        @php
          $remStatus = $asset->remaining_days_status;
          $days = $asset->remaining_days;
        @endphp
        @if($remStatus === 'overdue')
          <span class="badge-remaining overdue">🔴 OVERDUE</span>
        @elseif($remStatus === 'orange')
          <span class="badge-remaining orange">🟠 {{ $days }} hari tersisa</span>
        @elseif($remStatus === 'yellow')
          <span class="badge-remaining yellow">🟡 {{ $days }} hari tersisa</span>
        @elseif($remStatus === 'green')
          <span class="badge-remaining green">🟢 {{ $days }} hari tersisa</span>
        @else
          <span class="badge-remaining none">⚪ N/A</span>
        @endif
      </div>
    </div>
  </div>

  {{-- Main details grid --}}
  <div class="detail-card">
    <h3 style="margin: 0 0 20px 0; font-size: 1.1rem; font-weight: 600; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; display:flex; align-items:center; gap:8px;">
      <span class="material-symbols-outlined" style="color:#1d4ed8;">info</span> Informasi Peralatan
    </h3>
    <div class="grid-3">
      <div class="info-group">
        <p class="info-label">Nama Alat Ukur</p>
        <p class="info-value">{{ $asset->equipment_name }}</p>
      </div>
      <div class="info-group">
        <p class="info-label">Kategori Alat</p>
        <p class="info-value">{{ $asset->equipment_category }}</p>
      </div>
      <div class="info-group">
        <p class="info-label">Tipe Alat</p>
        <p class="info-value">{{ $asset->equipment_type }}</p>
      </div>
    </div>

    <div class="grid-3" style="margin-top: 16px;">
      <div class="info-group">
        <p class="info-label">Departemen</p>
        <p class="info-value">
          @if($asset->department)
            {{ $asset->department->code }} - {{ $asset->department->name }}
          @else
            <span style="color:#94a3b8; font-weight:500;">-</span>
          @endif
        </p>
      </div>
      <div class="info-group">
        <p class="info-label">Penanggung Jawab (PIC)</p>
        <p class="info-value">
          @if($asset->owner)
            {{ $asset->owner->name }}
          @else
            <span style="color:#94a3b8; font-weight:500;">-</span>
          @endif
        </p>
      </div>
      <div class="info-group">
        <p class="info-label">Lokasi Penyimpanan</p>
        <p class="info-value">{{ $asset->location ?? '-' }}</p>
      </div>
    </div>
  </div>

  {{-- Calibration details grid --}}
  <div class="detail-card">
    <h3 style="margin: 0 0 20px 0; font-size: 1.1rem; font-weight: 600; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; display:flex; align-items:center; gap:8px;">
      <span class="material-symbols-outlined" style="color:#1d4ed8;">calendar_today</span> Informasi Kalibrasi
    </h3>
    <div class="grid-3">
      <div class="info-group">
        <p class="info-label">Metode Pemantauan</p>
        <p class="info-value">{{ $asset->calibration_method ?? '-' }}</p>
      </div>
      <div class="info-group">
        <p class="info-label">Provider Kalibrasi</p>
        <p class="info-value">{{ $asset->provider ?? '-' }}</p>
      </div>
      <div class="info-group">
        <p class="info-label">Interval Kalibrasi</p>
        <p class="info-value">{{ $asset->calibration_interval_months }} Bulan</p>
      </div>
    </div>

    <div class="grid-3" style="margin-top: 16px;">
      <div class="info-group">
        <p class="info-label">Tanggal Kalibrasi Terakhir</p>
        <p class="info-value">{{ $asset->last_calibration_date ? $asset->last_calibration_date->format('d F Y') : '-' }}</p>
      </div>
      <div class="info-group">
        <p class="info-label">Tanggal Kalibrasi Berikutnya</p>
        <p class="info-value">{{ $asset->next_calibration_date ? $asset->next_calibration_date->format('d F Y') : '-' }}</p>
      </div>
      <div class="info-group">
        <p class="info-label">Nomor Sertifikat</p>
        <p class="info-value">{{ $asset->certificate_number ?? '-' }}</p>
      </div>
    </div>
  </div>

  {{-- Remarks card --}}
  <div class="detail-card">
    <h3 style="margin: 0 0 16px 0; font-size: 1.1rem; font-weight: 600; color: #0f172a; border-bottom: 1px solid #f1f5f9; padding-bottom: 12px; display:flex; align-items:center; gap:8px;">
      <span class="material-symbols-outlined" style="color:#1d4ed8;">notes</span> Keterangan / Remarks
    </h3>
    <p style="margin:0; font-size:0.95rem; color:#334155; line-height:1.6; white-space: pre-wrap;">
      {{ $asset->remarks ?: 'Tidak ada keterangan tambahan.' }}
    </p>
  </div>

</div>
@endsection
