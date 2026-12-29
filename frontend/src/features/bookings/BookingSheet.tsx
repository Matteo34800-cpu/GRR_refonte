import type { ReactNode } from 'react';
import { Link } from 'react-router';

import { ApiError } from '../../shared/api/client';
import { longDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { BbText } from '../../shared/text/BbText';
import { ContactLink } from '../../shared/ui/ContactLink';
import { Icon } from '../../shared/ui/Dropdown';
import { dayUrl } from '../planning/address';
import { useBooking, useDeleteBooking, type BookingDetails, type DeletionScope, type Person } from './api';
import { AttachmentsSection } from './attachments/AttachmentsSection';
import { useBookingFormat } from './format';
import './bookings.css';
import { LendingForm } from './LendingForm';
import { ModerationForm } from './moderation/ModerationForm';
import { ParticipantsSection } from './participants/ParticipantsSection';
import { SeriesSection } from './SeriesSection';

interface Props {
  id: number;
  /** Planning où revenir après une modification. */
  page: string;
  /** Appelé quand la réservation est supprimée ou modérée. */
  onDone: () => void;
}

/** Fiche d'une réservation, dans une page ou dans une fenêtre. */
export function BookingSheet({ id, page, onDone }: Props) {
  const { t } = useI18n();
  const { data: booking, error } = useBooking(id);
  const deletion = useDeleteBooking(id, onDone);
  if (error) {
    return <ErrorMessage error={error} />;
  }
  if (!booking) {
    return null;
  }

  const editUrl = (params: Record<string, string> = {}) => dayUrl('editentree', booking.start.date, { id, page, ...params });
  const confirmDeletion = (scope: DeletionScope, label: string) => {
    if (window.confirm(`${t('confirmdel')}\n${t(label)}`)) {
      deletion.mutate(scope);
    }
  };

  return (
    <>
      {deletion.error && <ErrorMessage error={deletion.error} />}
      <fieldset>
        <legend style={{ fontSize: '12pt', fontWeight: 'bold' }}>
          {t('entry')}
          {t('deux_points')} <BbText text={booking.title ?? `${t('entryid')}${id}`} />
        </legend>
        <table>
          <tbody>
            <Details booking={booking} />
          </tbody>
        </table>
        {booking.participants && <ParticipantsSection booking={booking} participants={booking.participants} />}
        <AttachmentsSection booking={booking} />
        <Actions booking={booking} editUrl={editUrl} swapUrl={`/echangeresa?id=${id}&page=${page}`} onDelete={() => confirmDeletion('single', 'deleteentry')} />
      </fieldset>
      {booking.series && (
        <SeriesSection series={booking.series} booking={booking} editUrl={editUrl({ edit_type: 'series' })} onDelete={confirmDeletion} />
      )}
      {booking.can.writeConfirmation && (
        <p>
          <button type="button" className="btn btn-primary" onClick={() => window.open(`/pdfgenerator?id=${id}`, '_blank', 'width=960')}>
            {t('Generer_pdf')}
          </button>
        </p>
      )}
      {booking.lending && <LendingForm booking={booking} lending={booking.lending} onDone={onDone} />}
      {booking.can.moderate && <ModerationForm booking={booking} onDone={onDone} />}
    </>
  );
}

function Details({ booking }: { booking: BookingDetails }) {
  const { t, locale } = useI18n();
  const format = useBookingFormat();
  const { id, area, room, start, end, usesPeriods, moderation, can } = booking;
  return (
    <>
      <Row label={t('description')}>
        <BbText text={booking.description} />
      </Row>
      <Row label={t('match_area')}>
        {area.name} <PlanningLink label={area.name} to={dayUrl('semaine_all', start.date, { area: area.id })} />
      </Row>
      <Row label={t('room')}>
        {room.name} <PlanningLink label={room.name} to={dayUrl('semaine', start.date, { room: room.id })} />
      </Row>
      <Row label={t('start_date')}>{format.moment(start, usesPeriods)}</Row>
      <Row label={t('duration')}>{format.duration(booking.duration)}</Row>
      <Row label={t('end_date')} hasColon>
        {format.moment(end, usesPeriods)}
      </Row>
      <Row label={t('type')}>{booking.type}</Row>
      {booking.beneficiary && (
        <Row label={t('reservation_au_nom_de')}>
          <PersonName person={booking.beneficiary} />
        </Row>
      )}
      <Row label={t('created_by')}>
        <PersonName person={booking.creator} />{' '}
        {booking.isBorrowed && (
          <span className="avertissement" title={t('ressource_actuellement_empruntee')}>
            ({t('reservation_en_cours')}) <Icon name="hand" className="icone" />
          </span>
        )}
      </Row>
      <Row label={t('lastupdate')}>
        {format.moment(booking.updated)}{' '}
        {can.seeHistory && (
          <Link to={`/resahistorique?idresa=${id}`} aria-label="Historique">
            <Icon name="timeline" />
          </Link>
        )}
      </Row>
      {booking.customFields.map(({ name, value }) => (
        <Row key={name} label={name}>
          {value}
        </Row>
      ))}
      {booking.isKeyGiven && (
        <Row label={t('clef')}>
          <Icon name="key" className="icone" />
        </Row>
      )}
      {booking.isMailReceived && (
        <Row label={t('courrier')}>
          <Icon name="envelope" />
        </Row>
      )}
      {booking.confirmBefore && (
        <tr>
          <th colSpan={2}>
            <div className="alert alert-danger" role="alert">
              {t('reservation_a_confirmer_au_plus_tard_le')} {longDate(booking.confirmBefore, locale)}
            </div>
          </th>
        </tr>
      )}
      {moderation?.state === 'pending' && (
        <Row label={t('moderation')} className="avertissement">
          {t('en_attente_moderation')}
        </Row>
      )}
      {moderation && moderation.state !== 'pending' && (
        <Row label={t('moderation')}>
          <strong>
            {t(moderation.state === 'accepted' ? 'moderation_acceptee_par' : 'moderation_refusee')} {moderation.moderator}
          </strong>
          {moderation.reason && (
            <>
              <br />({moderation.reason})
            </>
          )}
        </Row>
      )}
    </>
  );
}

function Actions({ booking, editUrl, swapUrl, onDelete }: { booking: BookingDetails; editUrl: (params?: Record<string, string>) => string; swapUrl: string; onDelete: () => void }) {
  const { t } = useI18n();
  const { can } = booking;
  return (
    <div className="booking-actions">
      {can.change && (
        <Link className="btn btn-primary" to={editUrl()}>
          {t('editentry')}
        </Link>
      )}{' '}
      {can.copy && (
        <Link className="btn btn-info" to={editUrl({ copier: 'copier' })}>
          {t('copyentry')}
        </Link>
      )}{' '}
      {can.swap && (
        <Link className="btn btn-warning" to={swapUrl}>
          {t('swapentry')}
        </Link>
      )}{' '}
      {can.delete && (
        <button type="button" className="btn btn-danger" onClick={onDelete}>
          {t('deleteentry')}
        </button>
      )}
    </div>
  );
}

/** @param hasColon l'intitulé traduit contient déjà les deux points */
export function Row({ label, hasColon = false, className, children }: { label: string; hasColon?: boolean; className?: string; children: ReactNode }) {
  const { t } = useI18n();
  return (
    <tr>
      <th scope="row">
        {label}
        {!hasColon && t('deux_points')}
      </th>
      <td className={className}>{children}</td>
    </tr>
  );
}

function PlanningLink({ label, to }: { label: string; to: string }) {
  return (
    <Link to={to} aria-label={label}>
      <Icon name="eye" />
    </Link>
  );
}

export function PersonName({ person: { name, isUnknown, contactUrl } }: { person: Person }) {
  const { t } = useI18n();
  if (contactUrl) {
    return <ContactLink url={contactUrl}>{name}</ContactLink>;
  }
  return isUnknown ? `${t('utilisateur_inconnu')}${name})` : name;
}

export function ErrorMessage({ error }: { error: Error }) {
  const { t } = useI18n();
  return (
    <div className="alert alert-danger" role="alert">
      {t(error.message, error instanceof ApiError ? error.params : {})}
    </div>
  );
}
