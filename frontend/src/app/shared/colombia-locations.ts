import catalog from '../../../../resources/data/colombia.json';

export const COLOMBIA = catalog.country;
export const COLOMBIA_DEPARTMENTS = catalog.departments;

/** The same local source is validated by Laravel; values remain human-readable names. */
export function colombiaMunicipalities(department: string | null | undefined): string[] {
  return (
    COLOMBIA_DEPARTMENTS.find((entry) => entry.name === department)?.municipalities.map(
      (municipality) => municipality.name,
    ) ?? []
  );
}
