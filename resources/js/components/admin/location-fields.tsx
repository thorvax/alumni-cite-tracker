import { AdField, AdSelect } from '@/components/admin/controls';
import {
    listPlaceholder,
    pickPlace,
    type Place,
    placeNames,
    usePsgcCascade,
} from '@/hooks/use-psgc';

/**
 * Region, province, city/municipality and barangay dropdowns backed by the
 * PSGC API. The saved values are place names, so older records still show their values.
 */
export default function LocationFields({
    value,
    onChange,
    errors,
}: {
    value: Place;
    onChange: (patch: Partial<Place>) => void;
    errors: Partial<Record<keyof Place, string>>;
}) {
    const { regions, provinces, cities, barangays, isNcr, isNcrRegion } =
        usePsgcCascade(value);
    const pick = (level: keyof Place, name: string) =>
        onChange(pickPlace(level, name, isNcrRegion));

    return (
        <div className="ad-grid-2 ad-span">
            <AdField id="region" label="Region" required error={errors.region}>
                <AdSelect
                    id="region"
                    placeholder={listPlaceholder(regions, 'Select region')}
                    options={placeNames(regions.items, value.region)}
                    value={value.region}
                    onChange={(e) => pick('region', e.target.value)}
                />
            </AdField>

            <AdField
                id="province"
                label="Province"
                required
                error={errors.province}
            >
                <AdSelect
                    id="province"
                    placeholder={listPlaceholder(provinces, 'Select province')}
                    options={
                        isNcr
                            ? ['Metro Manila']
                            : placeNames(provinces.items, value.province)
                    }
                    value={value.province}
                    disabled={isNcr}
                    onChange={(e) => pick('province', e.target.value)}
                />
            </AdField>

            <AdField
                id="city"
                label="City/Municipality"
                required
                error={errors.city}
            >
                <AdSelect
                    id="city"
                    placeholder={listPlaceholder(
                        cities,
                        'Select city/municipality',
                    )}
                    options={placeNames(cities.items, value.city)}
                    value={value.city}
                    onChange={(e) => pick('city', e.target.value)}
                />
            </AdField>

            <AdField id="barangay" label="Barangay" error={errors.barangay}>
                <AdSelect
                    id="barangay"
                    placeholder={listPlaceholder(barangays, 'Select barangay')}
                    options={placeNames(barangays.items, value.barangay)}
                    value={value.barangay}
                    onChange={(e) => pick('barangay', e.target.value)}
                />
            </AdField>
        </div>
    );
}
