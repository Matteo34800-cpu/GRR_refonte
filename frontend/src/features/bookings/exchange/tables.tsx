import { useI18n } from '../../../shared/i18n/i18n';
import { BbText } from '../../../shared/text/BbText';
import { useBookingFormat } from '../format';
import type { ExchangeableBooking, MovedBooking, Place } from './api';

/** Une réservation, et la place qu'elle prendrait. */
export function BeforeAfter({ booking, isMain = false }: { booking: MovedBooking; isMain?: boolean }) {
  const { t } = useI18n();
  return (
    <table className="table table-bordered exchange-preview">
      <thead>
        <tr>
          <Headings />
        </tr>
      </thead>
      <tbody>
        <tr className={isMain ? 'info' : undefined}>
          <Cells booking={booking} />
        </tr>
        <tr className="fw-bold">
          <td>{t('swap_entry_apres')}</td>
          <PlaceCells place={booking.after} usesPeriods={booking.usesPeriods} />
          <td colSpan={2} />
        </tr>
      </tbody>
    </table>
  );
}

export function Headings() {
  const { t } = useI18n();
  return ['description', 'date', 'fin_reservation', 'room', 'sum_by_creator', 'type'].map((key) => <th key={key}>{t(key)}</th>);
}

export function Cells({ booking }: { booking: ExchangeableBooking }) {
  return (
    <>
      <td>
        {booking.title}
        <br />
        <i>
          <BbText text={booking.description} />
        </i>
      </td>
      <PlaceCells place={booking} usesPeriods={booking.usesPeriods} />
      <td>{booking.beneficiary}</td>
      <td className={`type${booking.color}`}>{booking.type}</td>
    </>
  );
}

function PlaceCells({ place, usesPeriods }: { place: Place; usesPeriods: boolean }) {
  const format = useBookingFormat();
  return (
    <>
      <td>{format.moment(place.start, usesPeriods)}</td>
      <td>{format.moment(place.end, usesPeriods)}</td>
      <td>{place.room}</td>
    </>
  );
}
