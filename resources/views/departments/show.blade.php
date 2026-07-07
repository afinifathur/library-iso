@extends('layouts.iso')

@section('title', $department->name ?? 'Department')

@section('content')
<div class="container" style="max-width:1200px;margin:28px auto;padding:0 16px;box-sizing:border-box;">
  <div style="background:#fff;border-radius:12px;padding:18px;box-shadow:0 8px 20px rgba(20,40,80,0.04);">

    {{-- Header --}}
    <div style="display:flex;justify-content:space-between;gap:12px;align-items:flex-start;margin-bottom:12px;">
      <div>
        <h2 style="margin:0;font-size:1.4rem;">{{ $department->code }} — {{ $department->name }}</h2>
        <div style="color:#6b7280;margin-top:6px;">
          PIC:
          @if(method_exists($department,'manager') && $department->relationLoaded('manager') && $department->manager)
            {{ $department->manager->name }}{{ $department->manager->email ? ' — ' . $department->manager->email : '' }}
          @else
            {{ $department->pic_name ?? '-' }}
          @endif
        </div>
      </div>

      <div style="text-align:right;">
        <div style="color:#6b7280;">Active documents: <strong>{{ $activeCount ?? 0 }}</strong></div>
        <a href="{{ route('documents.index') }}?department={{ $department->id }}" style="display:inline-block;margin-top:8px;padding:8px 12px;border-radius:8px;background:#1e88ff;color:#fff;text-decoration:none;font-weight:600;">
          Browse Documents
        </a>
      </div>
    </div>

    <hr style="border:none;border-top:1px solid #eef2f7;margin:12px 0;"/>

    {{-- Build groups: prefer provided $groups, otherwise build from $documents --}}
    @php
      // $groupsFromController: if provided, use it (already grouped)
      $groupsData = null;
      if (isset($groups) && is_iterable($groups) && count($groups)) {
          $groupsData = $groups;
      } elseif (isset($documents) && is_iterable($documents)) {
          $groupsData = collect($documents)->groupBy(function($d){
              return $d->short_code ?? 'Uncategorized';
          });
      } else {
          $groupsData = collect();
      }

      // helper for status badge html
      function statusBadge($status) {
          $s = strtolower((string) $status);
          if ($s === 'approved' || $s === 'published') {
              return '<span style="display:inline-block;padding:4px 8px;border-radius:8px;background:#10b981;color:#fff;font-weight:600;">' . e($status) . '</span>';
          }
          if ($s === 'rejected') {
              return '<span style="display:inline-block;padding:4px 8px;border-radius:8px;background:#ef4444;color:#fff;font-weight:600;">' . e($status) . '</span>';
          }
          return '<span style="display:inline-block;padding:4px 8px;border-radius:8px;background:#f59e0b;color:#fff;font-weight:600;">' . e($status) . '</span>';
      }
    @endphp

    {{-- Documents Table --}}
    <h4 style="margin-top:6px;margin-bottom:14px;color:#0f172a;font-weight:600;font-size:1.1rem;">Daftar Dokumen</h4>

    @if($documents->isEmpty())
      <div style="color:#6b7280;padding:24px;border-radius:8px;background:#f8fafc;text-align:center;">
        Tidak ada dokumen yang ditemukan di departemen ini.
      </div>
    @else
      <div style="background:#fff;border:1px solid #eef3f8;border-radius:12px;padding:12px;box-shadow:0 2px 8px rgba(0,0,0,0.02);overflow:auto;">
        <table style="width:100%;border-collapse:collapse;min-width:1000px;">
          <thead>
            <tr style="text-align:left;border-bottom:2px solid #edf2f7;background:#f8fafc;">
              <th style="padding:14px 12px;font-weight:600;color:#334155;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.05em;border-top-left-radius:8px;border-bottom-left-radius:8px;width:180px;">Kode Dokumen</th>
              <th style="padding:14px 12px;font-weight:600;color:#334155;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.05em;">Judul</th>
              <th style="padding:14px 12px;font-weight:600;color:#334155;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.05em;width:120px;">Dept</th>
              <th style="padding:14px 12px;font-weight:600;color:#334155;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.05em;width:140px;">Revision</th>
              <th style="padding:14px 12px;font-weight:600;color:#334155;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.05em;width:180px;">Digital Version</th>
              <th style="padding:14px 12px;font-weight:600;color:#334155;font-size:0.85rem;text-transform:uppercase;letter-spacing:0.05em;text-align:right;border-top-right-radius:8px;border-bottom-right-radius:8px;width:120px;">Aksi</th>
            </tr>
          </thead>

          <tbody>
          @foreach($documents as $d)
            @php
              $latest = $d->versions->first();
              $latestLabel = $latest->version_label ?? '-';
              $status = $latest ? strtolower($latest->status) : '';
              
              $statusColor = '#1d4ed8'; // default
              if ($status === 'approved') $statusColor = '#059669';
              elseif ($status === 'rejected') $statusColor = '#dc2626';
              
              $textType = 'no-text';
              if ($latest && $latest->pasted_text) $textType = 'Pasted';
              elseif ($latest && $latest->plain_text) $textType = 'Indexed';
            @endphp
            <tr style="border-bottom:1px solid #f1f5f9;transition:background-color 0.15s;" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
              
              {{-- Code --}}
              <td style="padding:12px 12px;font-weight:600;color:#0f172a;font-family:Consolas, Monaco, monospace;font-size:0.9rem;vertical-align:middle;">
                {{ $d->doc_code }}
              </td>

              {{-- Title --}}
              <td style="padding:12px 12px;vertical-align:middle;">
                <a href="{{ route('documents.show', $d->id) }}" style="color:#2563eb;text-decoration:none;font-weight:600;font-size:0.95rem;transition:color 0.15s;" onmouseover="this.style.color='#1d4ed8'" onmouseout="this.style.color='#2563eb'">
                  {{ $d->title }}
                </a>
              </td>

              {{-- Dept --}}
              <td style="padding:12px 12px;color:#475569;font-size:0.9rem;vertical-align:middle;">
                <span style="background:#f1f5f9;color:#475569;padding:4px 8px;border-radius:6px;font-weight:500;">
                  {{ $d->department->code ?? $department->code ?? '-' }}
                </span>
              </td>

              {{-- Revision --}}
              <td style="padding:12px 12px;font-size:0.9rem;color:#334155;vertical-align:middle;">
                <span style="font-weight:600;color:#0f172a;">Rev {{ $d->revision_number ?? 0 }}</span>
                <div style="font-size:0.75rem;color:#64748b;margin-top:2px;">
                  @php
                    $dt = $d->revision_date ?? null;
                    if (!is_null($dt) && !($dt instanceof \Carbon\Carbon)) {
                        try { $dt = \Illuminate\Support\Carbon::parse($dt); }
                        catch (\Throwable $e) { $dt = null; }
                    }
                  @endphp
                  {{ $dt ? $dt->format('Y-m-d') : '-' }}
                </div>
              </td>

              {{-- Latest Version --}}
              <td style="padding:12px 12px;font-size:0.9rem;vertical-align:middle;">
                @if($latest)
                  <div style="display:flex;flex-direction:column;gap:4px;">
                    <span style="font-family:Consolas, monospace;font-weight:700;color:#0f172a;font-size:0.95rem;">
                      {{ $latestLabel }}
                    </span>
                    <div style="font-size:0.8rem;color:#475569;display:flex;align-items:center;gap:6px;font-weight:500;">
                      <span style="color:{{ $statusColor }};font-weight:600;">{{ ucfirst($status) }}</span>
                      <span style="color:#cbd5e1;">•</span>
                      <span style="color:#64748b;">{{ $textType }}</span>
                    </div>
                  </div>
                @else
                  <span style="color:#94a3b8">-</span>
                @endif
              </td>

              {{-- Actions --}}
              <td style="padding:12px 12px;text-align:right;vertical-align:middle;">
                <a href="{{ route('documents.show', $d->id) }}" style="display:inline-block;padding:6px 18px;background:#1d4ed8;color:#ffffff;border-radius:999px;font-weight:600;text-decoration:none;font-size:0.88rem;border:1px solid #1d4ed8;transition:0.15s;" onmouseover="this.style.background='#1e40af'" onmouseout="this.style.background='#1d4ed8'">
                  Detail
                </a>
              </td>

            </tr>
          @endforeach
          </tbody>
        </table>
      </div>
    @endif

    {{-- Related Documents --}}
    <div style="margin-top:28px;">
      <h4 style="margin:0 0 8px 0;color:#0f172a;">Related documents (referenced by documents in this department)</h4>

      @if(empty($related) || (is_countable($related) && count($related) === 0))
        <div style="color:#6b7280;padding:12px;border-radius:8px;background:#f8fafc;">Tidak ada dokumen terkait yang ditemukan (atau table relation belum tersedia).</div>
      @else
        <div style="background:#fff;border:1px solid #eef3f8;border-radius:10px;padding:12px;">
          <div style="overflow:auto;">
            <table style="width:100%;border-collapse:collapse;min-width:600px;">
              <thead>
                <tr style="text-align:left;border-bottom:1px solid #eef2f7;">
                  <th style="padding:10px 8px;font-weight:600;color:#0f172a;">Document</th>
                  <th style="padding:10px 8px;font-weight:600;color:#0f172a;">References / Notes</th>
                </tr>
              </thead>
              <tbody>
                @foreach($related as $r)
                  @php
                    // r might be a join result (with doc_id, related_to, related_code...)
                    // or a Document model
                    $isJoinRow = isset($r->doc_id) || isset($r->related_to) || isset($r->related_code);
                    // Normalize values
                    if ($isJoinRow) {
                      $docId = $r->doc_id ?? $r->id ?? null;
                      $docCode = $r->doc_code ?? ($r->code ?? null);
                      $docTitle = $r->title ?? null;
                      $relatedTo = $r->related_to ?? $r->related_document_id ?? null;
                      $relatedCode = $r->related_code ?? null;
                    } else {
                      $docId = $r->id ?? null;
                      $docCode = $r->doc_code ?? ($r->code ?? null);
                      $docTitle = $r->title ?? null;
                      $relatedTo = null;
                      $relatedCode = null;
                    }
                  @endphp

                  <tr style="border-bottom:1px solid #f5f7fb;">
                    <td style="padding:10px 8px;vertical-align:middle;">
                      @if($docId)
                        <a href="{{ route('documents.show', $docId) }}" style="font-weight:600;color:#0f172a;text-decoration:none;">
                          {{ $docCode ?? '—' }} {{ $docTitle ? '— ' . $docTitle : '' }}
                        </a>
                      @else
                        <span style="font-weight:600;">{{ $docCode ?? ($docTitle ?? '-') }}</span>
                      @endif
                    </td>

                    <td style="padding:10px 8px;vertical-align:middle;color:#6b7280;">
                      @if($relatedTo)
                        references
                        @if($relatedCode && $relatedTo)
                          <a href="{{ route('documents.show', $relatedTo) }}" style="margin-left:6px;color:#2563eb;text-decoration:none;font-weight:600;">{{ $relatedCode }}</a>
                        @else
                          <a href="{{ $relatedTo ? route('documents.show', $relatedTo) : '#' }}" style="margin-left:6px;color:#2563eb;text-decoration:none;font-weight:600;">View</a>
                        @endif
                      @else
                        <span>-</span>
                      @endif
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endif
    </div>

  </div>
</div>
@endsection
