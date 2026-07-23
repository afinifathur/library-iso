@extends('layouts.iso')

@section('title', 'Edit Alat Ukur')

@section('content')
<style>
  .form-card {
      background: #fff;
      border-radius: 16px;
      padding: 28px;
      box-shadow: 0 8px 24px rgba(20,40,80,0.03);
      border: 1px solid #e2e8f0;
  }
  .input-label {
      font-size: 0.85rem;
      font-weight: 600;
      color: #334155;
      margin-bottom: 6px;
      display: block;
  }
  .form-group {
      margin-bottom: 20px;
  }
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
  .textarea-modern {
      width: 100%;
      padding: 10px 14px;
      border: 1px solid #cbd5e1 !important;
      border-radius: 8px !important;
      font-size: 0.9rem;
      box-sizing: border-box;
      outline: none;
      background-color: #ffffff;
      transition: all 0.15s ease-in-out !important;
  }
  .textarea-modern:hover { border-color: #94a3b8 !important; }
  .textarea-modern:focus {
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
  .grid-2 {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
  }
  @media (max-width: 768px) {
      .grid-2 { grid-template-columns: 1fr; }
  }
  .error-text {
      color: #dc2626;
      font-size: 0.8rem;
      margin-top: 4px;
      font-weight: 500;
  }
</style>

<div style="max-width:800px;margin:28px auto;padding:0 16px;box-sizing:border-box;">
  
  {{-- Breadcrumbs / Back button --}}
  <div style="margin-bottom:16px;">
    <a href="{{ route('measurement-assets.index') }}" style="display:inline-flex;align-items:center;gap:6px;color:#64748b;font-weight:600;font-size:0.9rem;text-decoration:none;transition:0.15s;" onmouseover="this.style.color='#1d4ed8'" onmouseout="this.style.color='#64748b'">
      <span class="material-symbols-outlined" style="font-size:18px;">arrow_back</span> Kembali ke Master Register
    </a>
  </div>

  <div class="form-card">
    <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:24px;border-bottom:1px solid #f1f5f9;padding-bottom:16px;">
      <h3 style="margin:0;font-size:1.2rem;font-weight:600;color:#0f172a;">
        Edit Alat Ukur: {{ $asset->asset_code }}
      </h3>
      <span style="font-family:Consolas, Monaco, monospace;background:#f1f5f9;color:#475569;padding:4px 8px;border-radius:6px;font-weight:700;font-size:0.85rem;">
        ID: {{ $asset->id }}
      </span>
    </div>

    <form method="post" action="{{ route('measurement-assets.update', $asset->id) }}">
      @csrf
      @method('PUT')

      <div class="grid-2">
        {{-- Asset Code (READ ONLY) --}}
        <div class="form-group">
          <label class="input-label" for="asset_code">Asset Code <span style="color:#64748b;">(Permanen / Read-only)</span></label>
          <input
            type="text"
            id="asset_code"
            value="{{ $asset->asset_code }}"
            class="input-modern"
            style="background-color:#e2e8f0;color:#64748b;cursor:not-allowed;"
            disabled
          >
        </div>

        {{-- Equipment Name --}}
        <div class="form-group">
          <label class="input-label" for="equipment_name">Nama Alat Ukur <span style="color:#dc2626;">*</span></label>
          <input
            type="text"
            name="equipment_name"
            id="equipment_name"
            value="{{ old('equipment_name', $asset->equipment_name) }}"
            placeholder="Nama Alat Ukur"
            class="input-modern @error('equipment_name') is-invalid @enderror"
            required
          >
          @error('equipment_name')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <div class="grid-2">
        {{-- Category --}}
        <div class="form-group">
          <label class="input-label" for="equipment_category">Kategori Alat <span style="color:#dc2626;">*</span></label>
          <select name="equipment_category" id="equipment_category" class="select-modern" required>
            @foreach($categories as $cat)
              <option value="{{ $cat }}" {{ old('equipment_category', $asset->equipment_category) == $cat ? 'selected' : '' }}>{{ $cat }}</option>
            @endforeach
          </select>
          @error('equipment_category')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>

        {{-- Type --}}
        <div class="form-group">
          <label class="input-label" for="equipment_type">Tipe Alat <span style="color:#dc2626;">*</span></label>
          <select name="equipment_type" id="equipment_type" class="select-modern" required>
            @foreach($types as $type)
              <option value="{{ $type }}" {{ old('equipment_type', $asset->equipment_type) == $type ? 'selected' : '' }}>{{ $type }}</option>
            @endforeach
          </select>
          @error('equipment_type')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <div class="grid-2">
        {{-- Department --}}
        <div class="form-group">
          <label class="input-label" for="department_id">Departemen</label>
          <select name="department_id" id="department_id" class="select-modern">
            <option value="">-- Pilih Departemen --</option>
            @foreach($departments as $dept)
              <option value="{{ $dept->id }}" {{ old('department_id', $asset->department_id) == $dept->id ? 'selected' : '' }}>
                {{ $dept->code }} - {{ $dept->name }}
              </option>
            @endforeach
          </select>
          @error('department_id')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>

        {{-- PIC / Owner --}}
        <div class="form-group">
          <label class="input-label" for="owner_id">Penanggung Jawab (PIC)</label>
          <select name="owner_id" id="owner_id" class="select-modern">
            <option value="">-- Pilih PIC --</option>
            @foreach($users as $user)
              <option value="{{ $user->id }}" {{ old('owner_id', $asset->owner_id) == $user->id ? 'selected' : '' }}>
                {{ $user->name }} ({{ $user->email }})
              </option>
            @endforeach
          </select>
          @error('owner_id')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <div class="grid-2">
        {{-- Location --}}
        <div class="form-group">
          <label class="input-label" for="location">Lokasi Penyimpanan</label>
          <input
            type="text"
            name="location"
            id="location"
            value="{{ old('location', $asset->location) }}"
            placeholder="Contoh: Lab QC, Ruang Produksi A"
            class="input-modern"
          >
          @error('location')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>

        {{-- Status --}}
        <div class="form-group">
          <label class="input-label" for="status">Status Alat <span style="color:#dc2626;">*</span></label>
          <select name="status" id="status" class="select-modern" required>
            @foreach($statuses as $statusOption)
              <option value="{{ $statusOption }}" {{ old('status', $asset->status) == $statusOption ? 'selected' : '' }}>
                {{ $statusOption }}
              </option>
            @endforeach
          </select>
          @error('status')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <div style="margin: 24px 0; border-top: 1px solid #f1f5f9; padding-top: 16px;">
        <h4 style="margin: 0 0 16px 0; font-size: 0.95rem; font-weight: 600; color: #1e293b;">
          Informasi Kalibrasi
        </h4>
      </div>

      <div class="grid-2">
        {{-- Provider --}}
        <div class="form-group">
          <label class="input-label" for="provider">Provider Kalibrasi</label>
          <input
            type="text"
            name="provider"
            id="provider"
            value="{{ old('provider', $asset->provider) }}"
            placeholder="Contoh: Sucofindo, Caltesys"
            class="input-modern"
          >
          @error('provider')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>

        {{-- Method --}}
        <div class="form-group">
          <label class="input-label" for="calibration_method">Metode Pemantauan</label>
          <select name="calibration_method" id="calibration_method" class="select-modern">
            <option value="">-- Pilih Metode --</option>
            @foreach($methods as $method)
              <option value="{{ $method }}" {{ old('calibration_method', $asset->calibration_method) == $method ? 'selected' : '' }}>{{ $method }}</option>
            @endforeach
          </select>
          @error('calibration_method')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <div class="grid-2">
        {{-- Interval --}}
        <div class="form-group">
          <label class="input-label" for="calibration_interval_months">Interval Kalibrasi (Bulan) <span style="color:#dc2626;">*</span></label>
          <input
            type="number"
            name="calibration_interval_months"
            id="calibration_interval_months"
            value="{{ old('calibration_interval_months', $asset->calibration_interval_months) }}"
            min="1"
            class="input-modern"
            required
          >
          @error('calibration_interval_months')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>

        {{-- Certificate Number --}}
        <div class="form-group">
          <label class="input-label" for="certificate_number">Nomor Sertifikat</label>
          <input
            type="text"
            name="certificate_number"
            id="certificate_number"
            value="{{ old('certificate_number', $asset->certificate_number) }}"
            placeholder="Nomor Sertifikat Kalibrasi"
            class="input-modern"
          >
          @error('certificate_number')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>
      </div>

      <div class="grid-2">
        {{-- Last Cal --}}
        <div class="form-group">
          <label class="input-label" for="last_calibration_date">Tanggal Kalibrasi Terakhir</label>
          <input
            type="date"
            name="last_calibration_date"
            id="last_calibration_date"
            value="{{ old('last_calibration_date', $asset->last_calibration_date ? $asset->last_calibration_date->format('Y-m-d') : '') }}"
            class="input-modern"
          >
          @error('last_calibration_date')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>

        {{-- Next Cal --}}
        <div class="form-group">
          <label class="input-label" for="next_calibration_date">Tanggal Kalibrasi Berikutnya</label>
          <input
            type="date"
            name="next_calibration_date"
            id="next_calibration_date"
            value="{{ old('next_calibration_date', $asset->next_calibration_date ? $asset->next_calibration_date->format('Y-m-d') : '') }}"
            class="input-modern"
          >
          @error('next_calibration_date')
            <div class="error-text">{{ $message }}</div>
          @enderror
        </div>
      </div>

      {{-- Remarks --}}
      <div class="form-group">
        <label class="input-label" for="remarks">Keterangan / Remarks</label>
        <textarea
          name="remarks"
          id="remarks"
          rows="3"
          placeholder="Keterangan tambahan..."
          class="textarea-modern"
        >{{ old('remarks', $asset->remarks) }}</textarea>
        @error('remarks')
          <div class="error-text">{{ $message }}</div>
        @enderror
      </div>

      {{-- Form Submit Actions --}}
      <div style="display:flex;justify-content:flex-end;gap:12px;margin-top:24px;border-top:1px solid #f1f5f9;padding-top:20px;">
        <a href="{{ route('measurement-assets.index') }}" style="display:inline-flex;align-items:center;justify-content:center;height:42px;padding:0 24px;background:#ffffff;color:#64748b;border:1px solid #cbd5e1;border-radius:8px;font-weight:600;font-size:0.9rem;text-decoration:none;transition:0.15s;" onmouseover="this.style.background='#f1f5f9'" onmouseout="this.style.background='#ffffff'">
          Batal
        </a>
        <button type="submit" style="height:42px;padding:0 24px;background:#1d4ed8;color:#ffffff;border:1px solid #1d4ed8;border-radius:8px;font-weight:600;font-size:0.9rem;cursor:pointer;transition:0.15s;box-sizing:border-box;" onmouseover="this.style.background='#1e40af'" onmouseout="this.style.background='#1d4ed8'">
          Perbarui Alat Ukur
        </button>
      </div>

    </form>
  </div>
</div>
@endsection
