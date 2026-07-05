{{-- resources/views/documents/create.blade.php --}}
@extends('layouts.iso')

@section('content')
<div class="container-narrow" style="max-width:920px; margin: 24px auto; padding: 0 16px;">
    <div style="margin-bottom: 24px;">
        <h1 style="font-size: 24px; font-weight: 800; color: #111827; margin-bottom: 6px;">New Document (Upload Baseline)</h1>
        <p style="font-size: 14px; color: #6b7280; margin: 0;">
            Buat dokumen baru dalam sistem Library-ISO. Dokumen akan diajukan sebagai draft baseline v1.
        </p>
    </div>

    @php
        $action = route('documents.store');
        $method = 'POST';
        $submitLabel = 'Simpan';
    @endphp

    @include('documents._form', compact('action','method','departments','categories','submitLabel'))

</div>
@endsection
