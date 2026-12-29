/** Première ligne : les titres. */
export type Cells = string[][];

const FILE_NAME = 'GRR';

/** Séparé par des tabulations, pour coller dans un tableur. */
export function copyTable(cells: Cells): Promise<void> {
  return navigator.clipboard.writeText(cells.map((row) => row.map((cell) => cell.replace(/\s+/g, ' ')).join('\t')).join('\n'));
}

export function toCsv(cells: Cells): string {
  return cells.map((row) => row.map((cell) => `"${cell.replaceAll('"', '""')}"`).join(',')).join('\n');
}

export function downloadCsv(cells: Cells): void {
  // La marque d'ordre des octets fait lire les accents correctement par Excel
  download(new Blob(['\uFEFF', toCsv(cells)], { type: 'text/csv;charset=utf-8' }), `${FILE_NAME}.csv`);
}

/** Les bibliothèques d'export sont lourdes : elles ne sont chargées qu'au premier usage. */
export async function downloadExcel(cells: Cells): Promise<void> {
  const { default: writeExcelFile } = await import('write-excel-file/browser');
  const [titles = [], ...rows] = cells;
  await writeExcelFile([titles.map((value) => ({ value, fontWeight: 'bold' as const })), ...rows.map((row) => row.map((value) => ({ value })))]).toFile(`${FILE_NAME}.xlsx`);
}

export async function downloadPdf(cells: Cells): Promise<void> {
  const [{ default: pdfMake }, { default: fonts }] = await Promise.all([import('pdfmake/build/pdfmake'), import('pdfmake/build/vfs_fonts')]);
  pdfMake.addVirtualFileSystem(fonts);
  const [titles = [], ...rows] = cells;
  pdfMake
    .createPdf({
      pageSize: 'LEGAL',
      pageOrientation: 'landscape',
      defaultStyle: { fontSize: 10 },
      content: [{ layout: 'lightHorizontalLines', table: { headerRows: 1, body: [titles.map((text) => ({ text, bold: true, color: 'white', fillColor: '#2d4154' })), ...rows] } }],
    })
    .download(`${FILE_NAME}.pdf`);
}

function download(file: Blob, name: string): void {
  const link = document.createElement('a');
  link.href = URL.createObjectURL(file);
  link.download = name;
  link.click();
  URL.revokeObjectURL(link.href);
}
