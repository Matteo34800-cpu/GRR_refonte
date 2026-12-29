import { Link } from 'react-router';

import { longDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { BbText, plainText } from '../../shared/text/BbText';
import type { Column } from '../../shared/ui/table/columns';
import { DataTable } from '../../shared/ui/table/DataTable';
import { useBookingFormat } from '../bookings/format';
import type { ReportEntry, ReportForm, ReportSummary, Tally } from './api';

const CONFIDENTIAL = '*****';
const MODERATION = { pending: 'en_attente_moderation', accepted: 'moderation_acceptee', refused: 'moderation_refusee' };

export function EntriesTable({ entries, form }: { entries: ReportEntry[]; form: ReportForm }) {
  const { t, locale } = useI18n();
  const format = useBookingFormat();
  const titleOf = ({ id, details }: ReportEntry) => (details ? plainText(details.title) || `${t('entryid')}${id}` : CONFIDENTIAL);
  const columns: Column<ReportEntry>[] = [
    ...(form.hasSites ? [{ title: t('site'), text: ({ site }: ReportEntry) => site }] : []),
    { title: t('match_area'), text: ({ area }) => area, tooltip: ({ roomDescription }) => roomDescription },
    { title: t('room'), text: ({ room }) => room },
    { title: t('namebooker'), text: titleOf, render: (entry) => <Link to={`/vuereservation?id=${entry.id}`}>{entry.details?.title ? <BbText text={entry.details.title} /> : titleOf(entry)}</Link> },
    { title: t('date'), text: ({ start }) => longDate(start.date, locale), sortBy: ({ startsAt }) => startsAt },
    { title: t('time'), text: ({ start }) => start.time },
    { title: t('duration'), text: ({ duration }) => format.duration(duration), sortBy: ({ startsAt, endsAt }) => endsAt - startsAt },
    { title: t('datefin'), text: ({ end }) => longDate(end.date, locale), sortBy: ({ endsAt }) => endsAt },
    { title: t('time'), text: ({ end }) => end.time },
    {
      title: t('match_descr'),
      text: ({ details }) => (details ? plainText(details.description) : CONFIDENTIAL),
      render: ({ details }) => <span style={{ whiteSpace: 'pre-line' }}>{details ? <BbText text={details.description} /> : CONFIDENTIAL}</span>,
    },
    { title: t('type'), text: ({ type }) => type },
    { title: t('match_login'), text: ({ details }) => details?.beneficiary ?? CONFIDENTIAL },
    { title: t('lastupdate'), text: ({ updated }) => format.moment(updated), sortBy: ({ updatedAt }) => updatedAt },
    { title: t('moderation'), text: ({ moderation }) => (moderation ? t(MODERATION[moderation]) : '') },
    ...form.customFields.map(({ name }, index) => ({ title: name, text: ({ customFields }: ReportEntry) => customFields[index] || '-' })),
  ];
  return <DataTable columns={columns} rows={entries} rowKey={({ id }) => id} hasFooter />;
}

type Line = ReportSummary['lines'][number] & { isTotal?: boolean };

export function SummaryTable({ summary: { countsPeriods, columns: rooms, lines, totals, grandTotal }, lineTitle }: { summary: ReportSummary; lineTitle: string }) {
  const { t } = useI18n();
  const tally = (cell: Tally | null | undefined) => (cell ? `(${cell.count}) ${cell.amount.toFixed(2)}` : '');
  const labelOf = ({ label, isTotal }: Line) => (isTotal ? t('total') : label || '(Autres)');
  const columns: Column<Line>[] = [
    { title: `${lineTitle} \\ ${t('room')}`, text: labelOf, render: (line) => (line.isTotal ? labelOf(line) : <b>{labelOf(line)}</b>) },
    ...rooms.map(({ area, room }, index) => ({
      title: `${area}${t('deux_points')}${room}`,
      header: (
        <>
          {area}
          {t('deux_points')}
          <br />
          {room}
        </>
      ),
      text: ({ cells }: Line) => tally(cells[index]),
      sortBy: ({ cells }: Line) => cells[index]?.amount ?? 0,
    })),
    { title: t('total'), text: ({ total }) => tally(total), sortBy: ({ total }) => total.amount },
  ];
  return (
    <>
      <h1>{t(countsPeriods ? 'summary_header_per' : 'summary_header')}</h1>
      <DataTable
        hasFooter
        columns={columns}
        rows={lines as Line[]}
        rowKey={({ label, isTotal }) => (isTotal ? 'total' : `line-${label}`)}
        lastRows={[{ label: '', cells: totals, total: grandTotal, isTotal: true }]}
      />
    </>
  );
}
