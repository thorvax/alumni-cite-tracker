import { useState } from 'react';
import type { PropsWithChildren } from 'react';
import { cn } from '@/lib/utils';

/*
 * Small SVG/CSS charts for the admin Reports page (no chart library).
 * Every chart shows numbers as text (count and percent) as well as color,
 * and each series also has its own pattern (see .ad-s-* in admin.css).
 */

export type Item = { label: string; count: number; percent: number };
export type Breakdown = { total: number; items: Item[] };
export type StackRow = Breakdown & { label: string };

/** Which color + pattern a label gets. Unknown labels use the plain bar color. */
const SERIES: Record<string, string> = {
    Employed: 'employed',
    'Self-employed': 'self',
    Unemployed: 'unemployed',
    'Further Studies': 'further',
    Yes: 'employed',
    No: 'unemployed',
    Local: 'employed',
    Abroad: 'further',
    Government: 'employed',
    Private: 'further',
    'Entrepreneurial / Freelance': 'self',
    Other: 'other',
    Aligned: 'employed',
    'Not aligned': 'unemployed',
    'Undergraduate (UG)': 'employed',
    'Graduate studies (GRAD)': 'further',
    Traced: 'employed',
    'Not yet traced': 'other',
    // Employed within the period (tracer summary): each its own color + pattern.
    '3 months': 'employed',
    '6 months': 'further',
    '9 months': 'self',
    '12 months': 'other',
    'Beyond 12 months': 'unemployed',
};

const seriesOf = (label: string) => SERIES[label] ?? 'default';

export const countText = (item: { count: number; percent: number }) =>
    `${item.count} (${item.percent}%)`;

export function ChartCard({
    title,
    note,
    empty = false,
    wide = false,
    children,
}: PropsWithChildren<{
    title: string;
    note?: string;
    empty?: boolean;
    wide?: boolean;
}>) {
    return (
        <section className={cn('ad-card ad-chart', wide && 'ad-chart-wide')}>
            <h2 className="ad-card-title">{title}</h2>
            {note && <p className="ad-chart-note">{note}</p>}
            {empty ? <p className="ad-chart-empty">No data yet</p> : children}
        </section>
    );
}

function Swatch({ label }: { label: string }) {
    return <i className={`ad-swatch ad-s-${seriesOf(label)}`} aria-hidden />;
}

export function Legend({ items }: { items: Item[] }) {
    return (
        <ul className="ad-chart-legend">
            {items.map((item) => (
                <li key={item.label}>
                    <Swatch label={item.label} />
                    <span>{item.label}</span>
                    <span className="ad-faint">{countText(item)}</span>
                </li>
            ))}
        </ul>
    );
}

const RADIUS = 54;
const CIRCUMFERENCE = 2 * Math.PI * RADIUS;

/** Donut with the total in the middle and a legend with counts. */
export function Donut({
    data,
    centerValue,
    centerLabel,
}: {
    data: Breakdown;
    centerValue: string;
    centerLabel: string;
}) {
    let offset = 0;

    return (
        <div className="ad-donut">
            <div className="ad-donut-wrap">
                <svg
                    viewBox="0 0 142 142"
                    width="142"
                    height="142"
                    role="img"
                    aria-label={data.items
                        .map((i) => `${i.label}: ${countText(i)}`)
                        .join(', ')}
                >
                    <circle
                        cx="71"
                        cy="71"
                        r={RADIUS}
                        fill="none"
                        strokeWidth="24"
                        style={{ stroke: 'var(--ad-bar-track)' }}
                    />
                    {data.items.map((item) => {
                        if (item.count === 0) {
                            return null;
                        }

                        const length =
                            (item.count / data.total) * CIRCUMFERENCE;
                        const segment = (
                            <circle
                                key={item.label}
                                cx="71"
                                cy="71"
                                r={RADIUS}
                                fill="none"
                                strokeWidth="24"
                                strokeDasharray={`${Math.max(length - 2, 0)} ${CIRCUMFERENCE}`}
                                strokeDashoffset={-offset}
                                transform="rotate(-90 71 71)"
                                style={{
                                    stroke: `var(--ad-c-${seriesOf(item.label)}, var(--ad-bar-fill))`,
                                }}
                            />
                        );

                        offset += length;

                        return segment;
                    })}
                </svg>
                <div className="ad-donut-center">
                    <span className="ad-donut-total">{centerValue}</span>
                    <span className="ad-donut-label">{centerLabel}</span>
                </div>
            </div>

            <Legend items={data.items} />
        </div>
    );
}

