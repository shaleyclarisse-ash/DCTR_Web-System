@extends('layouts.print')
@section('print-actions')
    <h1>{{ $title }}</h1>
    <div class="actions">
        <a href="{{ route('reports.show', $selection) }}">Change selection</a>
        @if ($autoPrint)
            <button type="button" onclick="window.print()">Print report</button>
        @else
            <a href="{{ route('reports.show', $selection + ['export' => 'print']) }}" target="_blank" rel="noopener">Print report</a>
        @endif
        <a href="{{ route('reports.show', $selection + ['export' => 'xlsx']) }}">Download SF1 workbook</a>
    </div>
@endsection
@push('sheet-styles')
    <style>
        nav .actions { display: flex; gap: .5rem; flex-wrap: wrap; margin-bottom: 1rem; }
        .actions a, .actions button { border: 1px solid #b9c6d6; border-radius: 6px; padding: .55rem .9rem; text-decoration: none; color: #183963; background: white; }
        .actions a:last-child { color: white; background: #164f98; border-color: #164f98; }
        .actions :is(a,button):hover { text-decoration: underline; }
        .register { color: #000; font: 6.3pt/1.12 "Arial Narrow", Arial, sans-serif; }
        .register * { box-sizing: border-box; }
        .sf1-page { min-height: 188mm; border: .4mm solid; background: white; display: flex; flex-direction: column; }
        .sf1-page + .sf1-page { break-before: page; }
        .sf1-page header { position: relative; margin: 0; padding: .7mm 0 1.4mm; text-align: center; }
        .sf1-page header img { position: absolute; top: 1mm; left: 1mm; width: 21mm; height: 21mm; }
        .sf1-page h2 { margin: 0; font-size: 8pt; }
        .sf1-page header small { display: block; font-style: italic; }
        .school-fields {
            display: grid; align-items: center; grid-template-columns: 9% 23% 15% 11% 10% 6% 8% 18%;
            margin: 1mm 6% 0 9%; row-gap: 1mm; font-size: 8pt; text-align: right;
        }
        .school-fields span { padding-right: 1mm; }
        .school-fields b { border: .2mm solid #555; text-align: center; padding: .8mm; min-height: 6.5mm; overflow-wrap: anywhere; }
        .school-fields .id { width: 34%; }
        .school-fields .division { grid-column: span 2; }
        .school-fields .district { grid-column: span 2; }
        .sf1-page table { border-collapse: collapse; table-layout: fixed; width: 100%; }
        .sf1-page th, .sf1-page td { border: .2mm solid #444; padding: .35mm; overflow-wrap: anywhere; }
        .roster th { font-size: 5.8pt; text-align: center; line-height: 1.1; }
        .roster thead tr:first-child { height: 5mm; }
        .roster thead tr:last-child { height: 11mm; }
        .roster tbody tr { height: 5.2mm; }
        .roster tbody tr:nth-child(13) { border-bottom: .8mm solid; }
        .roster td { text-align: center; }
        .roster td:is(:nth-child(3), :nth-child(14), :nth-child(15), :nth-child(16), :last-child) { text-align: left; }
        .sf1-page footer { display: grid; grid-template-columns: 60% 12% 28%; flex-grow: 1; font-size: 5.8pt; break-inside: avoid; }
        .sf1-page .indicators { text-align: left; }
        .indicators caption { font-weight: bold; font-size: 6.6pt; padding: .6mm; }
        .indicators td, .indicators th { border-top: none; border-bottom: none; }
        .indicators thead { border-block: .2mm solid; }
        .sf1-page .totals { margin-top: 3.7mm; font-size: 5.3pt; }
        .totals th:first-child { width: 42%; }
        .signatures { display: flex; gap: 6mm; padding: 3mm 2mm .6mm; }
        .signatures section { flex: 1; display: flex; flex-direction: column; justify-content: space-between; }
        .signatures b { display: block; min-height: 6mm; border-bottom: .2mm solid; text-align: center; padding-top: 3mm; overflow-wrap: anywhere; }
        .signatures small { text-align: center; font-size: 5.2pt; min-height: 5mm; }
        .signatures .dates { display: flex; gap: 5mm; border-bottom: .2mm solid; padding-top: 2mm; }
        @media print { .empty-register { display: none; } }
        @media screen {
            body:has(.register) { background: #edf0f4; }
            .register { overflow-x: auto; }
            .sf1-page { width: 277mm; margin-bottom: 6mm; }
        }
    </style>
@endpush
@section('content')
    @if ($sheet->getCell('A10')->getValue() === null)
        <p class="empty-register">No learners enrolled in this section for the selected school year.</p>
    @endif
    <div class="register">
    <article class="sf1-page">
        <header>
            <img src="data:image/png;base64,{{ base64_encode(file_get_contents(resource_path('deped-sf2-seal.png'))) }}" alt="DepEd">
            <h2>School Form 1 (SF 1) School Register</h2>
            <small>{{ $sheet->getCell('A2')->getValue() }}</small>
            <div class="school-fields">
                <span>School ID</span><b class="id">{{ $sheet->getCell('H4')->getValue() }}</b>
                <span>Division</span><b class="division">{{ $sheet->getCell('N4')->getValue() }}</b>
                <span>District</span><b class="district">{{ $sheet->getCell('U4')->getValue() }}</b>
                <span>School Name</span><b>{{ $sheet->getCell('F6')->getValue() }}</b>
                <span>School Year</span><b>{{ $sheet->getCell('P6')->getValue() }}</b>
                <span>Grade Level</span><b>{{ $sheet->getCell('U6')->getValue() }}</b>
                <span>Section</span><b>{{ $sheet->getCell('X6')->getValue() }}</b>
            </div>
        </header>
        <table class="roster" aria-label="SHS learner register">
            <colgroup>
                @foreach ([1.8, 7.5, 12.5, 2.5, 5.5, 3.5, 4.2, 4, 4.8, 4.7, 4.4, 4.5, 4.5, 7.5, 7.5, 5, 4.3, 6.2, 5.1] as $width)
                    <col style="width:{{ $width }}%">
                @endforeach
            </colgroup>
            <thead>
                <tr>
                    <th rowspan="2" aria-label="Number"></th>
                    <th rowspan="2">LRN</th>
                    <th rowspan="2">NAME<br>(Last Name, First Name, Middle Name)</th>
                    <th rowspan="2">Sex<br>(M/F)</th>
                    <th rowspan="2">BIRTH DATE<br>(mm/dd/yyyy)</th>
                    <th rowspan="2">AGE as of 1st Friday June</th>
                    <th rowspan="2">MOTHER TONGUE</th>
                    <th rowspan="2">IP<br>(Ethnic Group)</th>
                    <th rowspan="2">RELIGION</th>
                    <th colspan="4">ADDRESS</th>
                    <th colspan="2">PARENTS</th>
                    <th colspan="2">GUARDIAN<br>(if not Parent)</th>
                    <th rowspan="2">Contact Number of Parent or Guardian</th>
                    <th>REMARKS</th>
                </tr>
                <tr>
                    <th>House # / Street / Sitio / Purok</th><th>Barangay</th><th>Municipality / City</th><th>Province</th>
                    <th>Father's Name<br>(Last Name, First Name, Middle Name)</th>
                    <th>Mother's Maiden Name<br>(Last Name, First Name, Middle Name)</th>
                    <th>Name</th><th>Relation&shy;ship</th><th>(Please refer to the legend below)</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $row)
                    <tr>
                        @foreach ($row as $value)
                            <td>{{ $value }}</td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
        <footer>
            <table class="indicators">
                <caption>List and Code of Indicators under REMARKS column</caption>
                <colgroup>
                    <col style="width:16%"><col style="width:5%"><col style="width:32%">
                    <col style="width:11%"><col style="width:6%"><col style="width:30%">
                </colgroup>
                <thead><tr>
                    @foreach (['A60', 'C60', 'E60', 'K60', 'M60', 'N60'] as $key)
                        <th>{{ $sheet->getCell($key)->getValue() }}</th>
                    @endforeach
                </tr></thead>
                <tbody>
                    @foreach (range(61, 64) as $line)
                        <tr>
                            @foreach (['A', 'C', 'D', 'K', 'M', 'N'] as $column)
                                <td>{{ $sheet->getCell($column.$line)->getValue() }}</td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <table class="totals">
                <thead><tr><th>REGISTERED</th><th>BoSY</th><th>EoSY</th></tr></thead>
                <tbody>
                    @foreach (['MALE', 'FEMALE', 'TOTAL'] as $label)
                        <tr><th>{{ $label }}</th><td></td><td></td></tr>
                    @endforeach
                </tbody>
            </table>
            <div class="signatures">
                <section>
                    Prepared by:
                    <b>{{ $sheet->getCell('W61')->getValue() }}</b>
                    <small>(Signature of Adviser over Printed Name)</small>
                    <div class="dates">BoSY Date: <span>EoSY Date:</span></div>
                </section>
                <section>
                    Certified Correct:
                    <b></b>
                    <small>(Signature of School Head over Printed Name)</small>
                    <div class="dates">BoSY Date: <span>EoSY Date:</span></div>
                </section>
            </div>
        </footer>
    </article>
    </div>
    <script>
        (() => {
            const register = document.querySelector('.register');
            const firstPage = register.querySelector('.sf1-page');
            const body = firstPage.querySelector('.roster tbody');
            const learners = Array.from(body.rows);
            body.replaceChildren();
            const blankPage = firstPage.cloneNode(true);
            const blankRow = document.createElement('tr');
            blankRow.setAttribute('aria-hidden', 'true');
            firstPage.querySelectorAll('.roster col').forEach(() => blankRow.insertCell());

            // Measure wrapped text in the browser so each page keeps its legend and signatures.
            const pageHeight = firstPage.offsetHeight;
            let page = firstPage;
            let roster = body;
            for (const learner of learners) {
                roster.append(learner);
                if (page.offsetHeight > pageHeight && roster.rows.length > 1) {
                    page = blankPage.cloneNode(true);
                    register.append(page);
                    roster = page.querySelector('.roster tbody');
                    roster.append(learner);
                }
            }
            for (const form of register.children) {
                const rows = form.querySelector('.roster tbody');
                while (rows.rows.length < 23) {
                    const filler = blankRow.cloneNode(true);
                    rows.append(filler);
                    if (form.offsetHeight > pageHeight) {
                        filler.remove();
                        break;
                    }
                }
            }
        })();
    </script>
@endsection
