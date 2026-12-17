<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} | DCTR</title>
    @stack('sheet-styles')
    <style>
        @page { size: A4 landscape; margin: 10mm; }
        body { margin: 0; background: white; color: #17212b; font: 10pt/1.35 Arial, sans-serif; }
        main, nav { max-width: 277mm; margin: 0 auto; }
        nav { padding: 8px 0; }
        button { padding: 7px 14px; font: inherit; cursor: pointer; }
        h1 { margin: 0 0 3mm; font-size: 18pt; }
        header { margin-bottom: 5mm; }
        header p { margin: 1mm 0; }
        .table { width: 100%; border-collapse: collapse; }
        .table th, .table td { padding: 1.5mm 2mm; text-align: left; border: 1px solid #aab1b8; overflow-wrap: anywhere; }
        .table th, .fw-bold { font-weight: bold; }
        thead { display: table-header-group; }
        tr { break-inside: avoid; }
        @media screen {
            body { padding: 1rem; background: #fbfaf5; }
            nav { padding: 0 0 1rem; color: #2c318f; }
            nav button { padding: .65rem 1rem; min-height: 44px; background: #2c318f; color: white; font-weight: bold; border: 0; border-radius: .6rem; }
            main { overflow-x: auto; background: white; padding: 1rem; border: 1px solid #dce7f4; border-radius: .75rem; }
            .table { min-width: 42rem; }
            .table th { background: #eef0ff; color: #202568; }
        }
        @media print { nav { display: none; } main { max-width: none; } }
    </style>
</head>
<body>
    <nav aria-label="Print actions">@section('print-actions')<button type="button" onclick="window.print()">Print report</button>@show</nav>
    <main>@yield('content')</main>
    @if ($autoPrint ?? true)
        <script>window.addEventListener('load', () => window.print(), { once: true });</script>
    @endif
</body>
</html>
