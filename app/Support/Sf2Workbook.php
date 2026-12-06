<?php

namespace App\Support;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class Sf2Workbook
{
    private const CODES = ['present' => 'P', 'absent' => 'A', 'late' => 'T', 'excused' => 'E'];

    public function build(array $data): Spreadsheet
    {
        $book = new Spreadsheet;
        $book->getDefaultStyle()->getFont()->setName('Arial')->setSize(10);
        $sheet = $book->getActiveSheet()->setTitle('SF2');
        $sheet->setShowGridlines(false);
        $sheet->getDefaultRowDimension()->setRowHeight(18);
        $sheet->getColumnDimension('A')->setWidth(4);
        $sheet->getColumnDimension('B')->setWidth(35);
        $dates = [];
        foreach ($data['days']->values() as $index => $day) {
            $column = Coordinate::stringFromColumnIndex($index + 3);
            $dates[$column] = $day->toDateString();
            $sheet->getColumnDimension($column)->setWidth(3.8);
            $sheet->setCellValue($column.'7', $day->day);
            $sheet->setCellValue($column.'8', ['M', 'T', 'W', 'TH', 'F', 'SA', 'SU'][$day->dayOfWeekIso - 1]);
        }
        $end = array_key_last($dates);
        $absent = Coordinate::stringFromColumnIndex(count($dates) + 3);
        $tardy = Coordinate::stringFromColumnIndex(count($dates) + 4);
        $remark = Coordinate::stringFromColumnIndex(count($dates) + 5);
        $sheet->getColumnDimension($absent)->setWidth(9);
        $sheet->getColumnDimension($tardy)->setWidth(9);
        $sheet->getColumnDimension($remark)->setWidth(34);
        $this->header($sheet, $data, $end, $absent, $tardy, $remark);

        $row = 9;
        $subtotals = [];
        foreach (['Male', 'Female', 'Sex not recorded'] as $group) {
            $learners = $data['rows']->get($group, collect());
            if ($group === 'Sex not recorded' && $learners->isEmpty()) {
                continue;
            }
            $first = $row;
            foreach ($learners as $enrollment) {
                $name = $enrollment->student->full_name;
                $note = $data['remarks'][$enrollment->id] ?? '';
                $sheet->setCellValue("A$row", $row - $first + 1);
                $sheet->setCellValueExplicit("B$row", $name, DataType::TYPE_STRING);
                $sheet->setCellValueExplicit($remark.$row, $note, DataType::TYPE_STRING);
                foreach ($dates as $column => $date) {
                    $status = $data['existing'][$enrollment->id][$date]->status ?? null;
                    if ($status !== null) {
                        $sheet->setCellValue($column.$row, self::CODES[$status]);
                    }
                }
                $range = "C$row:$end$row";
                $sheet->setCellValue($absent.$row, '=COUNTIF('.$range.',"A")');
                $sheet->setCellValue($tardy.$row, '=COUNTIF('.$range.',"T")');
                // Excel automatically grows unmerged, wrapped name and remark cells.
                $sheet->getRowDimension($row)->setRowHeight(-1);
                $row++;
            }
            $this->label($sheet, "A$row:B$row", $group.' total per day');
            foreach ($dates as $column => $date) {
                if ($row > $first) {
                    $range = $column.$first.':'.$column.($row - 1);
                    $sheet->setCellValue($column.$row, '=IF(COUNTA('.$range.')=0,"",COUNTIF('.$range.',"P")+COUNTIF('.$range.',"T"))');
                }
            }
            $subtotals[] = $row++;
        }
        $this->label($sheet, "A$row:B$row", 'Combined total per day');
        foreach ($dates as $column => $date) {
            $refs = implode(',', array_map(fn (int $subtotal) => $column.$subtotal, $subtotals));
            $sheet->setCellValue($column.$row, '=IF(COUNT('.$refs.')=0,"",SUM('.$refs.'))');
        }
        $sheet->getStyle("A6:$remark$row")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN);
        $sheet->getStyle("A1:$remark$row")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        foreach (['B', $remark] as $textColumn) {
            $sheet->getStyle($textColumn.'9:'.$textColumn.$row)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setWrapText(true);
        }
        foreach ([...$subtotals, $row] as $totalRow) {
            $sheet->getStyle('A'.$totalRow.':'.$remark.$totalRow)->getFont()->setBold(true);
            $sheet->getStyle('A'.$totalRow.':'.$remark.$totalRow)->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);
        }
        $footer = $row + 1;
        $this->label($sheet, "A$footer:$remark$footer", 'P = Present     A = Absent     T = Tardy     E = Excused     Blank = Unmarked     Daily totals count P and T.');
        $sheet->getStyle("A$footer")->getFont()->setItalic(true)->setSize(9);
        $sheet->freezePane('C9');
        $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)->setFitToHeight(0)->setRowsToRepeatAtTopByStartAndEnd(1, 8)->setPrintArea("A1:$remark$footer");
        $sheet->getPageMargins()->setLeft(0.25)->setRight(0.25)->setTop(0.35)->setBottom(0.35);

        return $book;
    }

    private function header(Worksheet $sheet, array $data, string $end, string $absent, string $tardy, string $remark): void
    {
        $schedule = $data['schedule'];
        $seal = new Drawing;
        $seal->setName('Department of Education')->setPath(resource_path('deped-sf2-seal.png'))
            ->setCoordinates('A1')->setOffsetX(8)->setHeight(66)->setWorksheet($sheet);
        $this->label($sheet, "C1:{$remark}1", 'School Form 2 (SF2) Daily Attendance Report of Learners');
        $sheet->getStyle('C1')->getFont()->setBold(true)->setSize(16);
        $sheet->getRowDimension(1)->setRowHeight(30);
        $this->label($sheet, "C2:{$remark}2", $schedule->subject->name.'  |  '.$schedule->day.' '.$schedule->time_range);
        $sheet->getRowDimension(2)->setRowHeight(22);
        $sheet->getStyle('C2')->getFont()->setItalic(true);
        $this->label($sheet, 'A3:B3', 'School ID');
        $this->label($sheet, 'C3:F3', '411667');
        $this->label($sheet, 'G3:K3', 'School year');
        $this->label($sheet, 'L3:Q3', $data['schoolYear']);
        $this->label($sheet, "R3:{$tardy}3", 'Report for the month of');
        $this->label($sheet, $remark.'3', $data['month']->format('F'));
        $this->label($sheet, 'A4:B4', 'Name of school');
        $this->label($sheet, 'C4:K4', 'DCTR College');
        $this->label($sheet, 'L4:Q4', 'Grade level');
        $this->label($sheet, 'R4:U4', (string) $schedule->section->grade_level);
        $this->label($sheet, "V4:{$tardy}4", 'Section');
        $this->label($sheet, $remark.'4', $schedule->section->name);
        foreach (['C3:F3', 'L3:Q3', $remark.'3', 'C4:K4', 'R4:U4', $remark.'4'] as $box) {
            $sheet->getStyle($box)->getBorders()->getOutline()->setBorderStyle(Border::BORDER_THIN);
        }
        $sheet->getRowDimension(5)->setRowHeight(5);
        $this->label($sheet, 'A6:B8', "LEARNER’S NAME\n(Last name, first name, middle name)");
        $this->label($sheet, "C6:{$end}6", 'Date');
        $this->label($sheet, "{$absent}6:{$tardy}7", 'Total for the month');
        $this->label($sheet, $absent.'8', 'ABSENT');
        $this->label($sheet, $tardy.'8', 'TARDY');
        $this->label($sheet, "{$remark}6:{$remark}8", "REMARKS\nIf dropped out, state the reason. For transfers, give the name of the school.");
        $sheet->getStyle("A6:{$remark}8")->getFont()->setBold(true)->setSize(9);
        $sheet->getStyle("A6:{$remark}8")->getAlignment()->setWrapText(true);
    }

    private function label(Worksheet $sheet, string $range, string $text): void
    {
        if (str_contains($range, ':')) {
            $sheet->mergeCells($range);
        }
        $sheet->setCellValueExplicit(explode(':', $range)[0], $text, DataType::TYPE_STRING);
    }
}
