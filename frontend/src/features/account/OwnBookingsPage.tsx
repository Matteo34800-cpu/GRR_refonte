import { useState } from 'react';
import { Link } from 'react-router';

import { longDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { BbText, plainText } from '../../shared/text/BbText';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { useBookingFormat } from '../bookings/format';
import { useOwnBookings, type OwnBooking } from './api';

const TITLES = ['start_date', 'time', 'duration', 'match_area', 'room', 'sum_by_descrip', 'fulldescription', 'type', 'lastupdate', 'statut'];
const COLORS = { pending: 'orange', refused: 'red', upcoming: 'green', past: 'black' };

export function OwnBookingsPage() {
  const { t } = useI18n();
  const [showsAll, setShowsAll] = useState(false);
  const { data: bookings, error } = useOwnBookings(showsAll);
  return (
    <div>
      <p>{t('resa_menu_explain')}</p>
      <form className="form-inline">
        {[true, false].map((all) => (
          <label key={String(all)} className="radio-inline">
            <input type="radio" name="choix" checked={showsAll === all} onChange={() => setShowsAll(all)} />
            {t(all ? 'resas_toutes' : 'resas_a_venir')}
          </label>
        ))}
      </form>
      {error && <ErrorMessage error={error} />}
      <table className="table-bordered table-condensed">
        <thead>
          <tr>
            {TITLES.map((title) => (
              <th key={title} className="col">
                {t(title)}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>{bookings?.map((booking) => <BookingRow key={booking.id} booking={booking} />)}</tbody>
        <tfoot>
          <tr>
            <td colSpan={TITLES.length}>
              {bookings && <p className="center">{bookings.length === 0 ? t('nothing_found') : `${bookings.length} ${t(bookings.length === 1 ? 'entry_found' : 'entries_found')}`}</p>}
            </td>
          </tr>
        </tfoot>
      </table>
    </div>
  );
}

function BookingRow({ booking }: { booking: OwnBooking }) {
  const { t, locale } = useI18n();
  const format = useBookingFormat();
  const { id, start, duration, area, room, roomDescription, title, description, type, updated, state, isDeleted } = booking;
  return (
    <tr style={{ color: COLORS[state], backgroundColor: isDeleted ? '#FF91A0' : undefined }}>
      <td className="col">{longDate(start.date, locale)}</td>
      <td className="col">{start.time}</td>
      <td className="col">{format.duration(duration)}</td>
      <td className="col" title={roomDescription || undefined}>
        {area}
      </td>
      <td className="col">{room}</td>
      <td className="col">
        <Link to={`/vuereservation?id=${id}`}>{plainText(title) || `${t('entryid')}${id}`}</Link>
      </td>
      <td className="col" style={{ whiteSpace: 'pre-line' }}>
        <BbText text={description} />
      </td>
      <td className="col">{type}</td>
      <td className="col">{format.moment(updated)}</td>
      <td className="col">{isDeleted && <i className="fa fa-trash" role="img" aria-label="Supprimée" />}</td>
    </tr>
  );
}
