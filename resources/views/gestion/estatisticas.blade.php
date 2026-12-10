@extends('gestion')

@push('page-scripts')
<script src="{{ asset('js/page-estatisticas.js') }}?v={{ filemtime(public_path('js/page-estatisticas.js')) }}"></script>
@endpush
