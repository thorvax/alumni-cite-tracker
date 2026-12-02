<?php

namespace App\Support\Reports;

use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Writer;

/**
 * Writes the tracer summary as an Excel file laid out like the instructor's
 * "CITE_Tracer_Studies.xlsx": the same group headings, column headings,
 * colors and column widths, then one row per program and year graduated.
 */
final class TracerSummaryExcel
{
    /** Row 2 headings, A to S (same words as the instructor's file). */
    public const HEADINGS = [
        'Year of Survey',
        "Year covered by the period\n(please input per year)",
        'Undergraduate Programs',
        "Number of Graduates\n(for identified years)",
        'Number of Traced Graduates',
        'Number of Employed Graduates Aligned to their Program',
        'Number of Employed Graduates Not Aligned to their Program',
        'Number of Self-Employed Graduates',
        'Number of Graduates Enrolled in Further Studies',
        'Number of Graduates Employed in Government',
        'Number of Graduates Employed in Private Institutions',
        'Number of Graduates Engaged in Entrepreneural/Freelance Work',
        'Number of Graduates Employed Locally, including those with Foreign Employers in the Philippines',
        'Number of Graduates Employed Abroad',
        '3 Months',
        '6 Months',
        '9 Months',
        '12 Months',
        'Beyond 12 Months',
    ];

    /** Row 1 group headings: [first column, last column (0 = A), text]. */
    private const GROUPS = [
        [4, 8, 'Relevance of Employment'],
        [9, 11, 'Employment Sector'],
        [12, 13, 'Location of Employment'],
        [14, 18, 'Number of Graduates Employed within the following Period'],
    ];

    /** Column widths A to S, copied from the instructor's file. */
    private const WIDTHS = [9.9, 14.3, 52.1, 19.4, 11.7, 17.3, 20.1, 14.3, 15.4, 16, 13, 18.1, 26.3, 16.4, 13.3, 13.3, 13.3, 13.3, 13.3];

    private const GROUP_FILL = 'CFE2F3';

    private const HEADING_FILL = 'D9EAD3';

    private const PERIOD_FILL = '9FC5E8';

    /**
     * @param  list<array<string, int|string>>  $rows  TracerSummary::rows()
     */
    public function write(string $path, array $rows, int $surveyYear): void
    {
        $options = new Options;
        foreach (self::WIDTHS as $i => $width) {
            $options->setColumnWidth($width, $i + 1);
        }
        foreach (self::GROUPS as [$from, $to]) {
            $options->mergeCells($from, 1, $to, 1);
        }

        $writer = new Writer($options);
        $writer->openToFile($path);
        $writer->getCurrentSheet()->setName('Tracer');

        // Row 1: group headings over their columns.
        $group = $this->style(bold: true, fill: self::GROUP_FILL, wrap: true);
        $plain = $this->style(border: false);
        $row1 = array_fill(0, count(self::HEADINGS), '');
        $styles1 = array_fill(0, count(self::HEADINGS), $plain);
        foreach (self::GROUPS as [$from, $to, $text]) {
            $row1[$from] = $text;
            for ($i = $from; $i <= $to; $i++) {
                $styles1[$i] = $group;
            }
        }
        $writer->addRow(Row::fromValuesWithStyles($row1, $styles1, 26));

        // Row 2: column headings (the period columns in blue, like the original).
        $heading = $this->style(bold: true, fill: self::HEADING_FILL, wrap: true);
        $period = $this->style(bold: true, fill: self::PERIOD_FILL, wrap: true);
        $styles2 = array_map(fn (int $i) => $i >= 14 ? $period : $heading, array_keys(self::HEADINGS));
        $writer->addRow(Row::fromValuesWithStyles(self::HEADINGS, $styles2, 88.5));

        // Data rows.
        $number = $this->style(border: true);
        $program = $this->style(border: true, center: false);
        foreach ($rows as $row) {
            $values = [$surveyYear, $row['year'], $row['program']];
            foreach (TracerSummary::COLUMNS as $column) {
                $values[] = $row[$column];
            }

            $styles = array_fill(0, count($values), $number);
            $styles[2] = $program;
            $writer->addRow(Row::fromValuesWithStyles($values, $styles));
        }

        $writer->close();
    }

    private function style(bool $bold = false, ?string $fill = null, bool $wrap = false, bool $border = true, bool $center = true): Style
    {
        $style = (new Style)
            ->withFontName('Arial')
            ->withFontSize(10)
            ->withFontBold($bold)
            ->withShouldWrapText($wrap)
            ->withCellVerticalAlignment(CellVerticalAlignment::CENTER);

        if ($center) {
            $style = $style->withCellAlignment(CellAlignment::CENTER);
        }

        if ($fill !== null) {
            $style = $style->withBackgroundColor($fill);
        }

        if ($border) {
            $style = $style->withBorder(new Border(
                new BorderPart(BorderName::TOP, 'A6A6A6', BorderWidth::THIN),
                new BorderPart(BorderName::BOTTOM, 'A6A6A6', BorderWidth::THIN),
                new BorderPart(BorderName::LEFT, 'A6A6A6', BorderWidth::THIN),
                new BorderPart(BorderName::RIGHT, 'A6A6A6', BorderWidth::THIN),
            ));
        }

        return $style;
    }
}
