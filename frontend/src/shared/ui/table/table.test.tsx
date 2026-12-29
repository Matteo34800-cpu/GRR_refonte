import { render, screen, within } from '@testing-library/react';
import userEvent from '@testing-library/user-event';

import { pageNumbers, type Column } from './columns';
import { DataTable } from './DataTable';
import { toCsv } from './exports';

interface Room {
  id: number;
  name: string;
  size: number;
}

const columns: Column<Room>[] = [
  { title: 'Nom', text: ({ name }) => name },
  { title: 'Places', text: ({ size }) => `${size} places`, sortBy: ({ size }) => size },
];
const rooms = Array.from({ length: 12 }, (_, index) => ({ id: index, name: `Salle ${index + 1}`, size: (index * 5) % 12 }));
const names = () => screen.getAllByRole('row').slice(1, -1).map((row) => within(row).getAllByRole('cell')[0]!.textContent);

test('cherche, trie et pagine sans déplacer le total', async () => {
  render(<DataTable columns={columns} rows={rooms} rowKey={({ id }) => id} hasFooter lastRows={[{ id: -1, name: 'Total', size: 99 }]} />);

  expect(names()).toHaveLength(11);
  expect(names().at(-1)).toBe('Total');
  await userEvent.click(screen.getByRole('button', { name: 'Page suivante' }));
  expect(names()).toEqual(['Salle 11', 'Salle 12', 'Total']);

  await userEvent.click(screen.getByRole('button', { name: 'Places' }));
  await userEvent.click(screen.getByRole('button', { name: 'Places' }));
  await userEvent.click(screen.getByRole('button', { name: 'Première page' }));
  expect(names()[0]).toBe('Salle 8');

  await userEvent.type(screen.getByRole('searchbox'), 'salle 12');
  expect(names()).toEqual(['Salle 12', 'Total']);

  await userEvent.click(screen.getByRole('checkbox', { name: 'Places' }));
  expect(screen.queryByRole('button', { name: 'Places' })).toBeNull();
});

test('exporte un CSV et abrège les numéros de page', () => {
  expect(toCsv([['Nom'], ['Salle "A", nord']])).toBe('"Nom"\n"Salle ""A"", nord"');
  expect(pageNumbers(5, 12)).toEqual([0, null, 4, 5, 6, null, 11]);
  expect(pageNumbers(0, 1)).toEqual([0]);
});
