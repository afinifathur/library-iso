{{-- Document Relationship & Change Impact Panel (Phase 5D.3) --}}
@php
  $outgoing = $impactData['outgoing_official'] ?? collect();
  $incoming = $impactData['incoming_official'] ?? collect();
  $canViewProposals = (bool) ($impactData['can_view_proposals'] ?? false);
  $pendingProposals = $impactData['pending_proposals'] ?? collect();
  $canViewArchived = (bool) ($impactData['can_view_archived'] ?? false);
  $archivedRelations = $impactData['archived_relations'] ?? collect();
  $canArchiveOfficial = auth()->check() && auth()->user()->can('archive', \App\Models\DocumentRelation::class);
@endphp

<div class="card" style="padding:14px; border-radius:12px; border:1px solid #e2e8f0; background:#fff;">
  <div style="display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid #f1f5f9; padding-bottom:8px; margin-bottom:12px;">
    <h3 style="font-size:13px; font-weight:700; color:#1e293b; margin:0; display:flex; align-items:center; gap:6px;">
      <span class="material-symbols-outlined" style="font-size:18px; color:#1d4ed8;">hub</span>
      Relationship &amp; Impact Panel
    </h3>
    <span style="font-size:11px; font-weight:600; color:#64748b;">
      {{ $outgoing->count() + $incoming->count() }} Resmi
    </span>
  </div>

  {{-- 1. Official Relationships --}}
  <div style="margin-bottom:14px;">
    <div style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:#166534; margin-bottom:6px;">
      Official Relationships
    </div>

    {{-- Outgoing --}}
    <div style="font-size:11px; font-weight:600; color:#475569; margin:6px 0 4px;">
      Outgoing ({{ $outgoing->count() }}) — Merujuk ke:
    </div>
    @forelse($outgoing as $rel)
      <div style="padding:7px 9px; margin-bottom:5px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:12px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
          <a href="{{ route('documents.show', $rel->related_document_id) }}" style="font-weight:700; color:#1d4ed8; text-decoration:none;">
            {{ $rel->targetDocument->doc_code ?? '-' }}
          </a>
          <span style="background:#eef2ff; color:#3730a3; padding:1px 6px; border-radius:999px; font-size:10px; font-weight:700;">
            {{ $rel->relation_type }}
          </span>
        </div>
        <div style="color:#334155; font-size:11.5px; margin-top:2px;">{{ $rel->targetDocument->title ?? '-' }}</div>
        <div style="color:#64748b; font-size:10.5px; margin-top:2px;">Dept: {{ $rel->targetDocument->department->code ?? '-' }}</div>
        @if(!empty($rel->rationale) || !empty($rel->comment))
          <div style="color:#475569; font-size:11px; margin-top:3px; font-style:italic;">"{{ $rel->rationale ?: $rel->comment }}"</div>
        @endif
        @if($canArchiveOfficial)
          <div style="margin-top:5px; text-align:right;">
            <button type="button" onclick="confirmArchiveOfficialRelation({{ $rel->id }}, '{{ e($rel->targetDocument->doc_code ?? '-') }}')" style="background:#fff; color:#b91c1c; border:1px solid #fecaca; border-radius:6px; padding:2px 8px; font-size:10.5px; font-weight:600; cursor:pointer;">
              Archive
            </button>
          </div>
        @endif
      </div>
    @empty
      <div style="font-size:11.5px; color:#94a3b8; padding:4px 0;">Tidak ada relasi resmi keluar.</div>
    @endforelse

    {{-- Incoming --}}
    <div style="font-size:11px; font-weight:600; color:#475569; margin:8px 0 4px;">
      Incoming ({{ $incoming->count() }}) — Dirujuk oleh:
    </div>
    @forelse($incoming as $rel)
      <div style="padding:7px 9px; margin-bottom:5px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:12px;">
        <div style="display:flex; justify-content:space-between; align-items:center; gap:6px;">
          <a href="{{ route('documents.show', $rel->document_id) }}" style="font-weight:700; color:#1d4ed8; text-decoration:none;">
            {{ $rel->sourceDocument->doc_code ?? '-' }}
          </a>
          <span style="background:#dcfce7; color:#166534; padding:1px 6px; border-radius:999px; font-size:10px; font-weight:700;">
            {{ $rel->relation_type }}
          </span>
        </div>
        <div style="color:#334155; font-size:11.5px; margin-top:2px;">{{ $rel->sourceDocument->title ?? '-' }}</div>
        <div style="color:#64748b; font-size:10.5px; margin-top:2px;">Dept: {{ $rel->sourceDocument->department->code ?? '-' }}</div>
        @if(!empty($rel->rationale) || !empty($rel->comment))
          <div style="color:#475569; font-size:11px; margin-top:3px; font-style:italic;">"{{ $rel->rationale ?: $rel->comment }}"</div>
        @endif
        @if($canArchiveOfficial)
          <div style="margin-top:5px; text-align:right;">
            <button type="button" onclick="confirmArchiveOfficialRelation({{ $rel->id }}, '{{ e($rel->sourceDocument->doc_code ?? '-') }}')" style="background:#fff; color:#b91c1c; border:1px solid #fecaca; border-radius:6px; padding:2px 8px; font-size:10.5px; font-weight:600; cursor:pointer;">
              Archive
            </button>
          </div>
        @endif
      </div>
    @empty
      <div style="font-size:11.5px; color:#94a3b8; padding:4px 0;">Tidak ada dokumen lain yang merujuk dokumen ini.</div>
    @endforelse
  </div>

  {{-- 2. Pending Proposals (Role-gated & Department-scoped) --}}
  @if($canViewProposals)
    <div style="border-top:1px solid #f1f5f9; padding-top:10px; margin-bottom:12px;">
      <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:6px;">
        <span style="font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:#9a3412;">
          Pending Proposals ({{ $pendingProposals->count() }})
        </span>
        <a href="{{ route('relations.proposals.index', ['search' => $document->doc_code]) }}" style="font-size:11px; font-weight:600; color:#1d4ed8; text-decoration:none;">
          Review ↗
        </a>
      </div>
      @forelse($pendingProposals as $prop)
        <div style="padding:7px 9px; margin-bottom:5px; background:#fffbeb; border:1px solid #fde68a; border-radius:8px; font-size:11.5px;">
          <div style="display:flex; justify-content:space-between; align-items:center; gap:4px; flex-wrap:wrap;">
            <span style="font-weight:700; color:#0f172a;">
              {{ $prop->sourceDocument->doc_code ?? '-' }} → {{ $prop->targetDocument->doc_code ?? '-' }}
            </span>
            <span style="background:#ffedd5; color:#9a3412; padding:1px 6px; border-radius:999px; font-size:10px; font-weight:700;">
              {{ $prop->status }}
            </span>
          </div>
          <div style="color:#475569; font-size:11px; margin-top:2px;">
            Type: <strong>{{ $prop->proposed_relation_type }}</strong> &bull; Origin: {{ $prop->origin }}
            @if($prop->confidence !== null)
              &bull; Conf: {{ number_format((float)$prop->confidence, 2) }}
            @endif
          </div>
          @if(!empty($prop->evidence))
            <div style="color:#334155; font-size:10.5px; margin-top:2px;">Evidence: "{{ \Illuminate\Support\Str::limit($prop->evidence, 90) }}"</div>
          @endif
          @if(!empty($prop->rationale))
            <div style="color:#64748b; font-size:10.5px; margin-top:1px;">Rationale: {{ \Illuminate\Support\Str::limit($prop->rationale, 90) }}</div>
          @endif
        </div>
      @empty
        <div style="font-size:11.5px; color:#94a3b8; padding:4px 0;">Tidak ada proposal aktif untuk dokumen ini.</div>
      @endforelse
    </div>
  @endif

  {{-- 3. Archived Relationships (Role-gated) --}}
  @if($canViewArchived)
    <details style="border-top:1px solid #f1f5f9; padding-top:10px;">
      <summary style="cursor:pointer; font-size:11px; font-weight:700; text-transform:uppercase; letter-spacing:0.04em; color:#64748b;">
        Archived Relationships ({{ $archivedRelations->count() }})
      </summary>
      <div style="margin-top:8px;">
        @forelse($archivedRelations as $arch)
          <div style="padding:7px 9px; margin-bottom:5px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; font-size:11.5px; color:#475569;">
            <div style="font-weight:700; color:#334155;">
              {{ $arch->sourceDocument->doc_code ?? '-' }} → {{ $arch->targetDocument->doc_code ?? '-' }}
              <span style="font-weight:600; color:#64748b;">({{ $arch->relation_type }})</span>
            </div>
            <div style="font-size:10.5px; color:#64748b; margin-top:2px;">
              Archived: {{ $arch->archived_at?->format('d M Y H:i') ?? '-' }}
            </div>
            @if(!empty($arch->archive_reason))
              <div style="font-size:10.5px; color:#475569; margin-top:2px;">Alasan: "{{ $arch->archive_reason }}"</div>
            @endif
          </div>
        @empty
          <div style="font-size:11.5px; color:#94a3b8; padding:4px 0;">Tidak ada relasi yang diarsipkan.</div>
        @endforelse
      </div>
    </details>
  @endif
