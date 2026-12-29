import type { CSSProperties, ReactNode } from 'react';

export interface Column<Row> {
  /** Sert aussi de titre dans les exports et le choix des colonnes. */
  title: string;
  /** Titre affiché en tête, s'il diffère. */
  header?: ReactNode;
  /** Valeur utilisée pour trier ; par défaut, le texte. */
  sortBy?: (row: Row) => string | number;
  /** Texte cherché, exporté et, sans « render », affiché. */
  text: (row: Row) => string;
  render?: (row: Row) => ReactNode;
  tooltip?: (row: Row) => string;
  style?: (row: Row) => CSSProperties;
  /** Champs ou cases à cocher : la colonne n'est ni triée, ni exportée. */
  isControl?: boolean;
}

export interface Sorting {
  column: number;
  isDescending: boolean;
}

/** Garde les lignes qui contiennent tous les mots cherchés, puis les trie. L'ordre d'origine départage les égalités. */
export function arrange<Row>(rows: Row[], columns: Column<Row>[], search: string, sorting: Sorting | null): Row[] {
  const words = search.toLowerCase().split(/\s+/).filter(Boolean);
  const found = words.length === 0 ? rows : rows.filter((row) => {
    const text = columns.map((column) => column.text(row)).join(' ').toLowerCase();
    return words.every((word) => text.includes(word));
  });
  const column = sorting && columns[sorting.column];
  if (!column) {
    return found;
  }
  const valueOf = column.sortBy ?? column.text;
  const direction = sorting.isDescending ? -1 : 1;
  return [...found].sort((a, b) => direction * compare(valueOf(a), valueOf(b)));
}

function compare(a: string | number, b: string | number): number {
  return typeof a === 'number' && typeof b === 'number' ? a - b : String(a).localeCompare(String(b), undefined, { numeric: true });
}

/** Numéros montrés sous le tableau ; null pour des points de suspension. */
export function pageNumbers(current: number, count: number): (number | null)[] {
  const shown = Array.from({ length: count }, (_, page) => page).filter((page) => page === 0 || page === count - 1 || Math.abs(page - current) <= 1);
  return shown.flatMap((page, index) => (index > 0 && page - (shown[index - 1] ?? 0) > 1 ? [null, page] : [page]));
}
