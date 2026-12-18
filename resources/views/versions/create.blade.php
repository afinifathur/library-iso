{{-- resources/views/versions/create.blade.php --}}
@extends('layouts.iso')

@section('title', 'Create Revision')

@section('content')
<style>
/* Modern scoped CSS for version creation form */
.form-section-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 24px;
    box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05), 0 1px 2px 0 rgba(0, 0, 0, 0.03);
    border: 1px solid #f3f4f6;
    margin-bottom: 24px;
}
.form-section-title {
    font-size: 16px;
    font-weight: 700;
    color: #111827;
    margin-bottom: 18px;
    padding-bottom: 10px;
    border-bottom: 1px solid #f3f4f6;
    display: flex;
    align-items: center;
    gap: 8px;
}
.form-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}
@media (max-width: 768px) {
    .form-grid {
        grid-template-columns: 1fr;
    }
}
.grid-full {
    grid-column: span 2;
}
@media (max-width: 768px) {
    .grid-full {
        grid-column: span 1;
    }
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.form-group-label {
    font-size: 13px;
    font-weight: 600;
    color: #4b5563;
}
.required-star {
    color: #ef4444;
}
.modern-input {
    width: 100%;
    height: 44px;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    background-color: #ffffff;
    padding: 0 16px;
    font-size: 14px;
    color: #1f2937;
    transition: all 0.2s ease;
}
.modern-input:hover {
    border-color: #9ca3af;
}
.modern-input:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}
.modern-textarea {
    width: 100%;
    border-radius: 10px;
    border: 1px solid #d1d5db;
    background-color: #ffffff;
    padding: 12px 16px;
    font-size: 14px;
    color: #1f2937;
    transition: all 0.2s ease;
    resize: vertical;
}
.modern-textarea:hover {
    border-color: #9ca3af;
}
.modern-textarea:focus {
    outline: none;
    border-color: #2563eb;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.15);
}
.textarea-helper {
    font-size: 12px;
    color: #6b7280;
    margin-top: 6px;
    line-height: 1.4;
}
.upload-card-wrapper {
    margin-bottom: 8px;
}
.upload-card-label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: #4b5563;
    margin-bottom: 2px;
}
.upload-card-format {
    font-size: 11px;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 8px;
}
.upload-card {
    border: 2px dashed #d1d5db;
    border-radius: 12px;
    padding: 24px;
    text-align: center;
    background-color: #f9fafb;
    cursor: pointer;
    transition: all 0.2s ease-in-out;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}
.upload-card:hover {
    border-color: #2563eb;
    background-color: #eff6ff;
}
.upload-card.file-selected {
    border-color: #10b981;
    background-color: #ecfdf5;
}
.upload-card-icon {
    font-size: 32px;
    color: #6b7280;
    margin-bottom: 8px;
}
.upload-card:hover .upload-card-icon {
    color: #2563eb;
}
.upload-card.file-selected .upload-card-icon {
    color: #10b981;
}
.upload-card-btn-text {
    font-size: 14px;
    font-weight: 600;
    color: #2563eb;
    margin-bottom: 4px;
}
.upload-card.file-selected .upload-card-btn-text {
    color: #047857;
}
.upload-card-status {
    font-size: 13px;
    color: #6b7280;
}
.file-success-name {
    font-weight: 600;
    color: #065f46;
}
.version-label-container {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.version-badge-display {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background-color: #eff6ff;
    color: #1e40af;
    border: 1px solid #bfdbfe;
    font-size: 14px;
    font-weight: 700;
    border-radius: 8px;
    height: 44px;
    width: fit-content;
    padding: 0 20px;
    cursor: default;
    user-select: none;
}
.form-actions-bar {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin-top: 32px;
    padding-top: 24px;
    border-top: 1px solid #e5e7eb;
}
.btn-modern {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    height: 46px;
    padding: 0 24px;
    font-size: 14px;
    font-weight: 600;
    border-radius: 10px;
    cursor: pointer;
    transition: all 0.2s ease;
    border: none;
}
.btn-modern-primary {
    background-color: #2563eb;
    color: #ffffff;
}
.btn-modern-primary:hover {
    background-color: #1d4ed8;
}
.btn-modern-primary:focus {
    outline: none;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.3);
}
.btn-modern-primary:disabled {
    background-color: #9ca3af;
    cursor: not-allowed;
}
.btn-modern-secondary {
    background-color: #f3f4f6;
    color: #4b5563;
}
.btn-modern-secondary:hover {
    background-color: #e5e7eb;
    color: #1f2937;
}
.btn-modern-secondary:focus {
    outline: none;
    box-shadow: 0 0 0 3px rgba(156, 163, 175, 0.2);
}

