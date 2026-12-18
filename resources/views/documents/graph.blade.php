@extends('layouts.iso')

@section('title', \App\Support\UiLocale::t('pages.graph_title', 'Document Relationship Graph'))

@section('content')
<style>
  .gv-wrap { width: 100%; max-width: none; margin: 0; padding: 0; box-sizing: border-box; }
  .gv-wrap.gv-expanded { max-width: none; margin: 0; padding: 0; }
  .gv-card { background: #fff; border-radius: 16px; padding: 18px; border: 1px solid #e2e8f0; box-shadow: 0 8px 24px rgba(20,40,80,0.04); min-width: 0; }
  .gv-input, .gv-select {
    width: 100%; height: 38px; padding: 0 10px; border: 1px solid #cbd5e1; border-radius: 8px;
    font-size: 0.85rem; background: #fff; color: #0f172a; box-sizing: border-box; outline: none;
  }
  .gv-input:focus, .gv-select:focus { border-color: #1d4ed8; box-shadow: 0 0 0 3px rgba(29,78,216,0.12); }
  .gv-btn {
    height: 36px; padding: 0 12px; border-radius: 8px; font-size: 0.82rem; font-weight: 600;
    cursor: pointer; border: 1px solid #cbd5e1; background: #fff; color: #334155; display: inline-flex; align-items: center; gap: 5px; white-space: nowrap;
  }
  .gv-btn:hover { background: #f8fafc; }
  .gv-btn-primary { background: #1d4ed8; border-color: #1d4ed8; color: #fff; }
  .gv-btn-primary:hover { background: #1e40af; }
  .gv-btn.gv-active { background: #eff6ff; border-color: #1d4ed8; color: #1d4ed8; }

  /* Stage wraps canvas + floating/side inspector so native Fullscreen API includes both */
  .gv-stage { position: relative; display: grid; grid-template-columns: minmax(0, 1fr) 350px; gap: 16px; align-items: stretch; min-width: 0; }
  .gv-stage.gv-inspector-hidden { grid-template-columns: minmax(0, 1fr); }
  .gv-canvas-box { position: relative; height: 640px; min-width: 0; border: 1px solid #e2e8f0; border-radius: 12px; background: #f8fafc; overflow: hidden; }
  .gv-wrap.gv-expanded .gv-canvas-box { height: calc(100vh - 210px); min-height: 540px; }
  #cyGraph { width: 100%; height: 100%; }

  .gv-inspector {
    border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; padding: 16px;
    display: flex; flex-direction: column; max-height: 640px; overflow-y: auto;
  }
  .gv-stage.gv-inspector-hidden .gv-inspector { display: none; }

  /* Floating inspector in Expanded or Fullscreen mode so canvas never shrinks */
  .gv-stage.gv-floating-inspector { grid-template-columns: 1fr; }
  .gv-stage.gv-floating-inspector .gv-inspector {
    position: absolute; top: 12px; right: 12px; bottom: 12px; width: 350px; max-width: calc(100% - 24px);
    max-height: none; z-index: 30; box-shadow: 0 12px 32px rgba(15,23,42,0.18);
  }

  /* Native Fullscreen & Fallback Fullscreen */
  .gv-stage:fullscreen,
  .gv-stage.gv-fullscreen-fallback {
    background: #f8fafc; padding: 12px; box-sizing: border-box;
    display: flex; flex-direction: column; gap: 10px;
  }
  .gv-stage.gv-fullscreen-fallback {
    position: fixed; inset: 0; z-index: 980; width: 100vw; height: 100vh;
  }
  .gv-stage:fullscreen .gv-canvas-box,
  .gv-stage.gv-fullscreen-fallback .gv-canvas-box {
    flex: 1; height: calc(100vh - 80px); border-radius: 12px;
  }

  .gv-fs-toolbar {
    display: none; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 8px;
    background: #fff; border: 1px solid #e2e8f0; border-radius: 10px; padding: 8px 12px;
  }
  .gv-stage:fullscreen .gv-fs-toolbar,
  .gv-stage.gv-fullscreen-fallback .gv-fs-toolbar { display: flex; }

  .gv-legend-dot { display: inline-block; width: 10px; height: 10px; border-radius: 50%; margin-right: 4px; }
  .gv-loading {
    position: absolute; inset: 0; background: rgba(248,250,252,0.82); display: none; align-items: center; justify-content: center;
    z-index: 20; font-weight: 600; color: #1d4ed8; font-size: 0.95rem;
  }

  /* Sidebar hidden helper when Expanded Graph Mode is active */
  body.gv-hide-sidebar .iso-sidebar { display: none !important; }
  body.gv-hide-sidebar .iso-main,
  body.gv-hide-sidebar main { margin-left: 0 !important; width: 100% !important; max-width: 100% !important; }

  @media (max-width: 1024px) {
    .gv-stage { grid-template-columns: 1fr; }
    .gv-canvas-box { height: 520px; }
    .gv-inspector {
      position: fixed; top: 0; right: 0; bottom: 0; width: 92%; max-width: 380px; z-index: 950;
      border-radius: 0; max-height: none; box-shadow: -8px 0 28px rgba(15,23,42,0.18);
    }
  }
  @media (max-width: 640px) {
    .gv-inspector {
      top: auto; left: 0; right: 0; bottom: 0; width: 100%; max-width: 100%; height: 58vh;
      border-radius: 16px 16px 0 0;
    }
    .gv-btn span.gv-btn-label { display: none; }
  }
</style>

<div id="gvWrap" class="gv-wrap">
  <div class="gv-card">

    {{-- Header & Compact Toolbar --}}
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-bottom:12px;">
      <div>
        <h2 style="margin:0;font-size:1.3rem;font-weight:700;color:#0f172a;">{{ \App\Support\UiLocale::t('pages.graph_title', 'Document Relationship Graph') }}</h2>
        <p style="margin:3px 0 0;font-size:0.84rem;color:#64748b;">
          {{ \App\Support\UiLocale::t('pages.graph_subtitle', 'Peta ketergantungan antar dokumen QMS ISO 9001:2015. Klik node atau garis untuk inspeksi detail.') }}
        </p>
      </div>
      <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
        <button type="button" id="btnToggleFilters" class="gv-btn gv-active" onclick="toggleFiltersBar()" title="Toggle Filters">
          <span class="material-symbols-outlined" style="font-size:17px;">filter_list</span>
          <span class="gv-btn-label">{{ \App\Support\UiLocale::t('graph.filters', 'Filters') }}</span>
        </button>
        <button type="button" id="btnToggleInspector" class="gv-btn gv-active" onclick="toggleInspector()" title="Show/Hide Inspector">
          <span class="material-symbols-outlined" style="font-size:17px;">dock_to_left</span>
          <span class="gv-btn-label">{{ \App\Support\UiLocale::t('graph.inspector', 'Inspector') }}</span>
        </button>
        <button type="button" class="gv-btn" onclick="zoomGraph(1.2)" title="Zoom In">
          <span class="material-symbols-outlined" style="font-size:17px;">zoom_in</span>
        </button>
        <button type="button" class="gv-btn" onclick="zoomGraph(0.83)" title="Zoom Out">
          <span class="material-symbols-outlined" style="font-size:17px;">zoom_out</span>
        </button>
        <button type="button" class="gv-btn" onclick="fitGraph()" title="Fit Screen">
          <span class="material-symbols-outlined" style="font-size:17px;">fit_screen</span>
          <span class="gv-btn-label">{{ \App\Support\UiLocale::t('graph.fit', 'Fit') }}</span>
        </button>
        <button type="button" class="gv-btn" onclick="runSelectedLayout()" title="Reset Layout">
          <span class="material-symbols-outlined" style="font-size:17px;">refresh</span>
          <span class="gv-btn-label">{{ \App\Support\UiLocale::t('graph.reset_layout', 'Reset Layout') }}</span>
        </button>
        <button type="button" id="btnExpandGraph" class="gv-btn" onclick="toggleExpandedMode()" title="Expand Graph">
          <span class="material-symbols-outlined" style="font-size:17px;">open_in_full</span>
          <span class="gv-btn-label">{{ \App\Support\UiLocale::t('graph.expand', 'Expand') }}</span>
        </button>
        <button type="button" id="btnFullscreenGraph" class="gv-btn gv-btn-primary" onclick="toggleFullscreenMode()" title="Full Screen">
          <span class="material-symbols-outlined" style="font-size:17px;">fullscreen</span>
          <span class="gv-btn-label">{{ \App\Support\UiLocale::t('graph.fullscreen', 'Full Screen') }}</span>
        </button>
      </div>
    </div>

    {{-- Collapsible Filters --}}
    <div id="gvFilterBar" style="padding:14px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:12px;">
      <div style="display:grid;grid-template-columns:repeat(auto-fit, minmax(160px, 1fr));gap:10px;align-items:end;">
        <div style="grid-column: span 2;">
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('graph.search_label', 'Cari Dokumen (Kode / Judul)') }}</label>
          <input type="text" id="gvSearch" class="gv-input" placeholder="{{ \App\Support\UiLocale::t('graph.search_placeholder', 'Ketik kode atau judul dokumen...') }}">
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.department', 'Departemen') }}</label>
          <select id="gvDept" class="gv-select" onchange="loadGraph()">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_departments', '-- Semua Departemen --') }}</option>
            @foreach($departments as $dept)
              <option value="{{ $dept->code }}">{{ $dept->code }} - {{ \App\Support\UiLocale::department($dept->code, $dept->name) }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.category', 'Kategori') }}</label>
          <select id="gvCat" class="gv-select" onchange="loadGraph()">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_categories', '-- Semua Kategori --') }}</option>
            @foreach($categories as $cat)
              <option value="{{ $cat->code }}">{{ $cat->code }} - {{ \App\Support\UiLocale::category($cat->code, $cat->name) }}</option>
            @endforeach
            <option value="none">{{ \App\Support\UiLocale::t('labels.no_category', 'Tanpa Kategori') }}</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.relation_type', 'Relation Type') }}</label>
          <select id="gvRelType" class="gv-select" onchange="loadGraph()">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_types', '-- Semua Tipe --') }}</option>
            <option value="references">{{ \App\Support\UiLocale::relationType('references') }}</option>
            <option value="supersedes">{{ \App\Support\UiLocale::relationType('supersedes') }}</option>
            <option value="related">{{ \App\Support\UiLocale::relationType('related') }}</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('labels.semantic_role', 'Semantic Role') }}</label>
          <select id="gvSemanticRole" class="gv-select" onchange="loadGraph()">
            <option value="">{{ \App\Support\UiLocale::t('labels.all_semantic_roles', '-- Semua Semantic Role --') }}</option>
            @foreach($semanticRoles as $sr)
              <option value="{{ $sr['value'] }}">{{ \App\Support\UiLocale::semanticRole($sr['value'], $sr['label']) }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('graph.layout', 'Layout') }}</label>
          <select id="gvLayout" class="gv-select" onchange="runSelectedLayout()">
            <option value="cose" selected>Force-Directed (COSE)</option>
            <option value="concentric">Concentric (By Degree)</option>
            <option value="breadthfirst">Hierarchical (Breadthfirst)</option>
            <option value="grid">Grid</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('graph.layout_spacing', 'Layout Spacing') }}</label>
          <select id="gvSpacing" class="gv-select" onchange="runSelectedLayout()">
            <option value="compact">Compact</option>
            <option value="normal" selected>Normal</option>
            <option value="spacious">Spacious</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('graph.focus_depth', 'Focus Depth') }}</label>
          <select id="gvDepth" class="gv-select" onchange="onDepthChange()">
            <option value="1" selected>Depth 1 (Tetangga Langsung)</option>
            <option value="2">Depth 2 (2-Hop)</option>
          </select>
        </div>
        <div>
          <label style="display:block;font-size:0.74rem;font-weight:600;color:#475569;margin-bottom:4px;">{{ \App\Support\UiLocale::t('graph.focus_direction', 'Focus Direction') }}</label>
          <select id="gvDirection" class="gv-select" onchange="onDepthChange()">
            <option value="both" selected>{{ \App\Support\UiLocale::t('graph.both_directions', 'Incoming + Outgoing') }}</option>
            <option value="incoming">{{ \App\Support\UiLocale::t('graph.incoming_only', 'Incoming Only') }}</option>
            <option value="outgoing">{{ \App\Support\UiLocale::t('graph.outgoing_only', 'Outgoing Only') }}</option>
          </select>
        </div>
      </div>

      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;margin-top:12px;padding-top:10px;border-top:1px solid #e2e8f0;">
        <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:center;font-size:0.82rem;color:#334155;">
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;">
            <input type="checkbox" id="gvOfficial" checked onchange="loadGraph()"> {{ \App\Support\UiLocale::t('graph.official_toggle', 'Official Relationships') }}
          </label>
          @if($canViewProposals)
            <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;color:#b45309;">
              <input type="checkbox" id="gvPending" onchange="loadGraph()"> {{ \App\Support\UiLocale::t('graph.pending_toggle', 'Pending Proposals') }}
            </label>
          @endif
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;">
            <input type="checkbox" id="gvIsolated" checked onchange="loadGraph()"> {{ \App\Support\UiLocale::t('graph.isolated_toggle', 'Include Isolated Nodes') }}
          </label>
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;color:#0f766e;">
            <input type="checkbox" id="gvHierarchyOnly" onchange="loadGraph()"> {{ \App\Support\UiLocale::t('graph.hierarchy_toggle', 'Hierarchy Only') }}
          </label>
          <label style="display:inline-flex;align-items:center;gap:6px;cursor:pointer;font-weight:600;">
            <input type="checkbox" id="gvLabels" checked onchange="toggleNodeLabels()"> {{ \App\Support\UiLocale::t('graph.labels_toggle', 'Show Node Labels') }}
          </label>
        </div>
        <div style="display:flex;gap:8px;align-items:center;">
          <span id="gvFocusBadge" style="display:none;background:#dbeafe;color:#1e40af;padding:4px 10px;border-radius:999px;font-size:0.78rem;font-weight:600;"></span>
          <button type="button" class="gv-btn" onclick="resetAllFilters()">{{ \App\Support\UiLocale::t('graph.reset_filters', 'Reset Filters') }}</button>
        </div>
      </div>
    </div>

    {{-- Meta Summary & Isolated Explanation Banner --}}
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:10px;padding:10px 14px;background:#f1f5f9;border-radius:10px;font-size:0.8rem;color:#334155;">
      <div id="gvMetaStats" style="font-weight:600;">Memuat statistik graf...</div>
      <div style="color:#475569;">
        <strong>{{ \App\Support\UiLocale::t('graph.legend_isolated', 'Isolated Nodes') }}:</strong> {{ \App\Support\UiLocale::t('graph.isolated_note', 'Dokumen tanpa hubungan resmi yang tercatat. Status ini tidak berarti dokumen tidak diperlukan atau tidak sesuai ISO.') }}
      </div>
    </div>

    {{-- Error Banner --}}
    <div id="gvError" style="display:none;margin-bottom:10px;padding:10px 14px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;border-radius:10px;font-size:0.84rem;"></div>

    {{-- Legend --}}
    <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:center;font-size:0.76rem;color:#475569;margin-bottom:10px;">
      <span><span class="gv-legend-dot" style="background:#1d4ed8;"></span>PJM</span>
      <span><span class="gv-legend-dot" style="background:#7c3aed;"></span>MJM</span>
      <span><span class="gv-legend-dot" style="background:#059669;"></span>IK</span>
      <span><span class="gv-legend-dot" style="background:#0891b2;"></span>UT</span>
      <span><span class="gv-legend-dot" style="background:#475569;"></span>FR/DP/DE</span>
      <span><span class="gv-legend-dot" style="background:#cbd5e1;border:1px solid #64748b;"></span>{{ \App\Support\UiLocale::t('graph.legend_isolated', 'Isolated') }}</span>
      <span style="margin-left:8px;color:#0f766e;"><strong>━━▶</strong> {{ \App\Support\UiLocale::t('graph.legend_hierarchy', 'Hierarchy') }}</span>
      <span style="color:#1d4ed8;"><strong>━━▶</strong> {{ \App\Support\UiLocale::t('graph.legend_usage', 'Usage / Reference') }}</span>
      <span style="color:#0284c7;"><strong>━━▶</strong> {{ \App\Support\UiLocale::t('graph.legend_resp', 'Responsibility / Support') }}</span>
      <span style="color:#9333ea;"><strong>━━▶</strong> {{ \App\Support\UiLocale::t('graph.legend_external', 'External / Standard') }}</span>
      <span style="color:#64748b;"><strong>- - ▶</strong> {{ \App\Support\UiLocale::t('graph.legend_horizontal', 'Horizontal') }}</span>
      <span style="color:#059669;"><strong>●</strong> Incoming Highlight</span>
      <span style="color:#2563eb;"><strong>●</strong> Outgoing Highlight</span>
      @if($canViewProposals)
        <span style="color:#d97706;"><strong>- - ▶</strong> {{ \App\Support\UiLocale::t('graph.legend_pending', 'Pending Proposal') }}</span>
      @endif
    </div>

    {{-- Graph Stage (Fullscreen Target) --}}
    <div id="gvStage" class="gv-stage">

      {{-- Floating Fullscreen Toolbar (visible only in Fullscreen) --}}
      <div class="gv-fs-toolbar">
        <div style="font-weight:700;color:#0f172a;font-size:0.9rem;display:flex;align-items:center;gap:8px;">
          <span class="material-symbols-outlined" style="font-size:18px;color:#1d4ed8;">account_tree</span>
          Document Relationship Graph — Full Screen
        </div>
        <div style="display:flex;gap:6px;flex-wrap:wrap;align-items:center;">
          <button type="button" class="gv-btn" onclick="toggleInspector()" title="Show/Hide Inspector">
            <span class="material-symbols-outlined" style="font-size:17px;">dock_to_left</span> Inspector
          </button>
          <button type="button" class="gv-btn" onclick="zoomGraph(1.2)" title="Zoom In">
            <span class="material-symbols-outlined" style="font-size:17px;">zoom_in</span>
          </button>
          <button type="button" class="gv-btn" onclick="zoomGraph(0.83)" title="Zoom Out">
            <span class="material-symbols-outlined" style="font-size:17px;">zoom_out</span>
          </button>
          <button type="button" class="gv-btn" onclick="fitGraph()" title="Fit Screen">
            <span class="material-symbols-outlined" style="font-size:17px;">fit_screen</span> Fit
          </button>
          <button type="button" class="gv-btn" onclick="runSelectedLayout()" title="Reset Layout">
            <span class="material-symbols-outlined" style="font-size:17px;">refresh</span> Reset Layout
          </button>
          <button type="button" class="gv-btn gv-btn-primary" onclick="exitFullscreenMode()" title="Exit Full Screen (Esc)">
            <span class="material-symbols-outlined" style="font-size:17px;">fullscreen_exit</span> Exit Full Screen
          </button>
        </div>
      </div>

      <div class="gv-canvas-box">
        <div id="gvLoading" class="gv-loading">Memuat data graf...</div>
        <div id="cyGraph"></div>
      </div>

      <div id="gvInspector" class="gv-inspector">
        <div style="display:flex;justify-content:space-between;align-items:center;border-bottom:1px solid #f1f5f9;padding-bottom:10px;margin-bottom:12px;">
          <strong style="font-size:0.95rem;color:#0f172a;">Inspector</strong>
          <button type="button" class="gv-btn" style="height:28px;padding:0 10px;" onclick="toggleInspector(false)" title="Tutup Inspector">✕</button>
        </div>
        <div id="gvInspectorBody" style="font-size:0.84rem;color:#475569;">
          <p style="margin:0;color:#94a3b8;">Klik salah satu node dokumen atau garis relasi pada graf untuk melihat detail dan fokus neighborhood.</p>
        </div>
      </div>
    </div>

  </div>
