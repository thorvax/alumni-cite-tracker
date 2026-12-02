import { SlidersHorizontal } from 'lucide-react';
import { useEffect, useState } from 'react';

/** Every report card on the Reports page, grouped like the page. */
export const REPORT_GROUPS = [
    {
        title: 'Tracer Study Summary',
        reports: [{ key: 'summary', label: 'Summary table' }],
    },
    {
        title: 'Relevance of Employment',
        reports: [
            { key: 'traced', label: 'Traced (of all graduates)' },
            { key: 'aligned', label: 'Aligned to their program' },
            { key: 'notAligned', label: 'Not aligned to their program' },
            { key: 'selfEmployed', label: 'Self-employed' },
            { key: 'furtherStudies', label: 'Further studies' },
        ],
    },
    {
        title: 'Employment Sector',
        reports: [
            { key: 'government', label: 'Government' },
            { key: 'private', label: 'Private' },
            { key: 'entrepreneurial', label: 'Entrepreneurial / Freelance' },
        ],
    },
    {
        title: 'Location of Employment',
        reports: [
            { key: 'local', label: 'Local' },
            { key: 'abroad', label: 'Abroad' },
        ],
    },
    {
        title: 'Employed within',
        reports: [
            { key: 'within3', label: '3 months' },
            { key: 'within6', label: '6 months' },
            { key: 'within9', label: '9 months' },
            { key: 'within12', label: '12 months' },
            { key: 'beyond12', label: 'Beyond 12 months' },
        ],
    },
    {
        title: 'Employment',
        reports: [
            { key: 'status', label: 'Employment Status' },
            { key: 'byCourse', label: 'Employment by Course' },
            { key: 'byYear', label: 'Employment Rate by Year' },
            { key: 'related', label: 'Job Related to the Course' },
            { key: 'timeToLand', label: 'Time to Land the First Job' },
        ],
    },
    {
        title: 'Jobs, Pay and Skills',
        reports: [
            { key: 'sector', label: 'Sector and Place of Work' },
            { key: 'earning', label: 'First Job Earning' },
            { key: 'howFound', label: 'How They Found Their First Job' },
            { key: 'competencies', label: 'Competencies Used on the Job' },
            { key: 'curriculum', label: 'Curriculum Relevance' },
        ],
    },
    {
        title: 'Problems and Gaps',
        reports: [
            { key: 'notEmployed', label: 'Reasons for Not Being Employed' },
            { key: 'courseReasons', label: 'Why They Chose the Course' },
            { key: 'helpNeeded', label: 'Help Needed in Landing a Job' },
        ],
    },
    {
        title: 'Survey Progress',
        reports: [{ key: 'funnel', label: 'Response Funnel' }],
    },
] as const;

export type ReportKey =
    (typeof REPORT_GROUPS)[number]['reports'][number]['key'];

const ALL_KEYS: ReportKey[] = REPORT_GROUPS.flatMap((group) =>
    group.reports.map((report) => report.key),
);

/** Saved in this browser only (a viewing preference, not shared). */
const STORAGE_KEY = 'cite.reports.hidden';

function loadHidden(): ReportKey[] {
    try {
        const saved: unknown = JSON.parse(
            window.localStorage.getItem(STORAGE_KEY) ?? '[]',
        );

        return Array.isArray(saved)
            ? ALL_KEYS.filter((key) => saved.includes(key))
            : [];
    } catch {
        return [];
    }
}

/**
 * Which report cards are shown. Remembers the hidden ones, so a report added
 * later is shown by default.
 */
export function useShownReports() {
    const [hidden, setHidden] = useState<ReportKey[]>([]);

    useEffect(() => setHidden(loadHidden()), []);

    const save = (next: ReportKey[]) => {
        setHidden(next);

        try {
            window.localStorage.setItem(STORAGE_KEY, JSON.stringify(next));
        } catch {
            // Private window or storage blocked: the choice lasts until reload.
        }
    };

    const setShown = (keys: readonly ReportKey[], shown: boolean) =>
        save(
            shown
                ? hidden.filter((key) => !keys.includes(key))
                : [...new Set([...hidden, ...keys])],
        );

    return {
        isShown: (key: ReportKey) => !hidden.includes(key),
        anyShown: (keys: readonly ReportKey[]) =>
            keys.some((key) => !hidden.includes(key)),
        setShown,
        shownCount: ALL_KEYS.length - hidden.length,
    };
}

export type ShownReports = ReturnType<typeof useShownReports>;

/** "Choose reports" panel: one checkbox per report, grouped by section. */
export function ReportPicker({ shown }: { shown: ShownReports }) {
    return (
        <details className="ad-card ad-picker">
            <summary>
                <SlidersHorizontal size={15} aria-hidden />
                <span>Choose reports to show</span>
                <span className="ad-faint">
                    {shown.shownCount} of {ALL_KEYS.length} shown
                </span>
            </summary>

            <div className="ad-picker-actions">
                <button
                    type="button"
                    className="ad-btn ad-btn-sm"
                    onClick={() => shown.setShown(ALL_KEYS, true)}
                >
                    Show all
                </button>
                <button
                    type="button"
                    className="ad-btn ad-btn-sm"
                    onClick={() => shown.setShown(ALL_KEYS, false)}
                >
                    Hide all
                </button>
            </div>

            <div className="ad-picker-groups">
                {REPORT_GROUPS.map((group) => {
                    const keys = group.reports.map((report) => report.key);
                    const all = keys.every((key) => shown.isShown(key));

                    return (
                        <fieldset key={group.title} className="ad-picker-group">
                            <legend>
                                <label className="ad-check">
                                    <input
                                        type="checkbox"
                                        checked={all}
                                        onChange={() =>
                                            shown.setShown(keys, !all)
                                        }
                                    />
                                    <strong>{group.title}</strong>
                                </label>
                            </legend>

                            {group.reports.map((report) => (
                                <label key={report.key} className="ad-check">
                                    <input
                                        type="checkbox"
                                        checked={shown.isShown(report.key)}
                                        onChange={(e) =>
                                            shown.setShown(
                                                [report.key],
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    {report.label}
                                </label>
                            ))}
                        </fieldset>
                    );
                })}
            </div>
        </details>
    );
}
