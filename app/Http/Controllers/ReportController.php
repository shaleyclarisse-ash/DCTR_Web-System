<?php

namespace App\Http\Controllers;

use App\Models\AcademicTerm;
use App\Models\Course;
use App\Models\CourseEnrollment;
use App\Models\Enrollment;
use App\Models\Grade;
use App\Models\Payment;
use App\Models\Section;
use App\Models\Student;
use App\Models\Trainee;
use App\Support\Audit;
use App\Support\Sf1Workbook;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/** Automated academic, training and financial reports (screen / print / CSV). */
class ReportController extends Controller
{
    private const REPORTS = [
        'sf1' => ['School Form 1 (SF1) school register', 'Download the learner register for an SHS section and school year.'],
        'deped-review' => ['SHS enrollment export for DepEd review', 'Enrollment data with LRN for staff to check against the school’s submission template.'],
        'lto-review' => ['Driving enrollment export for LTO review', 'Course enrollment data with LTO Client ID for staff review.'],
        'enrollment' => ['Enrollment list', 'All SHS and driving-course enrollments.'],
        'academic' => ['Academic performance', 'Three term grades and average to date per student and subject.'],
        'quarterly-archive' => ['Quarterly grade archive', 'Previous four-quarter records, including incomplete grades.'],
        'training'   => ['Driving-training progress', 'Verified training hours, remaining time, average score and status per trainee.'],
        'financial'  => ['Balances and accounts', 'Total charges, payments and outstanding balance per account.'],
        'collections' => ['Collections', 'Payments received within a date range.'],
    ];

    /** Which department(s) the logged-in user may report on: all | shs | driving. */
    private function dept(): string
    {
        return match (auth()->user()->role) {
            'shs_staff'     => 'shs',
            'driving_staff' => 'driving',
            default         => 'all',
        };
    }

    private function available(): array
    {
        $dept = $this->dept();
        if (auth()->user()->hasRole('registrar')) {
            return array_intersect_key(self::REPORTS, array_flip(['enrollment','deped-review','lto-review','sf1']));
        }

        return collect(self::REPORTS)->filter(fn ($r, $key) => match ($key) {
            'academic', 'quarterly-archive', 'deped-review', 'sf1' => $dept !== 'driving',
            'training', 'lto-review' => $dept !== 'shs',
            default    => true,
        })->all();
    }

    public function index()
    {
        $missing = [];
        if (auth()->user()->hasRole('registrar','admin')) {
            $missing = [
                'student' => Student::whereHas('enrollments')->where(fn ($q) => $q->whereNull('lrn')->orWhere('lrn',''))->count(),
                'trainee' => Trainee::whereHas('courseEnrollments')->where(fn ($q) => $q->whereNull('lto_client_id')->orWhere('lto_client_id',''))->count(),
            ];
        }
        return view('reports.index', ['reports' => $this->available(), 'missing' => $missing]);
    }

    public function show(Request $request, string $type)
    {
        abort_unless(isset($this->available()[$type]), 404);
        if ($type === 'sf1') {
            return $this->sf1($request);
        }

        $termId = null;
        $filterTerms = $this->dept() !== 'driving' && in_array($type, ['deped-review', 'academic', 'quarterly-archive', 'enrollment'], true);
        if ($filterTerms) {
            $termId = $request->validate(['academic_term_id' => 'nullable|integer|exists:academic_terms,id'])['academic_term_id'] ?? null;
        }
        $report = match ($type) {
            'deped-review' => $this->depedReview($termId),
            'lto-review' => $this->ltoReview(),
            'enrollment'  => $this->enrollment($termId),
            'academic', 'quarterly-archive' => $this->academic($request, $termId, $type === 'quarterly-archive'),
            'training'    => $this->training($request),
            'financial'   => $this->financial($request),
            'collections' => $this->collections($request),
        };

        if ($filterTerms) {
            $report['filters'][] = ['name' => 'academic_term_id', 'label' => 'SHS academic term', 'type' => 'select',
                'value' => $termId, 'options' => AcademicTerm::choices()];
        }

        if (isset($report['dateError'])) {
            return response()->view('reports.show', $report + ['type' => $type, 'title' => self::REPORTS[$type][0]], 422);
        }

        if ($request->query('export') === 'csv') {
            return response()->streamDownload(function () use ($report) {
                $out = fopen('php://output', 'w');
                fwrite($out, "\xEF\xBB\xBF");                       // UTF-8 BOM so Excel shows ₱ and accents
                fputcsv($out, $report['headers'], ',', '"', '');
                foreach ($report['rows'] as $row) {
                    $cells = array_map(fn ($value) => is_string($value) && preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $value) ? "'".$value : $value, $row);
                    fputcsv($out, $cells, ',', '"', '');
                }
                fclose($out);
            }, $type.'-report-'.date('Ymd').'.csv', ['Content-Type' => 'text/csv']);
        }