</div>

<script src="{{ asset('vendor/cytoscape/cytoscape.min.js') }}"></script>
<script>
const graphDataUrl = @json(route('documents.graph.data'));
const nodeBaseUrl = @json(url('/documents/graph/node'));
const edgeBaseUrl = @json(url('/documents/graph/edge'));
const canViewProposals = @json($canViewProposals);

let cy = null;
let currentFocusId = null;
let currentDirection = 'both';
let searchDebounceTimer = null;
let isExpandedMode = false;
let isFullscreenMode = false;
let isInspectorOpen = window.innerWidth > 1024;
let isFilterBarOpen = true;
let canvasObserver = null;

const categoryColors = {
  PJM: '#1d4ed8',
  MJM: '#7c3aed',
  IK:  '#059669',
  UT:  '#0891b2',
  FR:  '#475569',
  DP:  '#334155',
  DE:  '#64748b',
};

function escapeHtml(s) {
  if (s === null || s === undefined) return '';
  return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
}

function syncStageClasses() {
  const stage = document.getElementById('gvStage');
  const wrap = document.getElementById('gvWrap');
  const btnInsp = document.getElementById('btnToggleInspector');
  const btnExp = document.getElementById('btnExpandGraph');
  const btnFs = document.getElementById('btnFullscreenGraph');

  wrap.classList.toggle('gv-expanded', isExpandedMode);
  document.body.classList.toggle('gv-hide-sidebar', isExpandedMode && !isFullscreenMode);

  stage.classList.toggle('gv-inspector-hidden', !isInspectorOpen);
  stage.classList.toggle('gv-floating-inspector', isFullscreenMode || isExpandedMode);

  btnInsp.classList.toggle('gv-active', isInspectorOpen);
  btnExp.classList.toggle('gv-active', isExpandedMode);
  btnExp.querySelector('.gv-btn-label').textContent = isExpandedMode ? 'Normal View' : 'Expand';
  btnFs.querySelector('.gv-btn-label').textContent = isFullscreenMode ? 'Exit Full Screen' : 'Full Screen';

  resizeCytoscapeOnly();
}

