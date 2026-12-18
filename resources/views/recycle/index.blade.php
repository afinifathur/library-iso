{{-- resources/views/recycle/index.blade.php --}}
@extends('layouts.iso')

@section('title', \App\Support\UiLocale::t('admin.recycle_bin_title', 'Recycle Bin'))

@section('content')
  <div class="card" style="padding:18px;">
    <h3>{{ \App\Support\UiLocale::t('recycle.heading', 'Recycle Bin — Trashed Versions') }}</h3>
    <p>{{ \App\Support\UiLocale::t('recycle.subtitle', 'Daftar versi yang dipindahkan ke Recycle Bin. Restore atau hapus permanen.') }}</p>

    <div style="width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;">
    <table class="table" style="width:100%; margin-top:12px;">
      <thead>
        <tr>
          <th></th>
          <th>{{ \App\Support\UiLocale::t('labels.doc_code', 'Doc Code') }}</th>
          <th>{{ \App\Support\UiLocale::t('labels.doc_title', 'Title') }}</th>
          <th>{{ \App\Support\UiLocale::t('recycle.version', 'Version') }}</th>
          <th>{{ \App\Support\UiLocale::t('recycle.submitter', 'Pengaju') }}</th>
          <th>{{ \App\Support\UiLocale::t('recycle.when', 'When') }}</th>
          <th>{{ \App\Support\UiLocale::t('labels.action', 'Aksi') }}</th>
        </tr>
      </thead>
      <tbody>
        @foreach($rows as $row)
          <tr>
            <td><input type="checkbox" /></td>
            <td>{{ optional($row->document)->doc_code }}</td>
            <td>{{ optional($row->document)->title }}</td>
            <td>{{ $row->version_label }}</td>
            <td>{{ optional($row->creator)->email ?? '—' }}</td>
            <td>{{ optional($row->updated_at)->format('Y-m-d') }}</td>
            <td style="display:flex;gap:8px;">
              <form method="POST" action="{{ route('recycle.restore', $row->id) }}">
                @csrf
                <button class="btn" type="submit" style="background:#10b981;color:#fff;border:none;border-radius:6px;padding:.3rem .6rem;">{{ \App\Support\UiLocale::t('recycle.restore', 'Restore') }}</button>
              </form>

              <form method="POST" action="{{ route('recycle.destroy', $row->id) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(\App\Support\UiLocale::t('recycle.confirm_delete', 'Permanently delete this version? This action cannot be undone.')) }});">
                @csrf
                @method('DELETE')
                <button class="btn" type="submit" style="background:#ef4444;color:#fff;border:none;border-radius:6px;padding:.3rem .6rem;">{{ \App\Support\UiLocale::t('recycle.delete_perm', 'Delete Permanently') }}</button>
              </form>
            </td>
          </tr>
        @endforeach
      </tbody>
    </table>
    </div>

    <div style="margin-top:12px;">
      {{ $rows->links() }}
    </div>

  </div>
@endsection