/** One horizontal stacked bar per row (e.g. per course), with a shared legend. */
export function StackedBars({ rows }: { rows: StackRow[] }) {
    return (
        <div className="ad-stack">
            {rows.map((row) => (
                <div key={row.label} className="ad-stack-row">
                    <div className="ad-stack-head">
                        <strong>{row.label}</strong>
                        <span className="ad-faint">{row.total} total</span>
                    </div>
                    <div
                        className="ad-stack-bar"
                        role="img"
                        aria-label={`${row.label}: ${row.items
                            .map((i) => `${i.label} ${countText(i)}`)
                            .join(', ')}`}
                    >
                        {row.items
                            .filter((item) => item.count > 0)
                            .map((item) => (
                                <span
                                    key={item.label}
                                    className={`ad-s-${seriesOf(item.label)}`}
                                    style={{ width: `${item.percent}%` }}
                                    title={`${item.label}: ${countText(item)}`}
                                >
                                    {item.percent >= 12 && (
                                        <em>{item.percent}%</em>
                                    )}
                                </span>
                            ))}
                    </div>
                </div>
            ))}

            {rows[0] && <Legend items={legendTotals(rows)} />}
        </div>
    );
}

/** Legend under stacked bars: totals across all rows. */
function legendTotals(rows: StackRow[]): Item[] {
    const total = rows.reduce((sum, row) => sum + row.total, 0);

    return rows[0].items.map(({ label }) => {
        const count = rows.reduce(
            (sum, row) =>
                sum + (row.items.find((i) => i.label === label)?.count ?? 0),
            0,
        );

        return {
            label,
            count,
            percent: total > 0 ? Math.round((count / total) * 100) : 0,
        };
    });
}

/** Horizontal bars, one per answer, with "count (percent%)". */
export function BarList({ items }: { items: Item[] }) {
    return (
        <ul className="ad-barlist">
            {items.map((item) => (
                <li key={item.label}>
                    <div className="ad-barlist-head">
                        <span>{item.label}</span>
                        <span className="ad-faint">{countText(item)}</span>
                    </div>
                    <div className="ad-bar" aria-hidden>
                        <i style={{ width: `${item.percent}%` }} />
                    </div>
                </li>
            ))}
        </ul>
    );
}

/** What people typed in an "Other: ____" box, grouped (GraduateReport::otherText). */
export type OtherAnswers = {
    people: number;
    groups: { text: string; count: number }[];
};

const OTHER_PAGE_SIZE = 10;

/**
 * Fold-out under a chart: "See Other answers (7)". Lists the typed answers,
 * most common first, 10 per page. Text only, never names.
 */
export function OtherAnswersList({ answers }: { answers: OtherAnswers }) {
    const [page, setPage] = useState(1);

    if (answers.people === 0) {
        return null;
    }

    const pages = Math.ceil(answers.groups.length / OTHER_PAGE_SIZE);
    const current = Math.min(page, pages);
    const shown = answers.groups.slice(
        (current - 1) * OTHER_PAGE_SIZE,
        current * OTHER_PAGE_SIZE,
    );

    return (
        <details className="ad-other">
            <summary>
                See &ldquo;Other&rdquo; answers ({answers.people}
                {answers.groups.length !== answers.people &&
                    `, ${answers.groups.length} different`}
                )
            </summary>

            <ul className="ad-textlist">
                {shown.map((group) => (
                    <li key={group.text} className="ad-other-item">
                        <span>{group.text}</span>
                        <span className="ad-faint">{group.count}</span>
                    </li>
                ))}
            </ul>

            {pages > 1 && (
                <div className="ad-other-pages">
                    <button
                        type="button"
                        className="ad-btn ad-btn-sm"
                        onClick={() => setPage(current - 1)}
                        disabled={current === 1}
                    >
                        Previous
                    </button>
                    <span className="ad-faint">
                        Page {current} of {pages}
                    </span>
                    <button
                        type="button"
                        className="ad-btn ad-btn-sm"
                        onClick={() => setPage(current + 1)}
                        disabled={current === pages}
                    >
                        Next
                    </button>
                </div>
            )}
        </details>
    );
}

