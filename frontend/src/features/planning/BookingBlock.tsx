import { Fragment } from 'react';
import { Link } from 'react-router';

import type { CalendarDate } from '../../shared/date';
import { useI18n, type Translate } from '../../shared/i18n/i18n';
import { dayUrl } from './address';
import type { BookingContent, PlannedBooking } from './api';
import { BookingIcons } from './icons';

/** Contenu d'une case réservée, commun à tous les plannings. */
export function BookingBlock({ booking, date, page }: { booking: PlannedBooking; date: CalendarDate; page: string }) {
  const { t } = useI18n();
  const content = (
    <>
      {bookingLines(booking.id, booking.cell, t).map((line, index) => (
        <Fragment key={index}>
          {line}
          <br />
        </Fragment>
      ))}
      {booking.cell.customFields.map(({ name, value }) => (
        <Fragment key={name}>
          <i>
            {name}
            {t('deux_points')}
            {value}
          </i>
          <br />
        </Fragment>
      ))}
      <BookingIcons booking={booking} />
    </>
  );

  if (!booking.canOpen) {
    return content;
  }
  return (
    <Link className="lienCellule" title={tooltip(booking, t)} to={dayUrl('vuereservation', date, { id: booking.id, page })}>
      {content}
    </Link>
  );
}

export function bookingClass({ color, isFull }: PlannedBooking): string {
  return `type${color}${isFull ? ' quota-atteint' : ''}`;
}

function tooltip({ id, tooltip: content }: PlannedBooking, t: Translate): string | undefined {
  if (!content) {
    return undefined;
  }
  const fields = content.customFields.map(({ name, value }) => `${name}${t('deux_points')}${value}`);
  return [...bookingLines(id, content, t), ...fields].join('\n');
}

function bookingLines(id: number, content: BookingContent, t: Translate): string[] {
  const { hours, participants } = content;
  return [
    hours && `${hours.start}${t('to')}${hours.end}`,
    content.beneficiary,
    content.creator,
    content.type,
    content.showsNumber ? `${t('entryid')}${id}` : content.title,
    content.description,
    participants && `${participants.count}/${participants.max}`,
  ].filter((line) => line !== null);
}
