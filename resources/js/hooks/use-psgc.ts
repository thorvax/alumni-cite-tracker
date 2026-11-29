import { useEffect, useState } from 'react';

// Official Philippine Standard Geographic Code (PSGC) data, served as static JSON.
const BASE = 'https://psgc.gitlab.io/api';

// The National Capital Region has no provinces; its cities hang directly under the region.
export const NCR_CODE = '130000000';

export type PsgcItem = { code: string; name: string };

async function getList(path: string, signal: AbortSignal): Promise<PsgcItem[]> {
    const res = await fetch(`${BASE}${path}`, { signal });

    if (!res.ok) {
        throw new Error(`PSGC request failed (${res.status})`);
    }

    const items: PsgcItem[] = await res.json();

    return items
        .map(({ code, name }) => ({ code, name }))
        .sort((a, b) =>
            // numeric: "Barangay 2" comes before "Barangay 10".
            a.name.localeCompare(b.name, undefined, { numeric: true }),
        );
}

type State = { path: string; items: PsgcItem[]; failed: boolean };

/** Loads a PSGC list. Pass null to skip loading (e.g. parent not chosen yet). */
export function usePsgcList(path: string | null) {
    const [state, setState] = useState<State | null>(null);

    useEffect(() => {
        if (!path) {
            return;
        }

        const controller = new AbortController();

        getList(path, controller.signal)
            .then((items) => setState({ path, items, failed: false }))
            .catch((error) => {
                if (error.name !== 'AbortError') {
                    setState({ path, items: [], failed: true });
                }
            });

        return () => controller.abort();
    }, [path]);

    const current = path && state?.path === path ? state : null;

    return {
        items: current?.items ?? [],
        loading: Boolean(path) && !current,
        failed: current?.failed ?? false,
    };
}

export type PsgcList = ReturnType<typeof usePsgcList>;

/** A place chosen by name (the forms save names, not codes). */
export type Place = {
    region: string;
    province: string;
    city: string;
    barangay: string;
};

// Same place, different spelling ("Region I - Ilocos Region" vs "Region I (Ilocos Region)").
const normalize = (name: string) =>
    (name.toLowerCase().match(/[a-z0-9]+/g) ?? []).sort().join(' ');

export const findPlace = (items: PsgcItem[], name: string) =>
    name ? items.find((i) => normalize(i.name) === normalize(name)) : undefined;

/** Option names, plus the saved value so it still shows when it isn't in the list. */
export function placeNames(items: PsgcItem[], current: string) {
    const list = items.map((i) => i.name);

    return current && !list.includes(current) ? [current, ...list] : list;
}

/** Placeholder text while a list loads or when it could not load. */
export const listPlaceholder = (list: PsgcList, text: string) =>
    list.loading ? 'Loading…' : list.failed ? 'Could not load' : text;

/**
 * Region -> province -> city/municipality -> barangay lists for the chosen
 * place. Each list loads once the one above it is chosen. The National
 * Capital Region has no provinces: its cities come straight from the region.
 */
export function usePsgcCascade(value: Place) {
    const regions = usePsgcList('/regions/');
    const region = findPlace(regions.items, value.region);
    const isNcr = region?.code === NCR_CODE;

    const provinces = usePsgcList(
        region && !isNcr ? `/regions/${region.code}/provinces/` : null,
    );
    const province = isNcr
        ? undefined
        : findPlace(provinces.items, value.province);

    const cities = usePsgcList(
        isNcr
            ? `/regions/${NCR_CODE}/cities-municipalities/`
            : province
              ? `/provinces/${province.code}/cities-municipalities/`
              : null,
    );
    const city = findPlace(cities.items, value.city);

    const barangays = usePsgcList(
        city ? `/cities-municipalities/${city.code}/barangays/` : null,
    );

    return {
        regions,
        provinces,
        cities,
        barangays,
        isNcr,
        /** True when the region name is the National Capital Region. */
        isNcrRegion: (name: string) =>
            findPlace(regions.items, name)?.code === NCR_CODE,
    };
}

/** The changes to make when one level is picked: the levels below it are cleared. */
export function pickPlace(
    level: keyof Place,
    name: string,
    isNcrRegion: (name: string) => boolean,
): Partial<Place> {
    switch (level) {
        case 'region':
            return {
                region: name,
                province: isNcrRegion(name) ? 'Metro Manila' : '',
                city: '',
                barangay: '',
            };
        case 'province':
            return { province: name, city: '', barangay: '' };
        case 'city':
            return { city: name, barangay: '' };
        default:
            return { barangay: name };
    }
}