/**
 * Two groups side by side for the same list of answers (e.g. UG and GRAD
 * reasons): two bars per answer, each with its own count and percent of its
 * OWN group, so the groups are compared without being added together.
 * Answers are ordered by the first group, then answers only the second has.
 */
export function PairedBars({
    first,
    second,
}: {
    first: { label: string; data: Breakdown };
    second: { label: string; data: Breakdown };
}) {
    const labels = [
        ...first.data.items.map((i) => i.label),
        ...second.data.items
            .map((i) => i.label)
            .filter(
                (label) => !first.data.items.some((i) => i.label === label),
            ),
    ];

    const find = (data: Breakdown, label: string): Item =>
        data.items.find((i) => i.label === label) ?? {
            label,
            count: 0,
            percent: 0,
        };

    const groups = [first, second];

    return (
        <>
            <ul className="ad-barlist ad-paired">
                {labels.map((label) => (
                    <li key={label}>
                        <div className="ad-barlist-head">
                            <span>{label}</span>
                        </div>
                        {groups.map((group) => {
                            const item = find(group.data, label);

                            return (
                                <div
                                    key={group.label}
                                    className="ad-paired-row"
                                    title={`${group.label}: ${countText(item)}`}
                                >
                                    <span className="ad-bar" aria-hidden>
                                        <span
                                            className={`ad-paired-fill ad-s-${seriesOf(group.label)}`}
                                            style={{
                                                width: `${item.percent}%`,
                                            }}
                                        />
                                    </span>
                                    <span className="ad-faint">
                                        {group.data.total > 0
                                            ? countText(item)
                                            : '—'}
                                    </span>
                                </div>
                            );
                        })}
                    </li>
                ))}
            </ul>
            <ul className="ad-chart-legend ad-paired-legend">
                {groups.map((group) => (
                    <li key={group.label}>
                        <Swatch label={group.label} />
                        <span>{group.label}</span>
                        <span className="ad-faint">
                            {group.data.total} respondent(s)
                        </span>
                    </li>
                ))}
            </ul>
        </>
    );
}

/**
 * Histogram: one column per range, in order (e.g. months to the first job,
 * earning brackets). Height = count compared with the tallest column; the
 * count and percent are written on top. `short` gives a short label under
 * the column (the full label is in the tooltip).
 */
export function Histogram({
    items,
    short,
}: {
    items: Item[];
    short?: Record<string, string>;
}) {
    const max = Math.max(1, ...items.map((item) => item.count));

    return (
        <div className="ad-columns-scroll">
            <ol className="ad-columns ad-histogram">
                {items.map((item) => (
                    <li
                        key={item.label}
                        title={`${item.label}: ${countText(item)}`}
                        aria-label={`${item.label}: ${countText(item)}`}
                    >
                        <span className="ad-col-value">{item.count}</span>
                        <span className="ad-faint ad-col-count">
                            {item.percent}%
                        </span>
                        <span className="ad-col-track" aria-hidden>
                            <span
                                className="ad-s-employed"
                                style={{
                                    height: `${(item.count / max) * 100}%`,
                                }}
                            />
                        </span>
                        <span className="ad-col-year">
                            {short?.[item.label] ?? item.label}
                        </span>
                    </li>
                ))}
            </ol>
        </div>
    );
}

/**
 * Line graph of a percentage over the years (0-100% scale), one point per
 * year with its percent written above it. Hover a point for the counts.
 */