        return view($request->query('export') === 'print' ? 'reports.print' : 'reports.show', [
            'type'    => $type,
            'title'   => self::REPORTS[$type][0],
            'headers' => $report['headers'],
            'rows'    => $report['rows'],
            'filters' => $report['filters'] ?? [],
        ]);
    }

    private function sf1(Request $request)
    {
        if (! $request->has('export')) {
            return view('reports.sf1', [
                'years' => AcademicTerm::distinct()->orderByDesc('school_year')->pluck('school_year'),
                'sections' => Section::orderBy('grade_level')->orderBy('name')->get(),
            ]);
        }

        $filters = $request->validate([
            'export' => 'required|in:preview,print,xlsx',
            'school_year' => 'required|string|exists:academic_terms,school_year',
            'section_id' => 'required|integer|exists:sections,id',
        ]);
        $section = Section::findOrFail($filters['section_id']);
        $year = $filters['school_year'];
        $workbook = (new Sf1Workbook)->build($section, $year);
        $selection = ['type' => 'sf1', 'school_year' => $year, 'section_id' => $section->id];
        if ($workbook === null) {
            return redirect()->route('reports.show', $selection)
                ->with('error', "No learners enrolled in {$section->label} for {$year}. Choose another section or school year.");
        }

        $format = $filters['export'];
        if ($format !== 'preview') {
            Audit::record('exports', 'export.authorized', 'sf1', $section->id, ['school_year' => $year, 'format' => $format]);
        }
        if ($format !== 'xlsx') {
            try {
                return response()->view('reports.sf1-preview', [
                    'title' => "SF1 school register · {$section->label} · {$year}",
                    'sheet' => $workbook->getSheet(0),
                    'rows' => Sf1Workbook::registerRows($workbook),
                    'autoPrint' => $format === 'print',
                    'selection' => $selection,
                ])->header('Cache-Control', 'private, no-store');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }

        return response()->streamDownload(function () use ($workbook) {
            try {
                (new Xlsx($workbook))->save('php://output');
            } finally {
                $workbook->disconnectWorksheets();
            }
        }, "SF1-{$year}-section-{$section->id}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function money($v): string
    {
        return number_format((float) $v, 2);
    }

    private function enrollment(?int $termId): array
    {
        $dept = $this->dept();
        $rows = [];

        if ($dept !== 'driving') {
            foreach (Enrollment::with('student', 'section')->when($termId, fn ($q) => $q->where('academic_term_id', $termId))->get()->sortBy(fn ($e) => $e->student->last_name) as $e) {
                $rows[] = ['Senior High School', $e->student->full_name, $e->section->label, "SY {$e->school_year} - {$e->semester} Sem", ucfirst($e->status), $e->student->lrn, ''];
            }
        }
        if ($dept !== 'shs' && ! $termId) {
            foreach (CourseEnrollment::with('trainee', 'course')->get()->sortBy(fn ($e) => $e->trainee->last_name) as $e) {
                $rows[] = ['Driving School', $e->trainee->full_name, $e->course->code.' - '.$e->course->name, $e->enrolled_at->format('M d, Y'), ucfirst($e->status), '', $e->trainee->lto_client_id];
            }
        }

        return ['headers' => ['Department', 'Name', 'Program / section', 'Period / date', 'Status', 'LRN', 'LTO Client ID'], 'rows' => $rows];
    }

    private function depedReview(?int $termId): array
    {
        return [
            'headers' => ['LRN', 'Last name', 'First name', 'Middle name', 'School year', 'Semester', 'Grade level', 'Strand', 'Section', 'Enrollment status'],
            'rows' => Enrollment::with('student', 'section')->when($termId, fn ($q) => $q->where('academic_term_id', $termId))->orderBy('id')->get()->map(fn ($e) => [
                $e->student->lrn, $e->student->last_name, $e->student->first_name, $e->student->middle_name,
                $e->school_year, $e->semester, $e->section->grade_level, $e->section->strand, $e->section->name, $e->status,
            ])->all(),
        ];
    }

    private function ltoReview(): array
    {
        return [
            'headers' => ['LTO Client ID', 'Last name', 'First name', 'Middle name', 'Course code', 'Program type', 'Enrollment date', 'Credited minutes', 'Required minutes', 'Enrollment status'],
            'rows' => CourseEnrollment::with('trainee', 'course')->withCount('completedSessions')->orderBy('id')->get()->map(fn ($e) => [
                $e->trainee->lto_client_id, $e->trainee->last_name, $e->trainee->first_name, $e->trainee->middle_name, $e->course->code,
                $e->program_type, $e->enrolled_at->toDateString(), $e->completed_minutes, $e->course->required_minutes, $e->status,
            ])->all(),
        ];
    }

    private function academic(Request $request, ?int $termId, bool $archive): array
    {
        $sectionId = $request->query('section_id');
        $periods = $archive ? Grade::QUARTERS : Grade::TERM_PERIODS;
        $labels = array_map(fn ($number) => ($archive ? 'Q' : 'Term ').$number,
            $archive ? Grade::QUARTERS : array_keys(Grade::TERM_PERIODS));

        $grades = Grade::with('enrollment.student', 'enrollment.section', 'subject')
            ->whereIn('period', $periods)
            ->when($termId, fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('academic_term_id', $termId)))
            ->when($sectionId, fn ($q) => $q->whereHas('enrollment', fn ($e) => $e->where('section_id', $sectionId)))
            ->get()->groupBy(fn ($g) => $g->enrollment_id.'-'.$g->subject_id);

        $rows = $grades->map(function ($set) use ($periods, $archive) {
            $first = $set->first();
            $by = $set->keyBy('period');
            $avg = $set->avg('grade');

            return [
                $first->enrollment->student->full_name,
                $first->enrollment->academicTerm->label,
                $first->enrollment->section->label,
                $first->subject->code.' - '.$first->subject->name,
                ...array_map(fn ($period) => $by[$period]->grade ?? '', $periods),
                round($avg, 2),
                Grade::remarks($by->count(), $avg, $archive),
            ];
        })->sortBy(0)->values()->all();

        return [
            'headers' => ['Student', 'Academic term', 'Section', 'Subject', ...$labels, 'Average to date', 'Remarks'],
            'rows'    => $rows,
            'filters' => [['name' => 'section_id', 'label' => 'Section', 'type' => 'select', 'value' => $sectionId,
                'options' => Section::orderBy('grade_level')->orderBy('name')->get()->mapWithKeys(fn ($s) => [$s->id => $s->label])->all()]],
        ];
    }

    private function training(Request $request): array
    {
        $courseId = $request->query('course_id');

        $rows = CourseEnrollment::with('trainee', 'course')->withCount('completedSessions')
            ->when($courseId, fn ($q) => $q->where('course_id', $courseId))->get()
            ->sortBy(fn ($e) => $e->trainee->last_name)
            ->map(fn ($e) => [
                $e->trainee->full_name,
                $e->course->code,
                $e->course->required_minutes,
                $e->completed_minutes,
                $e->remaining_minutes,
                $e->progress.'%',
                $e->avg_score !== null ? round($e->avg_score, 1) : '-',
                ucfirst($e->status),
                $e->certificate_summary,
            ])->values()->all();

        return [
            'headers' => ['Trainee', 'Course', 'Required minutes', 'Credited minutes', 'Remaining minutes', 'Progress', 'Average score', 'Status', 'Certificates and manual LTMS encoding'],
            'rows'    => $rows,
            'filters' => [['name' => 'course_id', 'label' => 'Course', 'type' => 'select', 'value' => $courseId,
                'options' => Course::orderBy('code')->pluck('name', 'id')->all()]],
        ];
    }

    private function financial(Request $request): array
    {
        $dept = $this->dept();
        $rows = [];

        $collect = function ($class, $label) use (&$rows) {
            $class::withLedgerTotals()->inNameOrder()->get()
                ->each(function ($a) use (&$rows, $label) {
                    $balance = $a->balance;
                    $summary=$a->financial_summary;
                    $rows[] = [$label, $a->full_name, $this->money($a->total_charges), $this->money($summary['gross']/100), $this->money($summary['allocated']/100), $this->money($summary['unapplied']/100), $this->money($summary['refunded']/100), $this->money($summary['voided']/100), $this->money($balance), $balance > 0 ? 'With balance' : 'Settled'];
                });
        };

        if ($dept !== 'driving') {
            $collect(Student::class, 'Student');
        }
        if ($dept !== 'shs') {
            $collect(Trainee::class, 'Trainee');
        }

        return ['headers' => ['Type', 'Name', 'Total charges (₱)', 'Gross receipts (₱)', 'Allocated (₱)', 'Unapplied (₱)', 'Refunded (₱)', 'Voided (₱)', 'Balance (₱)', 'Status'], 'rows' => $rows];
    }

    private function collections(Request $request): array
    {
        $dates = [
            'from' => $request->query('from') ?? now('Asia/Manila')->startOfMonth()->toDateString(),
            'to' => $request->query('to') ?? Payment::businessDate(),
        ];
        $filters = [
            ['name' => 'from', 'label' => 'From', 'type' => 'date', 'value' => is_string($dates['from']) ? $dates['from'] : ''],
            ['name' => 'to', 'label' => 'To', 'type' => 'date', 'value' => is_string($dates['to']) ? $dates['to'] : ''],
        ];
        $validator = validator($dates, [
            'from' => 'required|date_format:Y-m-d',
            'to' => 'required|date_format:Y-m-d|after_or_equal:from',
        ], [
            'to.after_or_equal' => 'Choose an end date on or after the start date.',
        ]);
        if (! $request->expectsJson() && $validator->fails()) {
            return ['dateError' => $validator->errors()->first(), 'filters' => $filters];
        }
        $validator->validate();
        $from = $dates['from'];
        $to = $dates['to'];
        $dept = $this->dept();

        $payments = Payment::posted()->with('payable', 'receiver')
            ->whereDate('paid_at', '>=', $from)->whereDate('paid_at', '<=', $to)
            ->when($dept === 'shs', fn ($q) => $q->where('payable_type', 'student'))
            ->when($dept === 'driving', fn ($q) => $q->where('payable_type', 'trainee'))
            ->orderBy('paid_at')->orderBy('created_at')->orderBy('id')->get();

        $rows = $payments->map(fn ($p) => [
            $p->or_number, $p->paid_at->format('Y-m-d'), ucfirst($p->payable_type), $p->payable->full_name ?? '-',
            $this->money($p->amount), $p->method_label, $p->receiver->name ?? '-', $p->recorded_at_label,
        ])->all();
        $refunds=\Illuminate\Support\Facades\DB::table('payment_events as e')->join('payments as p','p.id','=','e.payment_id')
            ->join('users as u','u.id','=','e.user_id')->where('e.kind','refund')->whereBetween('action_date',[$from,$to])
            ->when($dept==='shs',fn($q)=>$q->where('p.payable_type','student'))
            ->when($dept==='driving',fn($q)=>$q->where('p.payable_type','trainee'))
            ->select('e.*','p.or_number','p.payable_type','u.name')->orderBy('e.id')->get();
        foreach ($refunds as $refund) {
            $rows[]=[$refund->or_number,$refund->action_date,ucfirst($refund->payable_type),'Refund',$this->money(-$refund->centavos/100),$refund->refund_method,$refund->name,\Illuminate\Support\Carbon::parse($refund->created_at)->setTimezone('Asia/Manila')->format('M j, Y g:i:s A')];
        }
        $rows[] = ['', '', '', 'TOTAL', $this->money($payments->sum('amount')-$refunds->sum('centavos')/100), '', '', ''];

        return [
            'headers' => ['OR no.', 'Payment date', 'Type', 'Payer', 'Amount (₱)', 'Method', 'Received by', 'Recorded at (PHT)'],
            'rows'    => $rows,
            'filters' => $filters,
        ];
    }
}
