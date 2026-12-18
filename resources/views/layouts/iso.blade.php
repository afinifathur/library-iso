{{-- resources/views/layouts/iso.blade.php --}}
<!doctype html>
<html lang="{{ \App\Support\UiLocale::isMandarin() ? 'zh-Hant-TW' : 'en' }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width,initial-scale=1">
  <title>@yield('title', 'ISO Library')</title>

  <link rel="stylesheet" href="{{ asset('css/style.css') }}">
  <link rel="stylesheet" href="{{ asset('vendor/material-symbols/material-symbols.css') }}">

  <script>
    (function () {
      try {
        if (window.innerWidth > 768 && localStorage.getItem('iso_sidebar_collapsed') === '1') {
          document.documentElement.classList.add('iso-sidebar-collapsed');
        }
      } catch (e) {}
    })();
  </script>

  <style>
    /* ============================================================
       WAVE 2 — SIDEBAR SHELL
       All rules scoped to sidebar/topbar/layout structure only.
       Page content styles untouched.
    ============================================================ */

    /* Reset body for sidebar layout */
    body {
      margin: 0;
      padding: 0;
      display: block;
      background: #faf8ff;
      font-family: "Inter", system-ui, -apple-system, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
      color: #191b23;
    }

    /* Material Symbols baseline */
    .material-symbols-outlined {
      font-variation-settings: 'FILL' 0, 'wght' 400, 'GRAD' 0, 'opsz' 20;
      vertical-align: middle;
      font-size: 20px;
      line-height: 1;
      flex-shrink: 0;
    }

    /* ---- SIDEBAR ---- */
    .iso-sidebar {
      position: fixed;
      left: 0;
      top: 0;
      width: 220px;
      height: 100vh;
      background: #ffffff;
      border-right: 1px solid #c3c6d7;
      display: flex;
      flex-direction: column;
      z-index: 200;
      overflow-y: auto;
      overflow-x: hidden;
      transition: transform 0.28s ease, width 0.22s ease;
    }

    /* Sidebar brand */
    .iso-sidebar-brand {
      padding: 20px 16px 16px;
      border-bottom: 1px solid #ededf9;
      flex-shrink: 0;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 8px;
    }
    .iso-sidebar-brand-text {
      min-width: 0;
    }
    .iso-sidebar-toggle {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      width: 28px;
      height: 28px;
      border-radius: 6px;
      border: 1px solid #e2e4f0;
      background: #f8f9fc;
      color: #434655;
      cursor: pointer;
      flex-shrink: 0;
      padding: 0;
      transition: background 0.15s, color 0.15s;
    }
    .iso-sidebar-toggle:hover {
      background: #e7e7f3;
      color: #004ac6;
    }
    .iso-sidebar-brand-name {
      font-size: 15px;
      font-weight: 700;
      color: #004ac6;
      letter-spacing: -0.01em;
      margin: 0 0 2px;
    }
    .iso-sidebar-brand-sub {
      font-size: 11px;
      color: #434655;
      margin: 0;
    }

    /* Nav groups */
    .iso-nav-group {
      padding: 12px 0 4px;
    }
    .iso-nav-group-label {
      font-size: 10px;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: #737686;
      padding: 0 16px 6px;
      display: block;
    }

    /* Nav links */
    .iso-nav-link {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 16px;
      font-size: 13px;
      font-weight: 500;
      color: #434655;
      text-decoration: none;
      border-left: 2px solid transparent;
      transition: background 0.15s, color 0.15s;
      white-space: nowrap;
    }
    .iso-nav-link:hover {
      background: #e7e7f3;
      color: #191b23;
      text-decoration: none;
    }
    .iso-nav-link.active {
      background: #d5e3fc;
      color: #004ac6;
      border-left-color: #004ac6;
      font-weight: 600;
    }
    .iso-nav-link.active .material-symbols-outlined {
      color: #004ac6;
    }

    /* Sidebar footer (user section) */
    .iso-sidebar-footer {
      margin-top: auto;
      border-top: 1px solid #c3c6d7;
      padding: 8px 0;
      flex-shrink: 0;
    }
    .iso-sidebar-user {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px 16px;
      font-size: 13px;
      font-weight: 500;
      color: #434655;
    }
    .iso-sidebar-user .material-symbols-outlined {
      color: #737686;
    }
    .iso-logout-btn {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 16px;
      width: 100%;
      text-align: left;
      background: none;
      border: none;
      cursor: pointer;
      font-size: 13px;
      font-weight: 500;
      color: #434655;
      transition: background 0.15s, color 0.15s;
    }
    .iso-logout-btn:hover {
      background: #e7e7f3;
      color: #ba1a1a;
    }
    .iso-logout-btn:hover .material-symbols-outlined {
      color: #ba1a1a;
    }

    /* ---- TOPBAR (content area only, not full-width) ---- */
    .iso-topbar {
      position: fixed;
      top: 0;
      left: 220px;
      right: 0;
      height: 56px;
      background: #ffffff;
      border-bottom: 1px solid #c3c6d7;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 24px;
      z-index: 100;
      transition: left 0.22s ease;
    }
    .iso-topbar-title {
      font-size: 15px;
      font-weight: 600;
      color: #191b23;
      margin: 0;
      min-width: 0;
      overflow: hidden;
      text-overflow: ellipsis;
      white-space: nowrap;
    }
    .iso-topbar-right {
      display: flex;
      align-items: center;
      gap: 12px;
      font-size: 13px;
      color: #434655;
    }
    .iso-topbar-user {
      display: flex;
      align-items: center;
      gap: 6px;
      font-weight: 500;
    }
    .iso-locale-btn {
      display: inline-flex;
      align-items: center;
      gap: 5px;
      padding: 5px 11px;
      border-radius: 999px;
      border: 1px solid #c3c6d7;
      background: #f8f9fc;
      color: #191b23;
      font-size: 12px;
      font-weight: 600;
      cursor: pointer;
      white-space: nowrap;
      transition: background 0.15s, border-color 0.15s, color 0.15s;
    }
    .iso-locale-btn:hover {
      background: #e7e7f3;
      border-color: #004ac6;
      color: #004ac6;
    }
    .iso-locale-btn.is-mandarin {
      background: #eef2ff;
      border-color: #004ac6;
      color: #004ac6;
    }

    /* ---- MAIN CONTENT AREA ---- */
    .iso-shell {
      margin-left: 220px;
      padding-top: 56px;
      min-height: 100vh;
      min-width: 0;
      box-sizing: border-box;
      transition: margin-left 0.22s ease;
    }
    .iso-main {
      width: 100%;
      max-width: none;
      margin: 0;
      padding: 20px 24px;
      box-sizing: border-box;
      min-width: 0;
    }
    .iso-main > .container {
      max-width: none;
      width: 100%;
      margin: 0;
      padding: 0;
    }

    /* Override old page-card centering for sidebar layout */
    .page-card {
      max-width: none;
      margin: 0;
      background: transparent;
      box-shadow: none;
      padding: 0;
    }

    /* Keep cards rendered within content working */
    .card {
      border-radius: 6px;
      box-shadow: 0 1px 4px rgba(25, 27, 35, 0.06);
      background: #fff;
    }
    .table thead th { background: #f3f3fe; border-bottom: 1px solid #c3c6d7; }
    .btn { border-radius: 6px; padding: .45rem .75rem; }
    .btn-sm { padding: .25rem .6rem; font-size: .85rem; }
    .table td, .table th { vertical-align: middle; }
    .approval-actions .btn { margin-right: 6px; }
    .login-card .card { border: none; }
    .login-card .form-control { border-radius: 6px; padding: .6rem .75rem; }
    .footer-small { margin-top: 24px; font-size: 12px; color: #737686; text-align: center; padding: 10px 0; }

    /* ---- MOBILE OVERLAY ---- */
    .iso-overlay {
      display: none;
      position: fixed;
      inset: 0;
      background: rgba(25, 27, 35, 0.45);
      z-index: 199;
    }
    .iso-overlay.active { display: block; }

    /* ---- HAMBURGER ---- */
    .iso-hamburger {
      display: none;
      position: fixed;
      top: 12px;
      left: 12px;
      z-index: 201;
      background: #004ac6;
      color: #fff;
      border: none;
      border-radius: 6px;
      padding: 6px 8px;
      cursor: pointer;
      line-height: 1;
    }

    /* ---- LOGIN PAGE (no sidebar) ---- */
    .iso-login-page body,
    body.iso-login-body {
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
      padding: 20px;
    }
    .iso-topbar.login-hidden,
    .iso-sidebar.login-hidden,
    .iso-overlay.login-hidden {
      display: none !important;
    }
    .iso-shell.login-page {
      margin-left: 0;
      padding-top: 0;
      display: flex;
      align-items: center;
      justify-content: center;
      min-height: 100vh;
    }

    /* ---- DESKTOP COLLAPSED SIDEBAR ---- */
    @media (min-width: 769px) {
      html.iso-sidebar-collapsed .iso-sidebar {
        width: 64px;
      }
      html.iso-sidebar-collapsed .iso-topbar {
        left: 64px;
      }
      html.iso-sidebar-collapsed .iso-shell {
        margin-left: 64px;
      }
      html.iso-sidebar-collapsed .iso-sidebar-brand {
        padding: 14px 10px;
        justify-content: center;
      }
      html.iso-sidebar-collapsed .iso-sidebar-brand-text,
      html.iso-sidebar-collapsed .iso-nav-group-label,
      html.iso-sidebar-collapsed .iso-nav-text,
      html.iso-sidebar-collapsed .iso-nav-badge {
        display: none;
      }
      html.iso-sidebar-collapsed .iso-nav-link,
      html.iso-sidebar-collapsed .iso-sidebar-user,
      html.iso-sidebar-collapsed .iso-logout-btn {
        justify-content: center !important;
        padding: 10px 0;
        gap: 0;
      }
      html.iso-sidebar-collapsed .iso-nav-link {
        border-left-width: 3px;
      }
    }

    /* ---- RESPONSIVE ---- */
    @media (max-width: 768px) {
      .iso-hamburger { display: flex; align-items: center; }
      .iso-sidebar-toggle { display: none; }
      .iso-sidebar { transform: translateX(-220px); }
      .iso-sidebar.open { transform: translateX(0); }
      .iso-topbar { left: 0; padding: 0 12px 0 64px; gap: 8px; }
      .iso-shell { margin-left: 0; }
      .iso-main { padding: 14px 12px; }
    }

    /* Scrollbar */
    .iso-sidebar::-webkit-scrollbar { width: 4px; }
    .iso-sidebar::-webkit-scrollbar-track { background: transparent; }
    .iso-sidebar::-webkit-scrollbar-thumb { background: #c3c6d7; border-radius: 4px; }
  </style>

</head>

<body>

@php
  $isLogin = Request::is('login') || Route::is('login');
  $pageTitle = View::yieldContent('title') ?: 'ISO Library';
  $email    = Auth::check() ? (Auth::user()->email ?? '') : '';
  $username = $email ? (explode('@', strtolower($email))[0] ?? (Auth::user()->name ?? 'user')) : '';
@endphp

{{-- ============================================================
     SIDEBAR — hidden on login page
============================================================ --}}
@if(!$isLogin)

  {{-- Mobile overlay --}}
  <div class="iso-overlay" id="iso-overlay"></div>

  {{-- Hamburger --}}
  <button class="iso-hamburger" id="iso-hamburger" aria-label="Toggle menu">
    <span class="material-symbols-outlined" style="font-size:22px;">menu</span>
  </button>

  {{-- Sidebar --}}
  <aside class="iso-sidebar" id="iso-sidebar" aria-label="Main navigation">

    {{-- Brand --}}
    <div class="iso-sidebar-brand">
      <div class="iso-sidebar-brand-text">
        <p class="iso-sidebar-brand-name">Document Control</p>
        <p class="iso-sidebar-brand-sub">ISO 9001:2015 Management</p>
      </div>
      <button type="button"
              class="iso-sidebar-toggle"
              id="iso-sidebar-toggle"
              title="Collapse sidebar"
              aria-label="Toggle sidebar"
              aria-expanded="true">
        <span class="material-symbols-outlined">chevron_left</span>
      </button>
    </div>

    {{-- MAIN group --}}
    <div class="iso-nav-group">
      <span class="iso-nav-group-label">{{ \App\Support\UiLocale::t('nav.group_main', 'Main') }}</span>

      <a href="{{ route('dashboard.index') }}"
         class="iso-nav-link {{ request()->routeIs('dashboard.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">dashboard</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.dashboard', 'Dashboard') }}</span>
      </a>

      <a href="{{ route('documents.index') }}"
         class="iso-nav-link {{ (request()->routeIs('documents.*') && !request()->routeIs('documents.explorer') && !request()->routeIs('documents.graph*')) || request()->routeIs('versions.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">description</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.documents', 'Documents') }}</span>
      </a>

      <a href="{{ route('documents.explorer') }}"
         class="iso-nav-link {{ request()->routeIs('documents.explorer') ? 'active' : '' }}">
        <span class="material-symbols-outlined">inventory_2</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.document_explorer', 'Document Explorer') }}</span>
      </a>

      <a href="{{ route('documents.graph') }}"
         class="iso-nav-link {{ request()->routeIs('documents.graph*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">account_tree</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.graph_view', 'Graph View') }}</span>
      </a>

      @auth
        @if(auth()->user()->can('viewAnyProposal', \App\Models\DocumentRelationProposal::class))
          @php
            $scopedRelPending = \App\Models\DocumentRelationProposal::visibleTo(auth()->user())
                ->whereIn('status', ['pending_review', 'clarification_needed'])
                ->count();
          @endphp
          <a href="{{ route('relations.proposals.index') }}"
             class="iso-nav-link {{ request()->routeIs('relations.proposals.*') ? 'active' : '' }}"
             style="justify-content:space-between;">
            <span style="display:inline-flex;align-items:center;gap:10px;">
              <span class="material-symbols-outlined">hub</span>
              <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.relationship_review', 'Relationship Review') }}</span>
            </span>
            @if($scopedRelPending > 0)
              <span class="iso-nav-badge" style="background:#ef4444;color:#fff;font-size:11px;font-weight:700;padding:1px 7px;border-radius:999px;">
                {{ $scopedRelPending }}
              </span>
            @endif
          </a>
        @endif
      @endauth

      @auth
        @if(auth()->user()->hasAnyRole(['kabag','admin','mr','director']))
          <a href="{{ route('drafts.index') }}"
             class="iso-nav-link {{ request()->routeIs('drafts.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined">edit_document</span>
            <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.draft_container', 'Draft Container') }}</span>
          </a>
        @endif
      @endauth

      @auth
        @if(auth()->user()->hasAnyRole(['mr','director']))
          <a href="{{ route('approval.index') }}"
             class="iso-nav-link {{ request()->routeIs('approval.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined">task_alt</span>
            <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.approval_queue', 'Approval Queue') }}</span>
          </a>
        @endif
      @endauth

      @auth
        @if(auth()->user()->hasAnyRole(['kabag','admin','mr','director']))
          <a href="{{ route('reviews.due') }}"
             class="iso-nav-link {{ request()->routeIs('reviews.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined">fact_check</span>
            <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.review_program', 'Review Program') }}</span>
          </a>
        @endif
      @endauth
    </div>

    {{-- ADMINISTRATION group --}}
    <div class="iso-nav-group">
      <span class="iso-nav-group-label">{{ \App\Support\UiLocale::t('nav.group_administration', 'Administration') }}</span>

      <a href="{{ route('categories.index') }}"
         class="iso-nav-link {{ request()->routeIs('categories.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">folder_open</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.categories', 'Categories') }}</span>
      </a>

      <a href="{{ route('departments.index') }}"
         class="iso-nav-link {{ request()->routeIs('departments.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">corporate_fare</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.departments', 'Departments') }}</span>
      </a>
    </div>

    {{-- COMPLIANCE group --}}
    <div class="iso-nav-group">
      <span class="iso-nav-group-label">{{ \App\Support\UiLocale::t('nav.group_compliance', 'Compliance') }}</span>

      @auth
        @if(auth()->user()->hasAnyRole(['mr','director']))
          <a href="{{ route('audit.index') }}"
             class="iso-nav-link {{ request()->routeIs('audit.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined">manage_search</span>
            <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.audit_trail', 'Audit Trail') }}</span>
          </a>
        @endif

        @if(auth()->user()->hasAnyRole(['admin','mr','director']))
          <a href="{{ route('distribution.index') }}"
             class="iso-nav-link {{ request()->routeIs('distribution.*') ? 'active' : '' }}">
            <span class="material-symbols-outlined">assignment_ind</span>
            <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.distribution_register', 'Distribution Register') }}</span>
          </a>
        @endif
      @endauth

      <a href="{{ route('recycle.index') }}"
         class="iso-nav-link {{ request()->routeIs('recycle.*') || request()->routeIs('revision.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">delete_sweep</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.recycle_bin', 'Recycle Bin') }}</span>
      </a>
    </div>

    {{-- MEASUREMENT group --}}
    <div class="iso-nav-group">
      <span class="iso-nav-group-label">{{ \App\Support\UiLocale::t('nav.group_measurement', 'Measurement') }}</span>

      <a href="{{ route('measurement-assets.index') }}"
         class="iso-nav-link {{ request()->routeIs('measurement-assets.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">monitoring</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.measurement_resources', 'Monitoring & Measuring Resources') }}</span>
      </a>
    </div>

    {{-- QUALITY MANAGEMENT group --}}
    <div class="iso-nav-group">
      <span class="iso-nav-group-label">{{ \App\Support\UiLocale::t('nav.group_quality_management', 'Quality Management') }}</span>

      <a href="{{ route('quality-objectives.dashboard') }}"
         class="iso-nav-link {{ request()->routeIs('quality-objectives.dashboard') ? 'active' : '' }}">
        <span class="material-symbols-outlined">monitoring</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.qms_dashboard', 'QMS Dashboard') }}</span>
      </a>

      <a href="{{ route('quality-objectives.objectives.index') }}"
         class="iso-nav-link {{ request()->routeIs('quality-objectives.objectives.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">track_changes</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.quality_objectives', 'Quality Objectives') }}</span>
      </a>

      <a href="{{ route('quality-objectives.periods.index') }}"
         class="iso-nav-link {{ request()->routeIs('quality-objectives.periods.*') ? 'active' : '' }}">
        <span class="material-symbols-outlined">calendar_today</span>
        <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.quality_periods', 'Periode Sasaran') }}</span>
      </a>
    </div>

    {{-- USER section --}}
    @auth
      <div class="iso-sidebar-footer">
        <div class="iso-sidebar-user">
          <span class="material-symbols-outlined">account_circle</span>
          <span class="iso-nav-text">{{ $username }}</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
          @csrf
          <button type="submit" class="iso-logout-btn" title="{{ \App\Support\UiLocale::t('nav.logout', 'Logout') }}">
            <span class="material-symbols-outlined">logout</span>
            <span class="iso-nav-text">{{ \App\Support\UiLocale::t('nav.logout', 'Logout') }}</span>
          </button>
        </form>
      </div>
    @endauth

  </aside>

  {{-- TOPBAR --}}
  <header class="iso-topbar">
    <h1 class="iso-topbar-title">@yield('title', 'ISO Library')</h1>
    <div class="iso-topbar-right">
      @auth
        <form method="POST" action="{{ route('locale.toggle') }}" style="margin:0;">
          @csrf
          <input type="hidden" name="redirect_to" value="{{ request()->fullUrl() }}">
          <button type="submit"
                  id="iso-locale-toggle"
                  class="iso-locale-btn {{ \App\Support\UiLocale::isMandarin() ? 'is-mandarin' : '' }}"
                  title="{{ \App\Support\UiLocale::isMandarin() ? 'Switch back to Default Mode' : 'Switch UI to Traditional Chinese (zh-TW)' }}">
            <span class="material-symbols-outlined" style="font-size:16px;">translate</span>
            <span>{{ \App\Support\UiLocale::isMandarin() ? \App\Support\UiLocale::t('toggle.to_default', 'Default Mode') : \App\Support\UiLocale::t('toggle.to_mandarin', '繁體中文') }}</span>
          </button>
        </form>
        <div class="iso-topbar-user">
          <span class="material-symbols-outlined" style="font-size:18px;color:#737686;">account_circle</span>
          <span>{{ $username }}</span>
        </div>
      @endauth
    </div>
  </header>

@endif

{{-- ============================================================
     MAIN CONTENT SHELL
============================================================ --}}
<div class="iso-shell {{ $isLogin ? 'login-page' : '' }}">
  <main class="{{ $isLogin ? '' : 'iso-main' }}">
    @yield('content')
    @if(!$isLogin)
      <div class="footer-small">&copy; {{ date('Y') }} ISO Library &mdash; Peroni Karya Sentra</div>
    @endif
  </main>
</div>

{{-- ============================================================
     SIDEBAR TOGGLE — Vanilla JS, mobile only
============================================================ --}}
@if(!$isLogin)
<script>
(function () {
  var sidebar  = document.getElementById('iso-sidebar');
  var overlay  = document.getElementById('iso-overlay');
  var hamburger = document.getElementById('iso-hamburger');
  if (!sidebar || !overlay || !hamburger) return;

  function openSidebar() {
    sidebar.classList.add('open');
    overlay.classList.add('active');
    hamburger.setAttribute('aria-expanded', 'true');
  }
  function closeSidebar() {
    sidebar.classList.remove('open');
    overlay.classList.remove('active');
    hamburger.setAttribute('aria-expanded', 'false');
  }

  hamburger.addEventListener('click', function () {
    sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
  });
  overlay.addEventListener('click', closeSidebar);

  // Close on Escape
  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSidebar();
  });

  // Desktop sidebar collapse/expand with localStorage persistence
  var toggleBtn = document.getElementById('iso-sidebar-toggle');
  var STORAGE_KEY = 'iso_sidebar_collapsed';

  // Ensure every nav link has a native tooltip for collapsed mode
  sidebar.querySelectorAll('.iso-nav-link').forEach(function (link) {
    if (!link.getAttribute('title')) {
      var labelEl = link.querySelector('.iso-nav-text');
      if (labelEl) {
        link.setAttribute('title', labelEl.textContent.trim());
      }
    }
  });

  function syncToggleUI(collapsed) {
    if (!toggleBtn) return;
    var icon = toggleBtn.querySelector('.material-symbols-outlined');
    if (icon) {
      icon.textContent = collapsed ? 'chevron_right' : 'chevron_left';
    }
    toggleBtn.setAttribute('title', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
    toggleBtn.setAttribute('aria-expanded', collapsed ? 'false' : 'true');
  }

  syncToggleUI(document.documentElement.classList.contains('iso-sidebar-collapsed'));

  if (toggleBtn) {
    toggleBtn.addEventListener('click', function () {
      var collapsed = document.documentElement.classList.toggle('iso-sidebar-collapsed');
      try {
        localStorage.setItem(STORAGE_KEY, collapsed ? '1' : '0');
      } catch (e) {}
      syncToggleUI(collapsed);
      window.dispatchEvent(new CustomEvent('iso-sidebar-toggled', { detail: { collapsed: collapsed } }));
      window.dispatchEvent(new Event('resize'));
      setTimeout(function () {
        window.dispatchEvent(new CustomEvent('iso-sidebar-toggled', { detail: { collapsed: collapsed } }));
        window.dispatchEvent(new Event('resize'));
      }, 240);
    });
  }
}());
</script>
@endif

{{-- ============================================================
     FORCE ENABLE APPROVE/REJECT BUTTONS — MVP PATCH
     DO NOT REMOVE OR MODIFY THIS SCRIPT BLOCK
============================================================ --}}
<script>
  (function forceEnableApproveButtonsForMVP() {
    /**
     * Purpose:
     * - Remove disabled attributes from buttons so Approve/Reject are clickable immediately.
     * - Mark approve forms to avoid JS guards that might intercept submission.
     *
     * Usage: paste this script into your layout (same file where approval helper runs).
     */
    function enableAllApproveButtons() {
      try {
        document.querySelectorAll('.btn-approve, .btn-reject').forEach(btn => {
          btn.removeAttribute('disabled');
          btn.removeAttribute('aria-disabled');
          // ensure pointer events are allowed
          btn.style.pointerEvents = '';
          btn.style.opacity = '';
        });

        // If there are guard flags set by other scripts (e.g. __isoGuard false),
        // set them to true so attachApproveGuards won't prevent submit.
        document.querySelectorAll('form.action-form-approve, form[action*="/approval/"][method="POST"]').forEach(f => {
          try { f.__isoGuard = true; } catch(e){}
        });

      } catch(e) {
        console.warn('forceEnableApproveButtonsForMVP error', e);
      }
    }

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', enableAllApproveButtons);
    } else {
      enableAllApproveButtons();
    }

    // also observe for dynamically loaded rows (AJAX)
    try {
      const obs = new MutationObserver(muts => {
        enableAllApproveButtons();
      });
      obs.observe(document.body, { childList: true, subtree: true });
      window.__forceEnableApproveButtonsForMVP = { enableAllApproveButtons, _observer: obs };
    } catch(e) {
      window.__forceEnableApproveButtonsForMVP = { enableAllApproveButtons };
    }
  })();
</script>

  {{-- SweetAlert2 (LOCAL) --}}
  <script src="{{ asset('vendor/sweetalert2/sweetalert2.all.min.js') }}"></script>

  <script>
    (function () {
      @if(session('success'))
        Swal.fire({ icon:'success', title:@json(\App\Support\UiLocale::t('alerts.success', 'Berhasil')), text:@json(session('success')), toast:true, position:'top-end', showConfirmButton:false, timer:2500, timerProgressBar:true });
      @endif
      @if(session('error'))
        Swal.fire({ icon:'error', title:@json(\App\Support\UiLocale::t('alerts.warning', 'Perhatian')), text:@json(session('error')), confirmButtonText:@json(\App\Support\UiLocale::t('alerts.close', 'Tutup')) });
      @endif
      @if(session('warning'))
        Swal.fire({ icon:'warning', title:@json(\App\Support\UiLocale::t('alerts.warning', 'Perhatian')), text:@json(session('warning')), confirmButtonText:@json(\App\Support\UiLocale::t('alerts.close', 'Tutup')) });
      @endif
      @if(session('pending'))
        @if(Route::has('approval.index'))
          Swal.fire({
            icon:'warning', title:@json(\App\Support\UiLocale::t('alerts.pending', 'Pending')), text:@json(session('pending')), showCancelButton:true,
            confirmButtonText:@json(\App\Support\UiLocale::t('alerts.view_queue', 'Lihat Antrian')), cancelButtonText:@json(\App\Support\UiLocale::t('alerts.close', 'Tutup'))
          }).then(result => { if (result.isConfirmed) window.location = @json(route('approval.index')); });
        @else
          Swal.fire({ icon:'warning', title:@json(\App\Support\UiLocale::t('alerts.pending', 'Pending')), text:@json(session('pending')), confirmButtonText:@json(\App\Support\UiLocale::t('alerts.close', 'Tutup')) });
        @endif
      @endif
    })();
  </script>

@yield('scripts')
@stack('scripts')

</body>
</html>
