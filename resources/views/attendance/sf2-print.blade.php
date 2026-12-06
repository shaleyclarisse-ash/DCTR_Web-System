@extends('layouts.print')
@push('sheet-styles')
    {{-- The workbook writer supplies the cell styles and escapes the saved cell values. --}}
    {!! $styles !!}
    <style>
        table.sheet0 { width: 100%; table-layout: fixed; float: none; }
        table.sheet0 col[class] { width: auto; }
        table.sheet0 col:first-child { width: 2.5%; }
        table.sheet0 col:nth-child(2) { width: 20%; }
        table.sheet0 col:nth-last-child(2), table.sheet0 col:nth-last-child(3) { width: 5.25%; }
        table.sheet0 col:last-child { width: 19%; }
        table.sheet0 :is(td, th) { overflow-wrap: anywhere; }
    </style>
@endpush
@section('content')
    {!! $table !!}
@endsection
