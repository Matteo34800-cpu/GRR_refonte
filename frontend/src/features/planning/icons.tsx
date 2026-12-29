import { useI18n } from '../../shared/i18n/i18n';
import { longDate } from '../../shared/date';
import { Icon } from '../../shared/ui/Dropdown';
import type { LegendIcon, PlannedBooking } from './api';

/** Icônes des réservations : un seul endroit pour les cases et pour la légende. */
export const planningIcons: Record<LegendIcon, { icon: string; label: string; className?: string }> = {
  borrowed: { icon: 'hand', label: 'legende_icone_empruntee' },
  toConfirm: { icon: 'flag', label: 'legende_icone_option', className: 'planning-icon-option' },
  moderation: { icon: 'clock', label: 'legende_icone_moderation' },
  key: { icon: 'key', label: 'legende_icone_cle' },
  mailReceived: { icon: 'envelope', label: 'legende_icone_courrier_recu' },
  mailExpected: { icon: 'hourglass-half', label: 'legende_icone_courrier_attente' },
  participant: { icon: 'person', label: 'legende_icone_participe' },
  attachment: { icon: 'paperclip', label: 'legende_icone_piece_jointe' },
  closed: { icon: 'xmark', label: 'legende_icone_impossible', className: 'planning-icon-closed' },
};

export function PlanningIcon({ name, title }: { name: LegendIcon; title?: string }) {
  const { t } = useI18n();
  const { icon, label, className = 'icone' } = planningIcons[name];
  return (
    <span title={title ?? t(label)}>
      <Icon name={icon} className={className} />{' '}
    </span>
  );
}

export function BookingIcons({ booking }: { booking: PlannedBooking }) {
  const { t, locale } = useI18n();
  const { confirmBefore, isMailReceived } = booking;
  return (
    <>
      {booking.isBorrowed && <PlanningIcon name="borrowed" title={t('ressource_actuellement_empruntee')} />}
      {confirmBefore !== null && (
        <PlanningIcon
          name="toConfirm"
          title={`${t('reservation_a_confirmer_au_plus_tard_le')} ${longDate(new Date(confirmBefore * 1000), locale)}`}
        />
      )}
      {booking.awaitsModeration && <PlanningIcon name="moderation" title={t('en_attente_moderation')} />}
      {booking.isKeyGiven && <PlanningIcon name="key" />}
      {isMailReceived !== null && <PlanningIcon name={isMailReceived ? 'mailReceived' : 'mailExpected'} />}
      {booking.isParticipant && <PlanningIcon name="participant" />}
      {booking.hasAttachment && <PlanningIcon name="attachment" />}
    </>
  );
}