export function TrendLine({
    points,
    noun = 'employed',
}: {
    points: {
        year: number;
        total: number;
        employed: number;
        percent: number;
    }[];
    /** Word in the tooltip: "2023: 80% employed (8 of 10)". */
    noun?: string;
}) {
    const width = Math.max(480, points.length * 64);
    const height = 200;
    const pad = { top: 26, right: 28, bottom: 30, left: 56 };
    const plotW = width - pad.left - pad.right;
    const plotH = height - pad.top - pad.bottom;

    const x = (i: number) =>
        pad.left +
        (points.length === 1 ? plotW / 2 : (i / (points.length - 1)) * plotW);
    const y = (percent: number) => pad.top + plotH - (percent / 100) * plotH;

    return (
        <div className="ad-columns-scroll">
            <svg
                className="ad-trend"
                viewBox={`0 0 ${width} ${height}`}
                style={{ minWidth: points.length * 56 }}
                role="img"
                aria-label={points
                    .map((p) => `${p.year}: ${p.percent}%`)
                    .join(', ')}
            >
                {[0, 50, 100].map((tick) => (
                    <g key={tick}>
                        <line
                            className="ad-trend-grid"
                            x1={pad.left}
                            x2={width - pad.right}
                            y1={y(tick)}
                            y2={y(tick)}
                        />
                        <text
                            className="ad-trend-axis"
                            x={pad.left - 8}
                            y={y(tick) + 4}
                            textAnchor="end"
                        >
                            {tick}%
                        </text>
                    </g>
                ))}

                <polyline
                    className="ad-trend-line"
                    points={points
                        .map((p, i) => `${x(i)},${y(p.percent)}`)
                        .join(' ')}
                />

                {points.map((p, i) => (
                    <g key={p.year}>
                        <circle
                            className="ad-trend-dot"
                            cx={x(i)}
                            cy={y(p.percent)}
                            r="5"
                        >
                            <title>
                                {`${p.year}: ${p.percent}% ${noun} (${p.employed} of ${p.total})`}
                            </title>
                        </circle>
                        <text
                            className="ad-trend-value"
                            x={x(i)}
                            y={y(p.percent) - 11}
                            textAnchor="middle"
                        >
                            {p.percent}%
                        </text>
                        <text
                            className="ad-trend-axis"
                            x={x(i)}
                            y={height - 8}
                            textAnchor="middle"
                        >
                            {p.year}
                        </text>
                    </g>
                ))}
            </svg>
        </div>
    );
}

/** Funnel: each stage as a bar sized against the first stage. */
export function Funnel({ stages }: { stages: Item[] }) {
    return (
        <ol className="ad-funnel">
            {stages.map((stage) => (
                <li key={stage.label}>
                    <span className="ad-funnel-label">{stage.label}</span>
                    <span className="ad-funnel-track" aria-hidden>
                        <span
                            style={{ width: `${Math.max(stage.percent, 1)}%` }}
                        />
                    </span>
                    <span className="ad-faint">{countText(stage)}</span>
                </li>
            ))}
        </ol>
    );
}

/** A big number with a caption, e.g. "75% employment rate". */
export function BigStat({
    value,
    caption,
}: {
    value: string;
    caption: string;
}) {
    return (
        <p className="ad-bigstat">
            <strong>{value}</strong>
            <span>{caption}</span>
        </p>
    );
}

/** Written answers: how many there are, and the latest ones (text only, no names). */
export type TextAnswers = { total: number; latest: string[] };

/** Full-width heading that groups the cards (Employment, Problems and Gaps...). */
export function ReportSection({ title }: { title: string }) {
    return <h2 className="ad-report-section">{title}</h2>;
}

export function TextList({
    title,
    answers,
}: {
    title?: string;
    answers: TextAnswers;
}) {
    return (
        <div>
            {title && (
                <h3 className="ad-chart-sub">
                    {title} ({answers.total})
                </h3>
            )}
            {answers.latest.length === 0 ? (
                <p className="ad-chart-empty">No data yet</p>
            ) : (
                <ul className="ad-textlist">
                    {answers.latest.map((text, i) => (
                        <li key={i}>{text}</li>
                    ))}
                </ul>
            )}
        </div>
    );
}

/** One group's response rate: answered out of uploaded. */
export type RateRow = {
    label: string;
    uploaded: number;
    answered: number;
    percent: number;
};

/** Response rate per group, e.g. "BSIT: 8 of 20 answered (40%)". */
export function RateList({ rows }: { rows: RateRow[] }) {
    if (rows.length === 0) {
        return <p className="ad-chart-empty">No data yet</p>;
    }

    return (
        <ul className="ad-barlist">
            {rows.map((row) => (
                <li key={row.label}>
                    <div className="ad-barlist-head">
                        <span>{row.label}</span>
                        <span className="ad-faint">
                            {row.answered} of {row.uploaded} ({row.percent}%)
                        </span>
                    </div>
                    <div className="ad-bar" aria-hidden>
                        <i style={{ width: `${row.percent}%` }} />
                    </div>
                </li>
            ))}
        </ul>
    );
}
