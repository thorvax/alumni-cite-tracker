import { FileSpreadsheet } from 'lucide-react';
import {
    BarList,
    BigStat,
    ChartCard,
    Histogram,
    StackedBars,
    TrendLine,
} from '@/components/admin/report-charts';
import type { Item, StackRow } from '@/components/admin/report-charts';

/** One row of App\Support\Reports\TracerSummary::rows(). */
export type TracerRow = {
    year: number;
    program: string;
    graduates: number;
    traced: number;
    aligned: number;
    notAligned: number;
    selfEmployed: number;
    furtherStudies: number;
    government: number;
    private: number;
    entrepreneurial: number;
    local: number;
    abroad: number;
    within3: number;
    within6: number;
    within9: number;
    within12: number;
    beyond12: number;
};

type Column = {
    key: Exclude<keyof TracerRow, 'year' | 'program'>;
    label: string;
    title: string;
};

/** Number of Graduates: its own column, not under a group (column D of the instructor's file). */
const graduatesColumn: Column = {
    key: 'graduates',
    label: 'Graduates',
    title: 'Number of Graduates (for identified years)',
};

/** Same groups and columns as the instructor's "CITE_Tracer_Studies.xlsx" (E to S). */
const groups: { label: string; columns: Column[] }[] = [
    {
        label: 'Relevance of Employment',
        columns: [
            {
                key: 'traced',
                label: 'Traced',
                title: 'Number of Traced Graduates',
            },
            {
                key: 'aligned',
                label: 'Aligned',
                title: 'Number of Employed Graduates Aligned to their Program',
            },
            {
                key: 'notAligned',
                label: 'Not aligned',
                title: 'Number of Employed Graduates Not Aligned to their Program',
            },
            {
                key: 'selfEmployed',
                label: 'Self-employed',
                title: 'Number of Self-Employed Graduates',
            },
            {
                key: 'furtherStudies',
                label: 'Further studies',
                title: 'Number of Graduates Enrolled in Further Studies',
            },
        ],
    },
    {
        label: 'Employment Sector',
        columns: [
            {
                key: 'government',
                label: 'Government',
                title: 'Number of Graduates Employed in Government',
            },
            {
                key: 'private',
                label: 'Private',
                title: 'Number of Graduates Employed in Private Institutions',
            },
            {
                key: 'entrepreneurial',
                label: 'Entrepreneurial / Freelance',
                title: 'Number of Graduates Engaged in Entrepreneurial/Freelance Work',
            },
        ],
    },
    {
        label: 'Location of Employment',
        columns: [
            {
                key: 'local',
                label: 'Local',
                title: 'Number of Graduates Employed Locally, including those with Foreign Employers in the Philippines',
            },
            {
                key: 'abroad',
                label: 'Abroad',
                title: 'Number of Graduates Employed Abroad',
            },
        ],
    },
    {
        label: 'Employed within',
        columns: [
            { key: 'within3', label: '3 mo', title: '3 Months' },
            { key: 'within6', label: '6 mo', title: '6 Months' },
            { key: 'within9', label: '9 mo', title: '9 Months' },
            { key: 'within12', label: '12 mo', title: '12 Months' },
            { key: 'beyond12', label: '> 12 mo', title: 'Beyond 12 Months' },
        ],
    },
];

const groupedColumns = groups.flatMap((group) => group.columns);

/** Every number column, in table order. */
const columns = [graduatesColumn, ...groupedColumns];

