import { today } from '../../shared/date';
import { dayUrl, usePlanningAddress } from '../planning/address';
import { isRoomView, type PlanningView } from '../planning/views';
import { useBooking } from './api';

/** Adresse du planning où se trouve une réservation. */
export function usePlanningUrl(id: number, page: string): string {
  const { date } = usePlanningAddress();
  const { data: booking } = useBooking(id);
  if (!booking) {
    return '/';
  }
  const target: Record<string, number> = isRoomView(page as PlanningView) ? { room: booking.room.id } : { area: booking.area.id };
  return dayUrl(page, date ?? booking.start.date ?? today(), target);
}
