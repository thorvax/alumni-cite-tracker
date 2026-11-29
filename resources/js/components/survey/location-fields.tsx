import { Field, SelectInput } from '@/components/survey/form-controls';
import {
    listPlaceholder,
    pickPlace,
    type Place,
    placeNames,
    usePsgcCascade,
} from '@/hooks/use-psgc';

/**
 * Survey step A address: region, province, city/municipality and barangay
 * dropdowns from the PSGC API (the same lists as the admin Add Graduate form).
 */
export default function SurveyLocationFields({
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
        <>
            <Field
                id="region"
                label="Select your region"
                required
                error={errors.region}
            >
                <SelectInput
                    id="region"
                    placeholder={listPlaceholder(regions, '— Select —')}
                    options={placeNames(regions.items, value.region)}
                    value={value.region}
                    onChange={(e) => pick('region', e.target.value)}
                />
            </Field>

            <Field
                id="province"
                label="Province"
                required
                error={errors.province}
            >
                <SelectInput
                    id="province"
                    placeholder={listPlaceholder(provinces, '— Select —')}
                    options={
                        isNcr
                            ? ['Metro Manila']
                            : placeNames(provinces.items, value.province)
                    }
                    value={value.province}
                    disabled={isNcr}
                    onChange={(e) => pick('province', e.target.value)}
                />
            </Field>

            <Field
                id="city"
                label="City/Municipality"
                required
                error={errors.city}
            >
                <SelectInput
                    id="city"
                    placeholder={listPlaceholder(cities, '— Select —')}
                    options={placeNames(cities.items, value.city)}
                    value={value.city}
                    onChange={(e) => pick('city', e.target.value)}
                />
            </Field>

            <Field
                id="barangay"
                label="Barangay"
                required
                error={errors.barangay}
            >
                <SelectInput
                    id="barangay"
                    placeholder={listPlaceholder(barangays, '— Select —')}
                    options={placeNames(barangays.items, value.barangay)}
                    value={value.barangay}
                    onChange={(e) => pick('barangay', e.target.value)}
                />
            </Field>
        </>
    );
}