export function TracerSummary({
    surveyYear,
    rows,
    exportUrl,
}: {
    surveyYear: number;
    rows: TracerRow[];
    exportUrl: string;
}) {
    return (
        <section className="ad-card ad-chart ad-chart-wide">
            <div className="ad-tracer-head">
                <div>
                    <h2 className="ad-card-title">Tracer Study Summary</h2>
                    <p className="ad-chart-note">
                        Year of survey {surveyYear}. One row per program and
                        year graduated, counted from the survey answers. Hover a
                        heading for its full name.
                    </p>
                </div>
                <a href={exportUrl} className="ad-btn">
                    <FileSpreadsheet size={14} aria-hidden /> Export Excel
                </a>
            </div>

            {rows.length === 0 ? (
                <p className="ad-chart-empty">No data yet</p>
            ) : (
                <div className="ad-tracer-scroll">
                    <table className="ad-tracer">
                        <thead>
                            <tr>
                                <th rowSpan={2}>Year covered</th>
                                <th rowSpan={2} className="ad-tracer-program">
                                    Program
                                </th>
                                <th rowSpan={2} title={graduatesColumn.title}>
                                    {graduatesColumn.label}
                                </th>
                                {groups.map((group, i) => (
                                    <th
                                        key={i}
                                        colSpan={group.columns.length}
                                        className="ad-tracer-group"
                                    >
                                        {group.label}
                                    </th>
                                ))}
                            </tr>
                            <tr>
                                {groupedColumns.map((column) => (
                                    <th key={column.key} title={column.title}>
                                        {column.label}
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <tbody>
                            {rows.map((row) => (
                                <tr key={`${row.program}-${row.year}`}>
                                    <td>{row.year}</td>
                                    <td className="ad-tracer-program">
                                        {row.program}
                                    </td>
                                    {columns.map((column) => (
                                        <td key={column.key}>
                                            {row[column.key]}
                                        </td>
                                    ))}
                                </tr>
                            ))}
                        </tbody>
                    </table>
                </div>
            )}

            <p className="ad-chart-note">
                Further studies = not employed because of &ldquo;Advance or
                further study&rdquo;. Employed within = time to land the first
                job (asked only when the present job is the first job).
                Graduates without a course or year graduated are not counted.
            </p>
        </section>
    );
}

const percent = (count: number, total: number) =>
    total > 0 ? Math.round((count / total) * 100) : 0;

const item = (label: string, count: number, total: number): Item => ({
    label,
    count,
    percent: percent(count, total),
});

/** "Bachelor of ... (BSIT)" -> "BSIT". */
const codeOf = (program: string) =>
    program.match(/\(([^)]+)\)$/)?.[1] ?? program;

/** A number column of the summary table. */
export type Count = Exclude<keyof TracerRow, 'year' | 'program'>;
type Part = [label: string, key: Count];

const sum = (list: TracerRow[], key: Count) =>
    list.reduce((total, row) => total + row[key], 0);

/** Rows grouped by program code (all years added together), in table order. */
function byProgram(rows: TracerRow[]): [string, TracerRow[]][] {
    const programs = new Map<string, TracerRow[]>();
    rows.forEach((row) => {
        const code = codeOf(row.program);
        programs.set(code, [...(programs.get(code) ?? []), row]);
    });

    return [...programs];
}

/**
 * One stacked bar per program. Percentages are always of ALL the parts (e.g.
 * every employed graduate with a sector), even when only some parts are
 * ticked; the unticked share is left empty.
 */
function stacksFor(
    rows: TracerRow[],
    parts: Part[],
    only: Count[],
): StackRow[] {
    return byProgram(rows).map(([code, list]) => {
        const total = parts.reduce((t, [, key]) => t + sum(list, key), 0);

        return {
            label: code,
            total,
            items: parts
                .filter(([, key]) => only.includes(key))
                .map(([label, key]) => item(label, sum(list, key), total)),
        };
    });
}

/** Overall counts of the ticked parts, as a share of all the parts. */
function totalsFor(
    rows: TracerRow[],
    parts: Part[],
    only: Count[],
): { total: number; items: Item[] } {
    const total = parts.reduce((t, [, key]) => t + sum(rows, key), 0);

    return {
        total,
        items: parts
            .filter(([, key]) => only.includes(key))
            .map(([label, key]) => item(label, sum(rows, key), total)),
    };
}

/** Relevance of Employment > Traced: graduates vs traced, per program and per year. */
export function TracedChart({ rows }: { rows: TracerRow[] }) {
    const graduates = sum(rows, 'graduates');
    const traced = sum(rows, 'traced');

    const stacks: StackRow[] = byProgram(rows).map(([code, list]) => {
        const total = sum(list, 'graduates');
        const done = sum(list, 'traced');

        return {
            label: code,
            total,
            items: [
                item('Traced', done, total),
                item('Not yet traced', total - done, total),
            ],
        };
    });

    const years = new Map<number, { total: number; traced: number }>();
    rows.forEach((row) => {
        const year = years.get(row.year) ?? { total: 0, traced: 0 };
        years.set(row.year, {
            total: year.total + row.graduates,
            traced: year.traced + row.traced,
        });
    });

    const points = [...years]
        .sort(([a], [b]) => a - b)
        .map(([year, counts]) => ({
            year,
            total: counts.total,
            employed: counts.traced,
            percent: percent(counts.traced, counts.total),
        }));

    return (
        <ChartCard
            title="Relevance of Employment: Traced Graduates"
            note="Number of Graduates vs Number of Traced Graduates (answered the survey)."
            empty={graduates === 0}
            wide
        >
            <div className="ad-report-split">
                <div>
                    <BigStat
                        value={`${percent(traced, graduates)}%`}
                        caption={`tracing rate (${traced} of ${graduates} graduates)`}
                    />
                    <StackedBars rows={stacks} />
                </div>
                <div>
                    <h3 className="ad-chart-sub">
                        Tracing rate by year graduated
                    </h3>
                    <TrendLine points={points} noun="traced" />
                </div>
            </div>
        </ChartCard>
    );
}

const ALIGNMENT_PARTS: Part[] = [
    ['Aligned', 'aligned'],
    ['Not aligned', 'notAligned'],
];

/** Relevance of Employment > Aligned / Not aligned (of employed graduates), per program. */
export function AlignmentChart({
    rows,
    only,
}: {
    rows: TracerRow[];
    only: Count[];
}) {
    const overall = totalsFor(rows, ALIGNMENT_PARTS, only);
    const title = ALIGNMENT_PARTS.filter(([, key]) => only.includes(key))
        .map(([label]) => label)
        .join(' and ');

    return (
        <ChartCard
            title={`Relevance of Employment: ${title}`}
            note="Employed graduates whose job is aligned or not aligned to their program, per program (all years in the table)."
            empty={overall.total === 0}
        >
            {overall.items.map((part) => (
                <BigStat
                    key={part.label}
                    value={`${part.percent}%`}
                    caption={`${part.label.toLowerCase()} to their program (${part.count} of ${overall.total} employed)`}
                />
            ))}
            <StackedBars rows={stacksFor(rows, ALIGNMENT_PARTS, only)} />
        </ChartCard>
    );
}

/**
 * Relevance of Employment > Self-employed or Further studies: how many of the
 * traced graduates, overall and per program.
 */
export function ShareOfTracedChart({
    rows,
    column,
    label,
}: {
    rows: TracerRow[];
    column: 'selfEmployed' | 'furtherStudies';
    label: string;
}) {
    const count = sum(rows, column);
    const traced = sum(rows, 'traced');

    return (
        <ChartCard
            title={`Relevance of Employment: ${label}`}
            note={
                column === 'furtherStudies'
                    ? 'Traced graduates not employed because of “Advance or further study”, per program.'
                    : 'Traced graduates whose type of employment is Self-employed, per program.'
            }
            empty={traced === 0}
        >
            <BigStat
                value={`${percent(count, traced)}%`}
                caption={`of traced graduates (${count} of ${traced})`}
            />
            <BarList
                items={byProgram(rows).map(([code, list]) =>
                    item(code, sum(list, column), sum(list, 'traced')),
                )}
            />
        </ChartCard>
    );
}

export const SECTOR_PARTS: Part[] = [
    ['Government', 'government'],
    ['Private', 'private'],
    ['Entrepreneurial / Freelance', 'entrepreneurial'],
];

/** Employment Sector per program (stacked bars), only the ticked sectors. */
export function SectorByProgramChart({
    rows,
    only,
}: {
    rows: TracerRow[];
    only: Count[];
}) {
    return (
        <ChartCard
            title="Employment Sector by Program"
            note="Employed graduates per program (all years in the table)."
            empty={totalsFor(rows, SECTOR_PARTS, only).total === 0}
        >
            <StackedBars rows={stacksFor(rows, SECTOR_PARTS, only)} />
        </ChartCard>
    );
}

export const LOCATION_PARTS: Part[] = [
    ['Local', 'local'],
    ['Abroad', 'abroad'],
];

/** Location of Employment per program (stacked bars), only the ticked places. */
export function LocationByProgramChart({
    rows,
    only,
}: {
    rows: TracerRow[];
    only: Count[];
}) {
    return (
        <ChartCard
            title="Location of Employment by Program"
            note="Local includes foreign employers in the Philippines."
            empty={totalsFor(rows, LOCATION_PARTS, only).total === 0}
        >
            <StackedBars rows={stacksFor(rows, LOCATION_PARTS, only)} />
        </ChartCard>
    );
}

export const PERIOD_PARTS: Part[] = [
    ['3 months', 'within3'],
    ['6 months', 'within6'],
    ['9 months', 'within9'],
    ['12 months', 'within12'],
    ['Beyond 12 months', 'beyond12'],
];

const PERIOD_SHORT: Record<string, string> = {
    '3 months': '3 mo',
    '6 months': '6 mo',
    '9 months': '9 mo',
    '12 months': '12 mo',
    'Beyond 12 months': '> 12 mo',
};

/** Employed within the ticked periods: histogram (all programs) + stacked bars per program. */
export function PeriodChart({
    rows,
    only,
}: {
    rows: TracerRow[];
    only: Count[];
}) {
    const overall = totalsFor(rows, PERIOD_PARTS, only);

    return (
        <ChartCard
            title="Number of Graduates Employed Within the Period"
            note="Time to land the first job (only asked when the present job is the first job)."
            empty={overall.total === 0}
            wide
        >
            <div className="ad-report-split">
                <div>
                    <h3 className="ad-chart-sub">All programs</h3>
                    <Histogram items={overall.items} short={PERIOD_SHORT} />
                </div>
                <div>
                    <h3 className="ad-chart-sub">Per program</h3>
                    <StackedBars rows={stacksFor(rows, PERIOD_PARTS, only)} />
                </div>
            </div>
        </ChartCard>
    );
}
