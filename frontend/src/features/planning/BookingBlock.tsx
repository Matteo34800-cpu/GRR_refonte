import { Fragment, useState, type MouseEvent, type ReactNode } from 'react';
import { Link } from 'react-router';

import type { CalendarDate } from '../../shared/date';
import { useI18n, type Translate } from '../../shared/i18n/i18n';
import { useConfig } from '../../shared/api/config';
import { BbText, plainText } from '../../shared/text/BbText';
import { BookingDialog } from '../bookings/BookingDialog';
import { dayUrl } from './address';
import type { BookingContent, Hours, PlannedBooking } from './api';
import { BookingIcons } from './icons';

const COMPACT_LENGTH = 4;

interface Props {
  booking: PlannedBooking;
  date: CalendarDate;
  /** Planning où revenir après la fiche. */
  page: string;
}

/** Contenu d'une case réservée. Le nom de la ressource s'ajoute dans les plannings qui les mélangent. */
export function BookingBlock({ room, ...props }: Props & { room?: string }) {
  const { t } = useI18n();
  const { id, cell } = props.booking;
  return (
    <BookingLink {...props}>
      {bookingLines(id, cell, t, room).map((line, index) => (
        <Fragment key={index}>
          <BbText text={line} withoutLinks />
          <br />
        </Fragment>
      ))}
      {cell.customFields.map(({ name, value }) => (
        <Fragment key={name}>
          <i>
            {name}
            {t('deux_points')}
            {value}
          </i>
          <br />
        </Fragment>
      ))}
      <BookingIcons booking={props.booking} />
    </BookingLink>
  );
}

/** Premières lettres seulement, pour les plannings où chaque jour est une colonne étroite. */
export function CompactBookingBlock(props: Props) {
  const { t } = useI18n();
  const { id, cell } = props.booking;
  const text = [cell.beneficiary, cell.creator, titleOrNumber(id, cell, t), cell.description].join('');
  return (
    <BookingLink {...props}>
      {plainText(text).slice(0, COMPACT_LENGTH)}
      <br />
      <BookingIcons booking={props.booking} />
    </BookingLink>
  );
}

export function bookingClass({ color, isFull }: PlannedBooking): string {
  return `type${color}${isFull ? ' quota-atteint' : ''}`;
}

function BookingLink({ booking, date, page, children }: Props & { children: ReactNode }) {
  const { t } = useI18n();
  const { bookingsOpenInPopup } = useConfig();
  const [isOpen, setIsOpen] = useState(false);
  if (!booking.canOpen) {
    return children;
  }

  function openInPopup(event: MouseEvent) {
    // Ctrl + clic ouvre toujours la page dans un autre onglet
    if (bookingsOpenInPopup && !event.ctrlKey && !event.metaKey && !event.shiftKey) {
      event.preventDefault();
      setIsOpen(true);
    }
  }

  return (
    <>
      <Link className="lienCellule" title={tooltip(booking, t)} to={dayUrl('vuereservation', date, { id: booking.id, page })} onClick={openInPopup}>
        {children}
      </Link>
      {isOpen && <BookingDialog id={booking.id} page={page} onClose={() => setIsOpen(false)} />}
    </>
  );
}

function tooltip({ id, tooltip: content }: PlannedBooking, t: Translate): string | undefined {
  if (!content) {
    return undefined;
  }
  const fields = content.customFields.map(({ name, value }) => `${name}${t('deux_points')}${value}`);
  return [...bookingLines(id, content, t), ...fields].map(plainText).join('\n');
}

function bookingLines(id: number, content: BookingContent, t: Translate, room: string | null = null): string[] {
  const { hours, participants } = content;
  return [
    hours && hoursLabel(hours, t),
    room,
    content.beneficiary,
    content.creator,
    content.type,
    titleOrNumber(id, content, t),
    content.description,
    participants && `${participants.count}/${participants.max}`,
  ].filter((line) => line !== null);
}

function titleOrNumber(id: number, { showsNumber, title }: BookingContent, t: Translate): string | null {
  return showsNumber ? `${t('entryid')}${id}` : title;
}

/** Des flèches remplacent le début ou la fin quand la réservation déborde sur un autre jour. */
function hoursLabel({ start, end, continuesBefore, continuesAfter }: Hours, t: Translate): string {
  const [before, after] = [continuesBefore ? '<==' : '', continuesAfter ? '==>' : ''];
  if (start === null && end === null) {
    return before + t('all_day2') + after;
  }
  return start === end ? (start ?? '') : `${start ?? before}${t('to')}${end ?? after}`;
}
