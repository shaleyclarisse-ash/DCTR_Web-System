<?php

namespace App\Support;

use App\Models\Section;
use App\Models\Student;
use Carbon\CarbonImmutable;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class Sf1Workbook
{
    private const FIRST_ROW = 10;
    private const ROWS_PER_SHEET = 49;

    public static function registerRows(Spreadsheet $book): iterable
    {
        foreach ($book->getWorksheetIterator() as $sheet) {
            for ($row = self::FIRST_ROW; $row < self::FIRST_ROW + self::ROWS_PER_SHEET; $row++) {
                if ($sheet->getCell('A'.$row)->getValue() === null) {
                    break;
                }
                $record = [];
                // The printed SF1 goes directly from age to mother tongue. The Excel template also includes birthplace.
                foreach (['A', 'B', 'C', 'G', 'H', 'I', 'L', 'M', 'N', 'O', 'P', 'Q', 'R', 'T', 'V', 'X', 'Y', 'Z', 'AA'] as $column) {
                    $cell = $sheet->getCell($column.$row);
                    $record[$column] = $column === 'H' ? $cell->getFormattedValue() : $cell->getValue();
                }
                yield $record;
            }
        }
    }

    public function build(Section $section, string $schoolYear): ?Spreadsheet
    {
        $students = Student::whereHas('enrollments', fn ($query) => $query
            ->where('section_id', $section->id)->forSchoolYear($schoolYear))->inNameOrder()->get();
        if ($students->isEmpty()) {
            return null;
        }

        $referenceDate = CarbonImmutable::parse('first Friday of June '.substr($schoolYear, 0, 4));
        $book = IOFactory::load(resource_path('sf1-template.xls'));
        $template = $book->getActiveSheet();
        $template->getPageSetup()->setPrintArea('A1:AA64')->setFitToWidth(1)->setFitToHeight(0);
        $this->writeText($template, [
            'H4' => '411667', 'F6' => 'DCTR College', 'P6' => $schoolYear,
            'U6' => $section->grade_level, 'X6' => $section->name, 'W61' => $section->adviser,
        ]);

        // Clone before filling any rows so continuation sheets start blank.
        $sheetCount = (int) ceil($students->count() / self::ROWS_PER_SHEET);
        for ($page = 2; $page <= $sheetCount; $page++) {
            $book->addSheet((clone $template)->setTitle('SF1 - '.$page));
        }
        $counts = ['M' => 0, 'F' => 0];
        foreach ($students as $index => $student) {
            $sheet = $book->getSheet(intdiv($index, self::ROWS_PER_SHEET));
            $row = self::FIRST_ROW + $index % self::ROWS_PER_SHEET;
            $sheet->setCellValue('A'.$row, $index + 1);
            $sex = match (strtolower((string) $student->sex)) {
                'female', 'f' => 'F', 'male', 'm' => 'M', default => null,
            };
            if ($sex !== null) {
                $counts[$sex]++;
            }
            $this->writeText($sheet, [
                'B'.$row => $student->lrn,
                'C'.$row => implode(', ', array_filter([$student->last_name, $student->first_name, $student->middle_name], 'filled')),
                'G'.$row => $sex,
                'J'.$row => $student->place_of_birth,
                'N'.$row => $student->religion,
                'O'.$row => implode(' ', array_filter([$student->house_no, $student->street_name], 'filled')),
                'P'.$row => $student->barangay, 'Q'.$row => $student->city, 'R'.$row => $student->province,
                'T'.$row => $student->father_name, 'V'.$row => $student->mother_maiden_name,
                'X'.$row => $student->guardian_name, 'Z'.$row => $student->guardian_contact,
            ]);
            if ($student->birthdate) {
                $sheet->setCellValue('H'.$row, Date::PHPToExcel($student->birthdate));
                $sheet->getStyle('H'.$row)->getNumberFormat()->setFormatCode('mm/dd/yyyy');
                if ($student->birthdate->lte($referenceDate)) {
                    $sheet->setCellValue('I'.$row, (int) $student->birthdate->diffInYears($referenceDate));
                }
            }
        }

        // Keep the template footer at its original cell addresses on a partial sheet.
        $lastSheet = $book->getSheet($sheetCount - 1);
        $usedRows = ($students->count() - 1) % self::ROWS_PER_SHEET + 1;
        for ($row = self::FIRST_ROW + $usedRows; $row < self::FIRST_ROW + self::ROWS_PER_SHEET; $row++) {
            $lastSheet->getRowDimension($row)->setVisible(false);
        }

        // The annual roster is distinct from the school's dated BoSY and EoSY snapshots.
        $unrecorded = $students->count() - array_sum($counts);
        $total = 'Total: '.$students->count();
        if ($unrecorded > 0) {
            $total .= "\nSex unset: ".$unrecorded;
        }
        foreach ($book->getWorksheetIterator() as $sheet) {
            $this->writeText($sheet, [
                'S60' => 'LISTED IN SF1',
                'S61' => 'Male: '.$counts['M'],
                'S62' => 'Female: '.$counts['F'],
                'S63' => $total,
            ]);
            $sheet->getStyle('S60:S63')->getAlignment()->setWrapText(true);
        }

        return $book;
    }

    private function writeText(Worksheet $sheet, array $cells): void
    {
        foreach ($cells as $address => $value) {
            if (filled($value)) {
                $sheet->setCellValueExplicit($address, (string) $value, DataType::TYPE_STRING);
                $sheet->getStyle($address)->getNumberFormat()->setFormatCode('@');
            }
        }
    }
}