/* Metadata detail grid inside locked card */
.metadata-locked-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
}
.metadata-locked-item {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    padding: 12px 16px;
    border-radius: 10px;
}
.metadata-locked-label {
    font-size: 11px;
    text-transform: uppercase;
    color: #64748b;
    font-weight: 700;
    display: block;
    margin-bottom: 4px;
}
.metadata-locked-value {
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
}
</style>

<div class="container-narrow" style="max-width:920px; margin: 24px auto; padding: 0 16px;">
    <div style="margin-bottom: 24px; display:flex; align-items:center; gap:12px;">
        <span class="material-symbols-outlined" style="font-size: 36px; color:#2563eb;">edit_document</span>
        <div>
            <h1 style="font-size: 24px; font-weight: 800; color: #111827; margin:0 0 4px;">
                {{ $document ? 'New Version for '.$document->doc_code : 'Create Document Revision' }}
            </h1>
            <p style="font-size: 14px; color: #6b7280; margin: 0;">
                Ajukan revisi isi dokumen melalui workflow approval. Perubahan akan disimpan sebagai <strong>Draft</strong>.
            </p>
        </div>
    </div>

    <form action="{{ route('versions.store') }}" method="post" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="document_id" value="{{ old('document_id', $document->id ?? '') }}">

        {{-- CARD 1: Locked Document Information --}}
        @if($document)
            <div class="form-section-card">
                <div class="form-section-title">
                    <span class="material-symbols-outlined" style="font-size: 20px; color:#64748b;">lock</span>
                    Informasi Dokumen Utama (Read-only)
                </div>
                <div class="metadata-locked-grid">
                    <div class="metadata-locked-item">
                        <span class="metadata-locked-label">Kode Dokumen</span>
                        <span class="metadata-locked-value">{{ $document->doc_code }}</span>
                    </div>
                    <div class="metadata-locked-item">
                        <span class="metadata-locked-label">Judul Dokumen</span>
                        <span class="metadata-locked-value">{{ $document->title }}</span>
                    </div>
                    <div class="metadata-locked-item">
                        <span class="metadata-locked-label">Department</span>
                        <span class="metadata-locked-value">{{ optional($document->department)->name ?? '-' }}</span>
                    </div>
                    <div class="metadata-locked-item">
                        <span class="metadata-locked-label">Kategori</span>
                        <span class="metadata-locked-value">
                            @php
                                $catObj = $document->category_id ? \App\Models\Category::find($document->category_id) : null;
                                echo $catObj ? ($catObj->code ?? $catObj->name) : ($document->category ?? '-');
                            @endphp
                        </span>
                    </div>
                </div>
                <div class="textarea-helper" style="margin-top: 10px; font-style: italic;">
                    Catatan: Untuk mengubah metadata utama di atas, silakan gunakan tombol <strong>Edit Metadata</strong> pada halaman detail dokumen.
                </div>
            </div>
        @endif

        {{-- CARD 2: Version Settings --}}
        <div class="form-section-card">
            <div class="form-section-title">
                <span class="material-symbols-outlined" style="font-size: 20px; color:#2563eb;">history</span>
                Pengaturan Versi Baru
            </div>
            <div class="form-grid">
                {{-- VERSION LABEL --}}
                <div class="form-group grid-full">
                    <div class="version-label-container">
                        <label class="form-group-label">Label Versi Berikutnya</label>
                        <div class="version-badge-display">
                            {{ old('version_label', $nextVersionLabel ?? 'v1') }}
                        </div>
                        <input type="hidden" name="version_label" value="{{ old('version_label', $nextVersionLabel ?? 'v1') }}">
                    </div>
                    <div class="textarea-helper">
                        Label versi ini dihitung otomatis berdasarkan revisi aktif sebelumnya.
                    </div>
                </div>
            </div>
        </div>

        {{-- CARD 3: Lampiran --}}
        <div class="form-section-card">
            <div class="form-section-title">
                <span class="material-symbols-outlined" style="font-size: 20px; color:#2563eb;">attachment</span>
                Pembaruan Lampiran
            </div>
            <div class="form-grid">
                {{-- MASTER FILE --}}
                <div class="upload-card-wrapper">
                    <label class="upload-card-label">Master File</label>
                    <div class="upload-card-format">DOC / DOCX / XLS / XLSX (opsional)</div>
                    <div class="upload-card" onclick="document.getElementById('master_file_input').click()">
                        <input type="file"
                               id="master_file_input"
                               name="master_file"
                               accept=".doc,.docx,.xls,.xlsx"
                               style="display:none;">
                        <span class="material-symbols-outlined upload-card-icon">cloud_upload</span>
                        <div class="upload-card-btn-text">[ Upload Master File ]</div>
                        <div id="master_file_status" class="upload-card-status">Belum ada file dipilih</div>
                    </div>
                    @error('master_file')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- PDF FILE --}}
                <div class="upload-card-wrapper">
                    <label class="upload-card-label">File PDF Preview</label>
                    <div class="upload-card-format">PDF format only (opsional)</div>
                    <div class="upload-card" onclick="document.getElementById('pdf_file_input').click()">
                        <input type="file"
                               id="pdf_file_input"
                               name="file"
                               accept="application/pdf"
                               style="display:none;">
                        <span class="material-symbols-outlined upload-card-icon">picture_as_pdf</span>
                        <div class="upload-card-btn-text">[ Upload PDF File ]</div>
                        <div id="pdf_file_status" class="upload-card-status">Belum ada file dipilih</div>
                    </div>
                    @error('file')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- CARD 4: Content & Revision Notes --}}
        <div class="form-section-card">
            <div class="form-section-title">
                <span class="material-symbols-outlined" style="font-size: 20px; color:#2563eb;">edit_note</span>
                Isi Dokumen & Catatan
            </div>
            <div class="form-grid">
                {{-- PASTED TEXT --}}
                <div class="form-group grid-full">
                    <label class="form-group-label">Salin Isi Dokumen (Plain Text)</label>
                    <textarea name="pasted_text"
                              rows="8"
                              class="modern-textarea"
                              style="min-height: 180px;"
                              placeholder="Tempelkan isi teks dokumen di sini untuk keperluan indeksasi & pencarian...">{{ old('pasted_text', $previousText) }}</textarea>
                    <div class="textarea-helper">
                        Diisi otomatis dengan isi teks dari versi sebelumnya sebagai draft awal perubahan Anda.
                    </div>
                    @error('pasted_text')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- SOURCE LANGUAGE --}}
                <div class="form-group">
                    <label class="form-group-label">Bahasa Sumber Dokumen</label>
                    <select name="source_language" class="modern-input">
                        @php $revSrcLang = old('source_language', 'id'); @endphp
                        <option value="id" {{ $revSrcLang === 'id' ? 'selected' : '' }}>Bahasa Indonesia (id)</option>
                        <option value="en" {{ $revSrcLang === 'en' ? 'selected' : '' }}>English (en)</option>
                        <option value="mixed" {{ $revSrcLang === 'mixed' ? 'selected' : '' }}>Campuran / Mixed (id + en)</option>
                    </select>
                </div>

                {{-- MANDARIN TITLE (OPTIONAL) --}}
                <div class="form-group">
                    <label class="form-group-label">Judul Mandarin — 繁體中文標題 (Opsional)</label>
                    <input type="text"
                           name="translated_title"
                           value="{{ old('translated_title') }}"
                           maxlength="255"
                           class="modern-input"
                           placeholder="請輸入繁體中文文件標題（選填）">
                    @error('translated_title')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- MANDARIN TRANSLATED TEXT (OPTIONAL) --}}
                <div class="form-group grid-full">
                    <label class="form-group-label">Terjemahan Mandarin — 繁體中文 (Opsional)</label>
                    <textarea name="translated_text"
                              rows="8"
                              class="modern-textarea"
                              style="min-height: 160px;"
                              placeholder="請在此貼上外部翻譯完成的繁體中文文件內容（選填）...">{{ old('translated_text') }}</textarea>
                    <div class="textarea-helper">
                        Terjemahan Mandarin akan terikat khusus pada versi revisi baru ini dan tidak menimpa terjemahan versi sebelumnya.
                    </div>
                    @error('translated_text')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- CHANGE NOTE --}}
                <div class="form-group grid-full">
                    <label class="form-group-label">Catatan Perubahan <span class="required-star">*</span></label>
                    <textarea name="change_note"
                              rows="3"
                              class="modern-textarea"
                              placeholder="Jelaskan ringkasan perubahan yang dilakukan dalam versi baru ini..."
                              style="min-height: 80px;"
                              required>{{ old('change_note') }}</textarea>
                    @error('change_note')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- SIGNED BY --}}
                <div class="form-group">
                    <label class="form-group-label">Signed By (Name)</label>
                    <input type="text"
                           name="signed_by"
                           value="{{ old('signed_by') }}"
                           class="modern-input"
                           placeholder="Contoh: Director Name">
                    @error('signed_by')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>

                {{-- SIGNED DATE --}}
                <div class="form-group">
                    <label class="form-group-label">Signed Date</label>
                    <input type="date"
                           name="signed_at"
                           value="{{ old('signed_at', date('Y-m-d')) }}"
                           class="modern-input">
                    @error('signed_at')
                        <div class="textarea-helper text-danger" style="color: #ef4444;">{{ $message }}</div>
                    @enderror
                </div>
            </div>
        </div>

        {{-- BUTTON ACTIONS --}}
        <div class="form-actions-bar">
            <a href="{{ $document ? route('documents.show', $document->id) : route('documents.index') }}" class="btn-modern btn-modern-secondary">Batal</a>
            <button type="submit" class="btn-modern btn-modern-primary" id="mainSubmitBtn">
                Simpan Draft Revisi
            </button>
        </div>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // JS listeners for upload cards
    const masterInput = document.getElementById('master_file_input');
    const masterStatus = document.getElementById('master_file_status');
    if (masterInput && masterStatus) {
        const masterCard = masterInput.closest('.upload-card');
        masterInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                masterStatus.innerHTML = `✓ <span class="file-success-name">${this.files[0].name}</span>`;
                if (masterCard) masterCard.classList.add('file-selected');
            } else {
                masterStatus.textContent = 'Belum ada file dipilih';
                if (masterCard) masterCard.classList.remove('file-selected');
            }
        }, { passive: true });
    }

    const pdfInput = document.getElementById('pdf_file_input');
    const pdfStatus = document.getElementById('pdf_file_status');
    if (pdfInput && pdfStatus) {
        const pdfCard = pdfInput.closest('.upload-card');
        pdfInput.addEventListener('change', function() {
            if (this.files && this.files.length > 0) {
                pdfStatus.innerHTML = `✓ <span class="file-success-name">${this.files[0].name}</span>`;
                if (pdfCard) pdfCard.classList.add('file-selected');
            } else {
                pdfStatus.textContent = 'Belum ada file dipilih';
                if (pdfCard) pdfCard.classList.remove('file-selected');
            }
        }, { passive: true });
    }
});
</script>
@endsection
