import { Head, Link, router } from '@inertiajs/react';
import { Download, Printer } from 'lucide-react';
import { type FormEvent, useState } from 'react';
import {
    BarList,
    BigStat,
    ChartCard,
    Donut,
    Funnel,
    Histogram,
    OtherAnswersList,
    PairedBars,
    RateList,
    ReportSection,
    StackedBars,
    TextList,
    TrendLine,
} from '@/components/admin/report-charts';
import type {
    Breakdown,
    Item,
    OtherAnswers,
    RateRow,
    StackRow,
    TextAnswers,
} from '@/components/admin/report-charts';
import {
    AlignmentChart,
    LocationByProgramChart,
    PeriodChart,
    SectorByProgramChart,
    ShareOfTracedChart,
    TracedChart,
    TracerSummary,
} from '@/components/admin/tracer-summary';
import type { Count, TracerRow } from '@/components/admin/tracer-summary';
import {
    ReportPicker,
    useShownReports,
} from '@/components/admin/report-picker';
import type { ReportKey } from '@/components/admin/report-picker';
import AdminLayout from '@/layouts/admin-layout';

type Filters = { course: string; year: string };

type Props = {
    filters: Filters;
    options: { courses: string[]; years: number[] };
    status: Breakdown & { rate: { count: number; percent: number } };
    byCourse: StackRow[];
    byYear: {
        year: number;
        total: number;
        employed: number;
        percent: number;
    }[];
    related: { overall: Breakdown; courses: StackRow[] };
    timeToLand: Breakdown;
    sector: { sector: Breakdown; place: Breakdown };
    earning: Breakdown;
    howFound: Breakdown;
    competencies: Breakdown;
    curriculum: { relevant: Breakdown; suggestions: TextAnswers };
    notEmployed: Breakdown;
    helpNeeded: TextAnswers;
    courseReasons: { ug: Breakdown; grad: Breakdown };
    funnel: {
        uploaded: number;
        rate: { count: number; percent: number };
        stages: Item[];
        byCourse: RateRow[];
        byYear: RateRow[];
        noCourse: number;
        noYear: number;
    };
    tracer: { surveyYear: number; rows: TracerRow[] };
    demoCount: number;
    otherAnswers: {
        sector: OtherAnswers;
        howFound: OtherAnswers;
        competencies: OtherAnswers;
        notEmployed: OtherAnswers;
    };
};

/** Short labels under the histogram columns (full label on hover). */
const timeShort: Record<string, string> = {
    'Within 3 months': '≤ 3 mo',
    '4 to 6 months': '4–6 mo',
    '7 to 9 months': '7–9 mo',
    '10 to 12 months': '10–12 mo',
    'More than 12 months': '> 12 mo',
};

const earningShort: Record<string, string> = {
    'Below P5,000': '< ₱5k',
    'P5,000 to less than P10,000': '₱5–10k',
    'P10,000 to less than P15,000': '₱10–15k',
    'P15,000 to less than P20,000': '₱15–20k',
    'P20,000 to less than P25,000': '₱20–25k',
    'P25,000 and above': '₱25k+',
};

/** Tracer checkboxes that are also columns of the summary table. */
type TracerColumn = Count & ReportKey;

const TRACER_KEYS: ReportKey[] = [
    'summary',
    'traced',
    'aligned',
    'notAligned',
    'selfEmployed',
    'furtherStudies',
    'government',
    'private',
    'entrepreneurial',
    'local',
    'abroad',
    'within3',
    'within6',
    'within9',
    'within12',
    'beyond12',
];

/** Only the filters that are set, e.g. { course: 'BSIT' }. */
const query = (filters: Filters) =>
    Object.fromEntries(Object.entries(filters).filter(([, value]) => value));

