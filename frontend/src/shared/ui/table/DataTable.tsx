import { useState, type ReactNode } from 'react';

import { arrange, pageNumbers, type Column, type Sorting } from './columns';
import './data-table.css';
import { copyTable, downloadCsv, downloadExcel, downloadPdf, type Cells } from './exports';

const PAGE_SIZES = [10, 25, 50, 100];

interface Props<Row> {
  columns: Column<Row>[];
  rows: Row[];
  rowKey: (row: Row) => string | number;
  rowClass?: (row: Row) => string;
  /** Lignes toujours en bas, comme un total : ni triées ni filtrées. */
  lastRows?: Row[];
  initialPageSize?: number;
  /** Répète les titres sous le tableau. */
  hasFooter?: boolean;
}

/** Tableau que l'on peut chercher, trier, paginer et exporter. Seules les colonnes visibles sont exportées. */
export function DataTable<Row>({ columns, rows, rowKey, rowClass, lastRows = [], initialPageSize = 10, hasFooter = false }: Props<Row>) {
  const [search, setSearch] = useState('');
  const [sorting, setSorting] = useState<Sorting | null>(null);
  const [pageSize, setPageSize] = useState(initialPageSize);
  const [page, setPage] = useState(0);
  const [hidden, setHidden] = useState<number[]>([]);

  const found = arrange(rows, columns, search, sorting);
  const pageCount = Math.max(1, Math.ceil(found.length / pageSize));
  const current = Math.min(page, pageCount - 1);
  const first = current * pageSize;
  const shown = found.slice(first, first + pageSize);
  const visible = columns.map((column, index) => ({ column, index })).filter(({ index }) => !hidden.includes(index));

  const exported = visible.map(({ column }) => column).filter(({ isControl }) => !isControl);
  const cells = (): Cells => [exported.map(({ title }) => title), ...[...found, ...lastRows].map((row) => exported.map(({ text }) => text(row)))];
  const sort = (column: number) => setSorting({ column, isDescending: sorting?.column === column && !sorting.isDescending });

  return (
    <div className="grr-table dataTables_wrapper form-inline dt-bootstrap">
      <div className="grr-table-bar">
        <select
          className="form-select dt-input"
          aria-label="Lignes par page"
          value={pageSize}
          onChange={(event) => {
            setPageSize(Number(event.target.value));
            setPage(0);
          }}
        >
          {PAGE_SIZES.map((size) => (
            <option key={size} value={size}>
              {size}
            </option>
          ))}
          <option value={Infinity}>Tous</option>
        </select>
        <ExportButton look="btn-primary" onExport={() => copyTable(cells())}>
          Copier
        </ExportButton>
        <ExportButton look="btn-success" onExport={() => downloadExcel(cells())}>
          Excel
        </ExportButton>
        <ExportButton look="btn-info" onExport={() => downloadCsv(cells())}>
          CSV
        </ExportButton>
        <ExportButton look="btn-danger" onExport={() => downloadPdf(cells())}>
          PDF
        </ExportButton>
        <ColumnMenu titles={columns.map(({ title }) => title)} hidden={hidden} onChange={setHidden} />
        <input
          type="search"
          className="form-control dt-input"
          placeholder="Rechercher..."
          aria-label="Rechercher"
          value={search}
          onChange={(event) => {
            setSearch(event.target.value);
            setPage(0);
          }}
        />
      </div>
      <div className="grr-table-scroll">
        <table className="table table-striped table-bordered dataTable">
          <thead>
            <tr>
              {visible.map(({ column, index }) => column.isControl ? (
                <th key={index}>{column.header ?? column.title}</th>
              ) : (
                <th key={index} aria-sort={sorting?.column === index ? (sorting.isDescending ? 'descending' : 'ascending') : 'none'}>
                  <button type="button" onClick={() => sort(index)}>
                    {column.header ?? column.title}
                  </button>
                </th>
              ))}
            </tr>
          </thead>
          <tbody>
            {[...shown, ...lastRows].map((row) => (
              <tr key={rowKey(row)} className={rowClass?.(row)}>
                {visible.map(({ column, index }) => (
                  <td key={index} title={column.tooltip?.(row)} style={column.style?.(row)}>
                    {column.render ? column.render(row) : column.text(row)}
                  </td>
                ))}
              </tr>
            ))}
          </tbody>
          {hasFooter && (
            <tfoot>
              <tr>
                {visible.map(({ column, index }) => (
                  <th key={index}>{column.header ?? column.title}</th>
                ))}
              </tr>
            </tfoot>
          )}
        </table>
      </div>
      <div className="grr-table-bar">
        <span>
          {found.length === 0 ? 0 : first + 1} - {first + shown.length} / {found.length}
        </span>
        <Pagination current={current} count={pageCount} onChange={setPage} />
      </div>
    </div>
  );
}

function ExportButton({ look, onExport, children }: { look: string; onExport: () => void | Promise<void>; children: ReactNode }) {
  const [isBusy, setIsBusy] = useState(false);

  async function run() {
    setIsBusy(true);
    try {
      await onExport();
    } finally {
      setIsBusy(false);
    }
  }

  return (
    <button type="button" className={`btn ${look}`} disabled={isBusy} onClick={() => void run()}>
      {children}
    </button>
  );
}

function ColumnMenu({ titles, hidden, onChange }: { titles: string[]; hidden: number[]; onChange: (hidden: number[]) => void }) {
  return (
    <details className="grr-table-columns">
      <summary className="btn btn-secondary">Colonnes ▾</summary>
      <div className="dt-button-collection">
        {titles.map((title, index) => (
          <label key={index}>
            <input
              type="checkbox"
              checked={!hidden.includes(index)}
              onChange={(event) => onChange(event.target.checked ? hidden.filter((other) => other !== index) : [...hidden, index])}
            />{' '}
            {title}
          </label>
        ))}
      </div>
    </details>
  );
}

function Pagination({ current, count, onChange }: { current: number; count: number; onChange: (page: number) => void }) {
  const step = (label: string, name: string, page: number, isDisabled: boolean) => (
    <button type="button" className="dt-paging-button" aria-label={name} disabled={isDisabled} onClick={() => onChange(page)}>
      {label}
    </button>
  );
  return (
    <nav className="dt-paging" aria-label="Pages">
      {step('«', 'Première page', 0, current === 0)}
      {step('‹', 'Page précédente', current - 1, current === 0)}
      {pageNumbers(current, count).map((page, index) =>
        page === null ? (
          <span key={`gap-${index}`}>…</span>
        ) : (
          <button
            key={page}
            type="button"
            className={`dt-paging-button ${page === current ? 'current' : ''}`}
            aria-current={page === current ? 'page' : undefined}
            onClick={() => onChange(page)}
          >
            {page + 1}
          </button>
        ),
      )}
      {step('›', 'Page suivante', current + 1, current === count - 1)}
      {step('»', 'Dernière page', count - 1, current === count - 1)}
    </nav>
  );
}