function resizeCytoscapeOnly() {
  requestAnimationFrame(() => {
    if (cy) {
      cy.resize();
    }
  });
}

function toggleInspector(forceState = null) {
  isInspectorOpen = forceState !== null ? Boolean(forceState) : !isInspectorOpen;
  syncStageClasses();
}

function toggleFiltersBar() {
  isFilterBarOpen = !isFilterBarOpen;
  document.getElementById('gvFilterBar').style.display = isFilterBarOpen ? 'block' : 'none';
  document.getElementById('btnToggleFilters').classList.toggle('gv-active', isFilterBarOpen);
  resizeCytoscapeOnly();
}

function toggleExpandedMode() {
  if (isFullscreenMode) return;
  isExpandedMode = !isExpandedMode;
  if (isExpandedMode) {
    isInspectorOpen = false;
  } else {
    isInspectorOpen = window.innerWidth > 1024;
  }
  syncStageClasses();
}

async function toggleFullscreenMode() {
  if (isFullscreenMode) {
    await exitFullscreenMode();
  } else {
    await enterFullscreenMode();
  }
}

async function enterFullscreenMode() {
  const stage = document.getElementById('gvStage');
  isFullscreenMode = true;
  isInspectorOpen = false;

  if (stage.requestFullscreen) {
    try {
      await stage.requestFullscreen();
    } catch (_) {
      stage.classList.add('gv-fullscreen-fallback');
    }
  } else {
    stage.classList.add('gv-fullscreen-fallback');
  }

  syncStageClasses();
  requestAnimationFrame(() => {
    if (cy) {
      cy.resize();
      cy.fit(undefined, 36);
    }
  });
}