</div>

@if($canArchiveOfficial)
<form id="archiveOfficialForm" method="POST" action="" style="display:none;">
  @csrf
  <input type="hidden" name="archive_reason" id="archiveOfficialReasonInput">
</form>
<script>
function confirmArchiveOfficialRelation(relationId, docLabel) {
  Swal.fire({
    icon: 'warning',
    title: 'Archive Official Relationship?',
    text: `Relasi resmi dengan ${docLabel} akan diarsipkan (record tetap tersimpan untuk histori).`,
    input: 'textarea',
    inputLabel: 'Alasan Archive (Wajib)',
    inputPlaceholder: 'Tuliskan alasan pengarsipan relasi resmi ini...',
    inputAttributes: { 'aria-label': 'Alasan Archive' },
    showCancelButton: true,
    confirmButtonText: 'Ya, Archive',
    cancelButtonText: 'Batal',
    confirmButtonColor: '#b91c1c',
    preConfirm: (value) => {
      if (!value || !value.trim()) {
        Swal.showValidationMessage('Alasan archive wajib diisi.');
        return false;
      }
      return value.trim();
    }
  }).then((result) => {
    if (result.isConfirmed) {
      const form = document.getElementById('archiveOfficialForm');
      form.action = @json(url('/relations/official')) + '/' + relationId + '/archive';
      document.getElementById('archiveOfficialReasonInput').value = result.value;
      form.submit();
    }
  });
}
</script>
@endif
