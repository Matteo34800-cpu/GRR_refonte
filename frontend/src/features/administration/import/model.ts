import type { CalendarDate } from '../../../shared/date';

export interface ImportField {
  /** Aussi dans la clé de traduction « admin_import_champ_… ». */
  name: string;
  isRequired: boolean;
  isUnique: boolean;
  isMultiple: boolean;
}

/** Sorte de fichier que l'on peut importer. */
export interface ImportFormat {
  type: string;
  format: string;
  fields: ImportField[];
  /** Champ habituel de chaque colonne, nul si elle ne sert pas. */
  columns: (string | null)[];
  needsPeriod: boolean;
}

export interface ImportOptions {
  type: string;
  format: string;
  separator: string;
  multipleSeparator: string;
  skipsFirstRow: boolean;
  firstDay: CalendarDate;
  lastDay: CalendarDate;
}

export interface CsvContent {
  fileName: string;
  columnCount: number;
  rows: string[][];
}

export interface Problem {
  error: string;
  params: Record<string, string | number>;
}

export interface CheckedRow {
  values: Record<string, string>;
  exists: boolean;
  /** Par champ. */
  errors: Record<string, Problem>;
}

export interface ImportResult {
  imported: number;
  ignored: number;
  timetable: { series: number; bookings: number; deleted: number } | null;
  /** « line » est le rang de la ligne envoyée ; pour un emploi du temps, « weekday » et « label » disent quel cours. */
  failures: (Problem & { line: number | null; weekday: number | null; label: string })[];
}

const GRR_FORMAT = 'grr_standard';
/** Noms propres, à ne pas traduire. */
const FORMAT_NAMES: Record<string, string> = { elycee: 'eLycée', undeuxtemps: 'UnDeuxTemps' };

export const isValid = (row: CheckedRow) => Object.keys(row.errors).length === 0;

export const formatName = (format: string, t: (key: string) => string) => FORMAT_NAMES[format] ?? t(`admin_import_format_${format}`);

export const exampleUrl = ({ type, format }: ImportFormat) => `/legacy/admin/ressources/import-${type}${format === GRR_FORMAT ? '' : `-${format}`}.csv`;