async function exitFullscreenMode() {
  const stage = document.getElementById('gvStage');
  stage.classList.remove('gv-fullscreen-fallback');
  if (document.fullscreenElement) {
    try { await document.exitFullscreen(); } catch (_) {}
  }
  isFullscreenMode = false;
  isInspectorOpen = isExpandedMode ? false : (window.innerWidth > 1024);
  syncStageClasses();
}

document.addEventListener('fullscreenchange', () => {
  const stage = document.getElementById('gvStage');
  const active = document.fullscreenElement === stage;
  if (!active && isFullscreenMode && !stage.classList.contains('gv-fullscreen-fallback')) {
    isFullscreenMode = false;
    isInspectorOpen = isExpandedMode ? false : (window.innerWidth > 1024);
    syncStageClasses();
  }
});

document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && isFullscreenMode) {
    const stage = document.getElementById('gvStage');
    if (stage.classList.contains('gv-fullscreen-fallback')) {
      exitFullscreenMode();
    }
  }
});

function zoomGraph(factor) {
  if (!cy) return;
  const currentZoom = cy.zoom();
  const container = cy.container();
  cy.zoom({
    level: currentZoom * factor,
    renderedPosition: { x: container.clientWidth / 2, y: container.clientHeight / 2 },
  });
}