export default function Reports({
    filters,
    options,
    status,
    byCourse,
    byYear,
    related,
    timeToLand,
    sector,
    earning,
    howFound,
    competencies,
    curriculum,
    notEmployed,
    helpNeeded,
    courseReasons,
    funnel,
    tracer,
    demoCount,
    otherAnswers,
}: Props) {
    const [selected, setSelected] = useState<Filters>(filters);
    const shown = useShownReports();

    // The ticked columns of each tracer heading (e.g. only Government and Private).
    const ticked = (keys: TracerColumn[]) =>
        keys.filter((key) => shown.isShown(key));
    const alignment = ticked(['aligned', 'notAligned']);
    const sectors = ticked(['government', 'private', 'entrepreneurial']);
    const locations = ticked(['local', 'abroad']);
    const periods = ticked([
        'within3',
        'within6',
        'within9',
        'within12',
        'beyond12',
    ]);

    const apply = (e: FormEvent) => {
        e.preventDefault();
        router.get('/reports', query(selected), { preserveScroll: true });
    };

    const exportUrl = `/reports/export?${new URLSearchParams(query(filters)).toString()}`;
    const tracerExportUrl = `/reports/tracer-export?${new URLSearchParams(query(filters)).toString()}`;

    const scope = `${filters.course || 'All courses'} · ${filters.year ? `Graduated ${filters.year}` : 'All years'}`;

    return (
        <>
            <Head title="Reports" />

            <AdminLayout
                active="reports"
                page="reports"
                title="Reports"
                subtitle="Graduate tracer statistics. Counts only; no names are shown."
                actions={
                    <div className="ad-report-actions">
                        <form className="ad-report-filters" onSubmit={apply}>
                            <label>
                                Course
                                <select
                                    className="ad-select"
                                    value={selected.course}
                                    onChange={(e) =>
                                        setSelected({
                                            ...selected,
                                            course: e.target.value,
                                        })
                                    }
                                >
                                    <option value="">All</option>
                                    {options.courses.map((code) => (
                                        <option key={code} value={code}>
                                            {code}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label>
                                Year graduated
                                <select
                                    className="ad-select"
                                    value={selected.year}
                                    onChange={(e) =>
                                        setSelected({
                                            ...selected,
                                            year: e.target.value,
                                        })
                                    }
                                >
                                    <option value="">All</option>
                                    {options.years.map((y) => (
                                        <option key={y} value={String(y)}>
                                            {y}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <button
                                type="submit"
                                className="ad-btn ad-btn-solid"
                            >
                                Apply
                            </button>
                        </form>

                        <a href={exportUrl} className="ad-btn">
                            <Download size={14} aria-hidden /> Export CSV
                        </a>
                        <button
                            type="button"
                            className="ad-btn"
                            onClick={() => window.print()}
                        >
                            <Printer size={14} aria-hidden /> Print
                        </button>
                    </div>
                }
            >
                <p className="ad-report-scope">
                    Showing: <strong>{scope}</strong>
                    <span className="ad-print-only">
                        {' '}
                        · Printed {new Date().toLocaleDateString()}
                    </span>
                </p>

                {demoCount > 0 && (
                    <p className="ad-report-demo" role="note">
                        Includes <strong>{demoCount} demo graduates</strong>{' '}
                        (sample data for demonstration).{' '}
                        <Link href="/settings/system">
                            Delete them in Settings
                        </Link>{' '}
                        before using these numbers.
                    </p>
                )}

                <ReportPicker shown={shown} />

                {shown.shownCount === 0 && (
                    <p className="ad-chart-empty">
                        No reports selected. Open &ldquo;Choose reports to
                        show&rdquo; and tick the ones you need.
                    </p>
                )}

                <div className="ad-report-grid">
                    {shown.anyShown(TRACER_KEYS) && (
                        <ReportSection title="Tracer Study" />
                    )}

                    {shown.isShown('summary') && (
                        <TracerSummary
                            surveyYear={tracer.surveyYear}
                            rows={tracer.rows}
                            exportUrl={tracerExportUrl}
                        />
                    )}
                    {shown.isShown('traced') && (
                        <TracedChart rows={tracer.rows} />
                    )}
                    {alignment.length > 0 && (
                        <AlignmentChart rows={tracer.rows} only={alignment} />
                    )}
                    {shown.isShown('selfEmployed') && (
                        <ShareOfTracedChart
                            rows={tracer.rows}
                            column="selfEmployed"
                            label="Self-employed"
                        />
                    )}
                    {shown.isShown('furtherStudies') && (
                        <ShareOfTracedChart
                            rows={tracer.rows}
                            column="furtherStudies"
                            label="Further Studies"
                        />
                    )}
                    {sectors.length > 0 && (
                        <SectorByProgramChart
                            rows={tracer.rows}
                            only={sectors}
                        />
                    )}
                    {locations.length > 0 && (
                        <LocationByProgramChart
                            rows={tracer.rows}
                            only={locations}
                        />
                    )}
                    {periods.length > 0 && (
                        <PeriodChart rows={tracer.rows} only={periods} />
                    )}

                    {shown.anyShown([
                        'status',
                        'byCourse',
                        'byYear',
                        'related',
                        'timeToLand',
                    ]) && <ReportSection title="Employment" />}

                    {shown.isShown('status') && (
                        <ChartCard
                            title="Employment Status"
                            note="Everyone with a known status."
                            empty={status.total === 0}
                        >
                            <BigStat
                                value={`${status.rate.percent}%`}
                                caption={`employment rate (${status.rate.count} of ${status.total} employed or self-employed)`}
                            />
                            <Donut
                                data={status}
                                centerValue={String(status.total)}
                                centerLabel="Graduates"
                            />
                        </ChartCard>
                    )}

                    {shown.isShown('byCourse') && (
                        <ChartCard
                            title="Employment by Course"
                            empty={byCourse.length === 0}
                        >
                            <StackedBars rows={byCourse} />
                        </ChartCard>
                    )}

                    {shown.isShown('byYear') && (
                        <ChartCard
                            title="Employment Rate by Year Graduated"
                            note="Percent employed or self-employed (employed / total)."
                            empty={byYear.length === 0}
                        >
                            <TrendLine points={byYear} />
                        </ChartCard>
                    )}

                    {shown.isShown('related') && (
                        <ChartCard
                            title="Is the Job Related to the Course?"
                            note="Survey respondents with a job (first or current job)."
                            empty={related.overall.total === 0}
                        >
                            <BigStat
                                value={`${related.overall.items[0]?.percent ?? 0}%`}
                                caption={`say their job is related (${related.overall.items[0]?.count ?? 0} of ${related.overall.total})`}
                            />
                            <StackedBars rows={related.courses} />
                        </ChartCard>
                    )}

                    {shown.isShown('timeToLand') && (
                        <ChartCard
                            title="Time to Land the First Job"
                            note="Respondents whose current job is their first job."
                            empty={timeToLand.total === 0}
                        >
                            <Histogram
                                items={timeToLand.items}
                                short={timeShort}
                            />
                        </ChartCard>
                    )}

                    {shown.anyShown([
                        'sector',
                        'earning',
                        'howFound',
                        'competencies',
                        'curriculum',
                    ]) && <ReportSection title="Jobs, Pay and Skills" />}

                    {shown.isShown('sector') && (
                        <ChartCard
                            title="Sector and Place of Work"
                            note="Respondents who are presently employed."
                            empty={sector.sector.total === 0}
                        >
                            <div className="ad-report-split">
                                <div>
                                    <h3 className="ad-chart-sub">Sector</h3>
                                    <Donut
                                        data={sector.sector}
                                        centerValue={String(
                                            sector.sector.total,
                                        )}
                                        centerLabel="Employed"
                                    />
                                    <OtherAnswersList
                                        answers={otherAnswers.sector}
                                    />
                                </div>
                                <div>
                                    <h3 className="ad-chart-sub">
                                        Local vs abroad
                                    </h3>
                                    {sector.place.total > 0 ? (
                                        <Donut
                                            data={sector.place}
                                            centerValue={String(
                                                sector.place.total,
                                            )}
                                            centerLabel="Employed"
                                        />
                                    ) : (
                                        <p className="ad-chart-empty">
                                            No data yet
                                        </p>
                                    )}
                                </div>
                            </div>
                        </ChartCard>
                    )}

                    {shown.isShown('earning') && (
                        <ChartCard
                            title="First Job Earning"
                            note="Monthly earning range of respondents on their first job. Grouped counts only."
                            empty={earning.total === 0}
                        >
                            <Histogram
                                items={earning.items}
                                short={earningShort}
                            />
                        </ChartCard>
                    )}

                    {shown.isShown('howFound') && (
                        <ChartCard
                            title="How They Found Their First Job"
                            note="Most common first."
                            empty={howFound.total === 0}
                        >
                            <BarList items={howFound.items} />
                            <OtherAnswersList answers={otherAnswers.howFound} />
                        </ChartCard>
                    )}

                    {shown.isShown('competencies') && (
                        <ChartCard
                            title="Competencies Used on the Job"
                            note={`Of ${competencies.total} respondent(s); each could pick more than one, so percentages add up to more than 100%.`}
                            empty={competencies.total === 0}
                        >
                            <BarList items={competencies.items} />
                            <OtherAnswersList
                                answers={otherAnswers.competencies}
                            />
                        </ChartCard>
                    )}

                    {shown.isShown('curriculum') && (
                        <ChartCard
                            title="Curriculum Relevance"
                            note="Was the curriculum relevant to their first job?"
                            empty={
                                curriculum.relevant.total === 0 &&
                                curriculum.suggestions.total === 0
                            }
                            wide
                        >
                            <div className="ad-report-split">
                                <div>
                                    {curriculum.relevant.total > 0 ? (
                                        <StackedBars
                                            rows={[
                                                {
                                                    label: 'Relevant to the first job',
                                                    ...curriculum.relevant,
                                                },
                                            ]}
                                        />
                                    ) : (
                                        <p className="ad-chart-empty">
                                            No data yet
                                        </p>
                                    )}
                                </div>
                                <TextList
                                    title="Latest curriculum suggestions"
                                    answers={curriculum.suggestions}
                                />
                            </div>
                        </ChartCard>
                    )}

                    {shown.anyShown([
                        'notEmployed',
                        'courseReasons',
                        'helpNeeded',
                    ]) && <ReportSection title="Problems and Gaps" />}

                    {shown.isShown('notEmployed') && (
                        <ChartCard
                            title="Reasons for Not Being Employed"
                            note={`Of ${notEmployed.total} respondent(s) not employed; each could pick more than one.`}
                            empty={notEmployed.total === 0}
                        >
                            <BarList items={notEmployed.items} />
                            <OtherAnswersList
                                answers={otherAnswers.notEmployed}
                            />
                        </ChartCard>
                    )}

                    {shown.isShown('courseReasons') && (
                        <ChartCard
                            title="Why They Chose the Course"
                            note={`Reasons for taking the course (UG) and for pursuing graduate studies (GRAD), kept apart. Each percent is of its own group: ${courseReasons.ug.total} UG and ${courseReasons.grad.total} GRAD respondents. Each could pick more than one.`}
                            empty={
                                courseReasons.ug.total === 0 &&
                                courseReasons.grad.total === 0
                            }
                            wide
                        >
                            <PairedBars
                                first={{
                                    label: 'Undergraduate (UG)',
                                    data: courseReasons.ug,
                                }}
                                second={{
                                    label: 'Graduate studies (GRAD)',
                                    data: courseReasons.grad,
                                }}
                            />
                        </ChartCard>
                    )}

                    {shown.isShown('helpNeeded') && (
                        <ChartCard
                            title="Help Needed in Landing a Job"
                            note={`${helpNeeded.total} respondent(s) answered. Latest answers, without names.`}
                            empty={helpNeeded.total === 0}
                            wide
                        >
                            <TextList answers={helpNeeded} />
                        </ChartCard>
                    )}

                    {shown.anyShown(['funnel']) && (
                        <ReportSection title="Survey Progress" />
                    )}

                    {shown.isShown('funnel') && (
                        <ChartCard
                            title="Response Funnel"
                            note="Graduates added through Bulk Upload."
                            empty={funnel.uploaded === 0}
                            wide
                        >
                            <BigStat
                                value={`${funnel.rate.percent}%`}
                                caption={`response rate (${funnel.rate.count} of ${funnel.uploaded} answered)`}
                            />
                            <Funnel stages={funnel.stages} />

                            <div className="ad-report-split">
                                <div>
                                    <h3 className="ad-chart-sub">
                                        Response rate by course
                                    </h3>
                                    <RateList rows={funnel.byCourse} />
                                    {funnel.noCourse > 0 && (
                                        <p className="ad-chart-note">
                                            {funnel.noCourse} uploaded without a
                                            course (not answered yet).
                                        </p>
                                    )}
                                </div>
                                <div>
                                    <h3 className="ad-chart-sub">
                                        Response rate by year graduated
                                    </h3>
                                    <RateList rows={funnel.byYear} />
                                    {funnel.noYear > 0 && (
                                        <p className="ad-chart-note">
                                            {funnel.noYear} uploaded without a
                                            year (not answered yet).
                                        </p>
                                    )}
                                </div>
                            </div>

                            <p className="ad-chart-note">
                                Tip: fill in the optional Course and Year
                                Graduated columns when uploading, so everyone is
                                counted here even before they answer.
                            </p>
                        </ChartCard>
                    )}
                </div>
            </AdminLayout>
        </>
    );
}