function getLayoutConfig(name, nodeCount) {
  const spacing = document.getElementById('gvSpacing')?.value || 'normal';
  const mult = spacing === 'spacious' ? 1.65 : (spacing === 'compact' ? 0.65 : 1);

  if (name === 'concentric') {
    return {
      name: 'concentric',
      animate: false,
      concentric: node => (node.data('official_degree') || 0) + (node.data('pending_degree') || 0) + (node.data('is_isolated') ? 0 : 1),
      levelWidth: () => 2,
      minNodeSpacing: Math.round(24 * mult),
    };
  }
  if (name === 'breadthfirst') {
    return { name: 'breadthfirst', directed: true, animate: false, spacingFactor: 1.15 * mult };
  }
  if (name === 'grid') {
    return { name: 'grid', animate: false, condense: spacing === 'compact' };
  }
  return {
    name: 'cose',
    animate: false,
    randomize: false,
    numIter: nodeCount > 200 ? 250 : 500,
    nodeRepulsion: Math.round(6000 * mult),
    idealEdgeLength: Math.round(90 * mult),
  };
}

function toggleNodeLabels() {
  if (!cy) return;
  const show = document.getElementById('gvLabels').checked;
  cy.style()
    .selector('node')
    .style('label', show ? 'data(label)' : '')
    .update();
}

function runSelectedLayout() {
  if (!cy) return;
  const layoutName = document.getElementById('gvLayout').value;
  cy.layout(getLayoutConfig(layoutName, cy.nodes().length)).run();
  cy.fit(undefined, 30);
}

function fitGraph() {
  if (cy) cy.fit(undefined, 30);
}

function onDepthChange() {
  currentDirection = document.getElementById('gvDirection').value;
  if (currentFocusId !== null) loadGraph();
}

function focusNeighborhood(docId, depth = null, direction = null) {
  currentFocusId = docId;
  if (depth !== null) {
    document.getElementById('gvDepth').value = String(depth);
  }
  if (direction !== null) {
    currentDirection = direction;
    document.getElementById('gvDirection').value = direction;
  } else {
    currentDirection = document.getElementById('gvDirection').value;
  }
  const activeDepth = document.getElementById('gvDepth').value;
  const badge = document.getElementById('gvFocusBadge');
  badge.style.display = 'inline-block';
  badge.innerHTML = `Focus: Doc #${docId} (D${activeDepth}, ${escapeHtml(currentDirection)}) <a href="#" onclick="clearFocus(event)" style="margin-left:6px;color:#1e3a8a;font-weight:700;">✕</a>`;
  loadGraph();
}

function clearFocus(e) {
  if (e) e.preventDefault();
  currentFocusId = null;
  currentDirection = 'both';
  document.getElementById('gvDirection').value = 'both';
  document.getElementById('gvFocusBadge').style.display = 'none';
  loadGraph();
}

function resetAllFilters() {
  document.getElementById('gvSearch').value = '';
  document.getElementById('gvDept').value = '';
  document.getElementById('gvCat').value = '';
  document.getElementById('gvRelType').value = '';
  document.getElementById('gvSemanticRole').value = '';
  document.getElementById('gvHierarchyOnly').checked = false;
  document.getElementById('gvOfficial').checked = true;
  if (canViewProposals) document.getElementById('gvPending').checked = false;
  document.getElementById('gvIsolated').checked = true;
  document.getElementById('gvLabels').checked = true;
  document.getElementById('gvSpacing').value = 'normal';
  document.getElementById('gvDepth').value = '1';
  document.getElementById('gvDirection').value = 'both';
  currentFocusId = null;
  currentDirection = 'both';
  document.getElementById('gvFocusBadge').style.display = 'none';
  loadGraph();
}

async function loadGraph() {
  const loading = document.getElementById('gvLoading');
  const errBox = document.getElementById('gvError');
  errBox.style.display = 'none';
  loading.style.display = 'flex';

  const params = new URLSearchParams();
  const search = document.getElementById('gvSearch').value.trim();
  const dept = document.getElementById('gvDept').value;
  const cat = document.getElementById('gvCat').value;
  const relType = document.getElementById('gvRelType').value;
  const semanticRole = document.getElementById('gvSemanticRole').value;
  const hierarchyOnly = document.getElementById('gvHierarchyOnly').checked;

  if (search) params.set('search', search);
  if (dept) params.set('department', dept);
  if (cat) params.set('category', cat);
  if (relType) params.set('relation_type', relType);
  if (semanticRole) params.set('semantic_role', semanticRole);
  if (hierarchyOnly) params.set('hierarchy_only', '1');
  params.set('show_official', document.getElementById('gvOfficial').checked ? '1' : '0');
  if (canViewProposals) {
    params.set('show_pending', document.getElementById('gvPending').checked ? '1' : '0');
  }
  params.set('include_isolated', document.getElementById('gvIsolated').checked ? '1' : '0');
  if (currentFocusId !== null) {
    params.set('focus_id', String(currentFocusId));
    params.set('depth', document.getElementById('gvDepth').value);
    params.set('direction', currentDirection);
  }

  try {
    const res = await fetch(`${graphDataUrl}?${params.toString()}`, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const payload = await res.json();
    renderGraph(payload);
  } catch (err) {
    errBox.textContent = 'Gagal memuat data graf: ' + err.message;
    errBox.style.display = 'block';
  } finally {
    loading.style.display = 'none';
  }
}

function renderGraph(payload) {
  const m = payload.meta || {};
  document.getElementById('gvMetaStats').textContent =
    `Nodes: ${m.total_nodes ?? 0} | Official Edges: ${m.official_edges_count ?? 0}` +
    (m.can_view_proposals ? ` | Pending Edges: ${m.pending_edges_count ?? 0}` : '') +
    ` | Isolated: ${m.isolated_nodes_count ?? 0}`;

  if (cy) {
    cy.destroy();
    cy = null;
  }

  const elements = [];
  (payload.nodes || []).forEach(n => {
    const bg = n.is_isolated ? '#cbd5e1' : (categoryColors[n.category_code] || '#475569');
    const border = n.is_isolated ? '#64748b' : '#0f172a';
    elements.push({
      data: { ...n, label: n.doc_code, bgColor: bg, borderColor: border }
    });
  });

  (payload.edges || []).forEach(e => {
    elements.push({ data: { ...e, display_label: e.semantic_role_label || e.relation_type } });
  });

  const showLabels = document.getElementById('gvLabels').checked;

  cy = cytoscape({
    container: document.getElementById('cyGraph'),
    elements,
    style: [
      {
        selector: 'node',
        style: {
          'label': showLabels ? 'data(label)' : '',
          'background-color': 'data(bgColor)',
          'border-color': 'data(borderColor)',
          'border-width': 1.5,
          'color': '#0f172a',
          'font-size': '10px',
          'font-weight': 600,
          'text-valign': 'bottom',
          'text-margin-y': 4,
          'width': 24,
          'height': 24,
        }
      },
      {
        selector: 'edge[edge_kind = "official"]',
        style: {
          'width': 2,
          'line-style': 'solid',
          'curve-style': 'bezier',
          'target-arrow-shape': 'triangle',
          'line-color': '#1d4ed8',
          'target-arrow-color': '#1d4ed8',
          'label': 'data(display_label)',
          'font-size': '8px',
          'color': '#334155',
          'text-background-color': '#fff',
          'text-background-opacity': 0.85,
        }
      },
      {
        selector: 'edge[edge_kind = "official"][relation_type = "supersedes"]',
        style: { 'line-color': '#7c3aed', 'target-arrow-color': '#7c3aed' }
      },
      {
        selector: 'edge[edge_kind = "official"][relation_type = "related"]',
        style: { 'line-color': '#475569', 'target-arrow-color': '#475569' }
      },
      {
        selector: 'edge[edge_kind = "official"][?is_hierarchical]',
        style: {
          'width': 3,
          'line-style': 'solid',
          'line-color': '#0f766e',
          'target-arrow-color': '#0f766e',
          'font-weight': 700,
          'color': '#0f766e',
        }
      },
      {
        selector: 'edge[edge_kind = "official"][semantic_role = "assigns_responsibility"], edge[edge_kind = "official"][semantic_role = "supports_process"]',
        style: {
          'width': 2,
          'line-style': 'solid',
          'line-color': '#0284c7',
          'target-arrow-color': '#0284c7',
        }
      },
      {
        selector: 'edge[edge_kind = "official"][semantic_role = "references_standard"], edge[edge_kind = "official"][semantic_role = "uses_external_document"]',
        style: {
          'width': 2,
          'line-style': 'solid',
          'line-color': '#9333ea',
          'target-arrow-color': '#9333ea',
        }
      },
      {
        selector: 'edge[edge_kind = "official"][semantic_role = "related_document"]',
        style: {
          'width': 1.6,
          'line-style': 'dashed',
          'line-color': '#64748b',
          'target-arrow-color': '#64748b',
        }
      },
      {
        selector: 'edge[edge_kind = "proposal"]',
        style: {
          'width': 1.8,
          'line-style': 'dashed',
          'curve-style': 'bezier',
          'target-arrow-shape': 'triangle',
          'line-color': '#d97706',
          'target-arrow-color': '#d97706',
          'label': 'data(display_label)',
          'font-size': '8px',
          'color': '#92400e',
        }
      },
      {
        selector: '.dimmed',
        style: { 'opacity': 0.16 }
      },
      {
        selector: 'node.focus-node',
        style: { 'border-width': 3.5, 'border-color': '#0f172a', 'width': 30, 'height': 30 }
      },
      {
        selector: 'node.dir-incoming',
        style: { 'border-width': 3, 'border-color': '#059669' }
      },
      {
        selector: 'node.dir-outgoing',
        style: { 'border-width': 3, 'border-color': '#2563eb' }
      },
      {
        selector: 'edge.dir-incoming',
        style: { 'line-color': '#059669', 'target-arrow-color': '#059669', 'width': 3 }
      },
      {
        selector: 'edge.dir-outgoing',
        style: { 'line-color': '#2563eb', 'target-arrow-color': '#2563eb', 'width': 3 }
      },
      {
        selector: 'edge.dir-pending-in',
        style: { 'line-color': '#f59e0b', 'target-arrow-color': '#f59e0b', 'width': 2.6 }
      },
      {
        selector: 'edge.dir-pending-out',
        style: { 'line-color': '#ea580c', 'target-arrow-color': '#ea580c', 'width': 2.6 }
      },
      {
        selector: ':selected',
        style: { 'border-width': 3, 'border-color': '#0f172a' }
      }
    ],
    layout: getLayoutConfig(document.getElementById('gvLayout').value, (payload.nodes || []).length),
  });

  function clearHighlightClasses() {
    cy.elements().removeClass('dimmed focus-node dir-incoming dir-outgoing dir-pending-in dir-pending-out');
  }

  cy.on('tap', 'node', evt => {
    const node = evt.target;
    clearHighlightClasses();
    cy.elements().addClass('dimmed');
    node.removeClass('dimmed').addClass('focus-node');

    const incomingEdges = node.incomers('edge');
    const incomingNodes = node.incomers('node');
    const outgoingEdges = node.outgoers('edge');
    const outgoingNodes = node.outgoers('node');

    incomingNodes.removeClass('dimmed').addClass('dir-incoming');
    outgoingNodes.removeClass('dimmed').addClass('dir-outgoing');

    incomingEdges.forEach(e => {
      e.removeClass('dimmed').addClass(e.data('edge_kind') === 'proposal' ? 'dir-pending-in' : 'dir-incoming');
    });
    outgoingEdges.forEach(e => {
      e.removeClass('dimmed').addClass(e.data('edge_kind') === 'proposal' ? 'dir-pending-out' : 'dir-outgoing');
    });

    loadNodeInspector(node.data('document_id'));
  });

  cy.on('tap', 'edge', evt => {
    const edge = evt.target;
    clearHighlightClasses();
    cy.elements().addClass('dimmed');
    edge.removeClass('dimmed');
    edge.connectedNodes().removeClass('dimmed');
    loadEdgeInspector(edge.data('edge_kind'), edge.data('record_id'));
  });

  cy.on('tap', evt => {
    if (evt.target === cy) {
      clearHighlightClasses();
    }
  });
}

const gvI18n = {{ \Illuminate\Support\Js::from([
  'nodeTitle'       => \App\Support\UiLocale::t('graph.node_title', 'Document Node'),
  'department'      => \App\Support\UiLocale::t('labels.department', 'Department'),
  'category'        => \App\Support\UiLocale::t('labels.category', 'Category'),
  'activeVersion'   => \App\Support\UiLocale::t('labels.active_version', 'Active Version'),
  'resetFullGraph'  => \App\Support\UiLocale::t('graph.reset_full_graph', 'Reset to Full Graph'),
  'openDocDetail'   => \App\Support\UiLocale::t('graph.open_doc_detail', 'Buka Detail Dokumen ↗'),
  'officialRelTitle'=> \App\Support\UiLocale::t('graph.official_rel_title', 'Official Relationship'),
  'pendingPropTitle'=> \App\Support\UiLocale::t('graph.pending_prop_title', 'Pending Proposal'),
  'type'            => \App\Support\UiLocale::t('labels.relation_type', 'Type'),
  'semanticRole'    => \App\Support\UiLocale::t('labels.semantic_role', 'Semantic Role'),
  'unassigned'      => \App\Support\UiLocale::t('graph.unassigned', 'Unassigned'),
  'origin'          => \App\Support\UiLocale::t('labels.origin', 'Origin'),
  'status'          => \App\Support\UiLocale::t('labels.status', 'Status'),
  'approvedBy'      => \App\Support\UiLocale::t('labels.approved_by', 'Approved By'),
  'rationale'       => \App\Support\UiLocale::t('labels.rationale', 'Rationale'),
  'confidence'      => \App\Support\UiLocale::t('labels.confidence', 'Confidence'),
  'evidence'        => \App\Support\UiLocale::t('labels.evidence', 'Evidence'),
  'openWorkspace'   => \App\Support\UiLocale::t('graph.open_in_workspace', 'Buka di Review Workspace ↗'),
]) }};

async function loadNodeInspector(docId) {
  toggleInspector(true);
  const body = document.getElementById('gvInspectorBody');
  body.innerHTML = '<p style="color:#64748b;">Memuat detail node...</p>';
  try {
    const res = await fetch(`${nodeBaseUrl}/${docId}`, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const d = await res.json();
    body.innerHTML = `
      <div style="font-size:0.74rem;font-weight:700;color:#64748b;text-transform:uppercase;">${escapeHtml(gvI18n.nodeTitle)}</div>
      <div style="font-size:1.05rem;font-weight:700;color:#0f172a;margin:4px 0;">${escapeHtml(d.doc_code)}</div>
      <div style="color:#334155;margin-bottom:10px;">${escapeHtml(d.title)}</div>
      <div style="font-size:0.8rem;line-height:1.6;margin-bottom:12px;">
        <div><strong>${escapeHtml(gvI18n.department)}:</strong> ${escapeHtml(d.department_code)} (${escapeHtml(d.department_name)})</div>
        <div><strong>${escapeHtml(gvI18n.category)}:</strong> ${escapeHtml(d.category_code)} (${escapeHtml(d.category_name)})</div>
        <div><strong>${escapeHtml(gvI18n.activeVersion)}:</strong> ${d.active_version ? `${escapeHtml(d.active_version.version_label)} (${escapeHtml(d.active_version.status)})` : 'NO_VERSION'}</div>
        <div><strong>Official Outgoing:</strong> ${d.outgoing_official_count} | <strong>Incoming:</strong> ${d.incoming_official_count}</div>
        ${canViewProposals ? `<div><strong>Pending Outgoing:</strong> ${d.outgoing_pending_count ?? 0} | <strong>Incoming:</strong> ${d.incoming_pending_count ?? 0}</div>` : ''}
      </div>
      <div style="display:flex;flex-direction:column;gap:6px;">
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:6px;">
          <button type="button" class="gv-btn gv-btn-primary" style="justify-content:center;" onclick="focusNeighborhood(${d.document_id}, 1, null)">
            Focus 1-Hop
          </button>
          <button type="button" class="gv-btn" style="justify-content:center;" onclick="focusNeighborhood(${d.document_id}, 2, null)">
            Focus 2-Hop
          </button>
        </div>
        <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:6px;">
          <button type="button" class="gv-btn" style="justify-content:center;font-size:0.75rem;padding:0 6px;" onclick="focusNeighborhood(${d.document_id}, null, 'incoming')">
            Incoming
          </button>
          <button type="button" class="gv-btn" style="justify-content:center;font-size:0.75rem;padding:0 6px;" onclick="focusNeighborhood(${d.document_id}, null, 'outgoing')">
            Outgoing
          </button>
          <button type="button" class="gv-btn" style="justify-content:center;font-size:0.75rem;padding:0 6px;" onclick="focusNeighborhood(${d.document_id}, null, 'both')">
            Both
          </button>
        </div>
        <button type="button" class="gv-btn" style="justify-content:center;" onclick="clearFocus(event)">
          ${escapeHtml(gvI18n.resetFullGraph)}
        </button>
        <a href="${d.detail_url}" class="gv-btn" style="justify-content:center;text-decoration:none;">
          ${escapeHtml(gvI18n.openDocDetail)}
        </a>
      </div>
    `;
  } catch (err) {
    body.innerHTML = `<div style="color:#b91c1c;">Gagal memuat node (${escapeHtml(err.message)}).</div>`;
  }
}

async function loadEdgeInspector(kind, id) {
  toggleInspector(true);
  const body = document.getElementById('gvInspectorBody');
  body.innerHTML = '<p style="color:#64748b;">Memuat detail relasi...</p>';
  try {
    const res = await fetch(`${edgeBaseUrl}/${kind}/${id}`, { headers: { 'Accept': 'application/json' } });
    if (!res.ok) throw new Error('HTTP ' + res.status);
    const e = await res.json();
    const isOff = e.edge_kind === 'official';
    body.innerHTML = `
      <div style="font-size:0.74rem;font-weight:700;color:${isOff ? '#166534' : '#b45309'};text-transform:uppercase;">
        ${escapeHtml(isOff ? gvI18n.officialRelTitle : gvI18n.pendingPropTitle)}
      </div>
      <div style="font-weight:700;color:#0f172a;margin:6px 0;">
        <a href="${e.source.detail_url}" style="color:#1d4ed8;text-decoration:none;">${escapeHtml(e.source.doc_code)}</a>
        →
        <a href="${e.target.detail_url}" style="color:#1d4ed8;text-decoration:none;">${escapeHtml(e.target.doc_code)}</a>
      </div>
      <div style="font-size:0.8rem;line-height:1.6;">
        <div><strong>${escapeHtml(gvI18n.type)}:</strong> ${escapeHtml(isOff ? e.relation_type : e.proposed_relation_type)}</div>
        <div><strong>${escapeHtml(gvI18n.semanticRole)}:</strong> ${e.semantic_role_label ? `<span style="font-weight:600;color:#0f766e;">${escapeHtml(e.semantic_role_label)}</span>` : `<span style="color:#64748b;">${escapeHtml(gvI18n.unassigned)}</span>`}</div>
        ${e.semantic_role_description ? `<div style="font-size:0.75rem;color:#475569;margin:2px 0 4px 0;">${escapeHtml(e.semantic_role_description)}</div>` : ''}
        <div><strong>${escapeHtml(gvI18n.origin)}:</strong> ${escapeHtml(e.origin)}</div>
        <div><strong>${escapeHtml(gvI18n.status)}:</strong> ${escapeHtml(e.status)}</div>
        ${isOff ? `
          <div><strong>${escapeHtml(gvI18n.approvedBy)}:</strong> ${escapeHtml(e.approved_by ?? '-')} (${escapeHtml(e.approved_at ?? '-')})</div>
          <div><strong>${escapeHtml(gvI18n.rationale)}:</strong> ${escapeHtml(e.rationale ?? '-')}</div>
        ` : `
          <div><strong>${escapeHtml(gvI18n.confidence)}:</strong> ${e.confidence ?? '-'}</div>
          <div><strong>${escapeHtml(gvI18n.evidence)}:</strong> ${escapeHtml(e.evidence ?? '-')}</div>
          <div><strong>${escapeHtml(gvI18n.rationale)}:</strong> ${escapeHtml(e.rationale ?? '-')}</div>
          ${e.review_url ? `<div style="margin-top:10px;"><a href="${e.review_url}" class="gv-btn gv-btn-primary" style="justify-content:center;text-decoration:none;">${escapeHtml(gvI18n.openWorkspace)}</a></div>` : ''}
        `}
      </div>
    `;
  } catch (err) {
    body.innerHTML = `<div style="color:#b91c1c;">Gagal memuat detail relasi (${escapeHtml(err.message)}).</div>`;
  }
}

document.getElementById('gvSearch').addEventListener('input', () => {
  clearTimeout(searchDebounceTimer);
  searchDebounceTimer = setTimeout(() => loadGraph(), 300);
});

document.addEventListener('DOMContentLoaded', () => {
  if (typeof ResizeObserver !== 'undefined') {
    canvasObserver = new ResizeObserver(() => resizeCytoscapeOnly());
    canvasObserver.observe(document.getElementById('cyGraph'));
  }
  window.addEventListener('iso-sidebar-toggled', () => resizeCytoscapeOnly());
  syncStageClasses();
  loadGraph();
});
</script>
@endsection
