import type { ReactNode } from 'react';
import { Link } from 'react-router';

import { formatDateTime } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { ErrorMessage } from '../../../shared/ui/ErrorMessage';
import { Html } from '../../../shared/ui/Html';
import { isAdministration } from '../../../shared/ui/ThemeStyles';
import { useBookingFormat } from '../../bookings/format';
import { adminUrl, useAdminMenu } from '../menu';
import { useWidget, type BookingSummary, type WidgetContents } from './api';

interface WidgetDefinition {
  title: string;
  icon: string;
  content: () => ReactNode;
}

/** Affiche un bloc une fois son contenu arrivé : un bloc lent ne retarde pas les autres. */
function withContent<Id extends keyof WidgetContents>(id: Id, Content: (props: { data: WidgetContents[Id] }) => ReactNode) {
  return function Widget() {
    const { data, error } = useWidget(id);
    if (error) {
      return <ErrorMessage error={error} />;
    }
    return data === undefined ? <div className="card-body" /> : <Content data={data} />;
  };
}

const bookingUrl = (id: number) => `/vuereservation?id=${id}`;

function NoData() {
  const { t } = useI18n();
  return <p className="text-muted mb-0">{t('tdb_aucune_donnee')}</p>;
}

const SHORTCUTS = [
  { page: 'admin_nettoyage_bdd', icon: 'floppy-disk', label: 'Backup' },
  { page: 'admin_page_generale', icon: 'sliders', label: 'admin_menu_page_generale' },
  { page: 'admin_room', icon: 'sitemap', label: 'admin_room' },
  { page: 'admin_page_reservation', icon: 'calendar-check', label: 'admin_menu_page_reservation' },
  { page: 'admin_user', icon: 'users', label: 'admin_user' },
  { page: 'admin_view_connexions', icon: 'right-to-bracket', label: 'admin_view_connexions' },
  { page: 'admin_view_emails', icon: 'envelope', label: 'admin_view_emails' },
];

function Shortcuts() {
  const { t } = useI18n();
  const { pages } = useAdminMenu();
  return (
    <div className="card-body">
      <div className="tdb-raccourcis">
        {SHORTCUTS.filter(({ page }) => pages.includes(page)).map(({ page, icon, label }) => (
          <Link key={page} to={adminUrl(page)} className="btn btn-outline-secondary">
            <i className={`fa-solid fa-${icon} mr-1`} />
            {t(label)}
          </Link>
        ))}
      </div>
    </div>
  );
}

function KeyFigures({ data }: { data: WidgetContents['chiffres'] }) {
  const { t } = useI18n();
  const figures = [
    { icon: 'users text-success', value: data.connected, total: data.users, label: 'users_connected', page: 'admin_view_connexions' },
    { icon: 'calendar-day text-primary', value: data.bookingsToday, label: 'tdb_resas_jour' },
    { icon: `list-check ${data.toDo > 0 ? 'text-warning' : 'text-secondary'}`, value: data.toDo, label: 'a_traiter', url: '/moderationsliste' },
    { icon: `triangle-exclamation ${data.warnings > 0 ? 'text-danger' : 'text-success'}`, value: data.warnings, label: 'admin_accueil_anomalies' },
  ];
  return (
    <div className="card-body">
      <div className="row g-3">
        {figures.map(({ icon, value, total, label, page, url }) => {
          const content = (
            <>
              <i className={`fa-solid fa-${icon}`} />
              <span>
                <span className="tdb-nombre d-block">
                  {value} {total !== undefined && <small className="text-muted">/ {total}</small>}
                </span>
                <span className="tdb-libelle">{t(label)}</span>
              </span>
            </>
          );
          return (
            <div key={label} className="col-6 col-xl-3">
              {page && (
                <Link className="tdb-chiffre" to={adminUrl(page)}>
                  {content}
                </Link>
              )}
              {url && (
                <Link className="tdb-chiffre" to={url} reloadDocument>
                  {content}
                </Link>
              )}
              {!page && !url && <div className="tdb-chiffre">{content}</div>}
            </div>
          );
        })}
      </div>
    </div>
  );
}

function ToDo({ data }: { data: WidgetContents['atraiter'] }) {
  const { t } = useI18n();
  const items = [
    { count: data.moderations, label: 'admin_accueil_a_moderer', icon: 'bell', url: '/moderationsliste' },
    { count: data.bookingRequests, label: 'demande_resa_titre', icon: 'envelope-open-text', url: '/moderationsliste' },
    { count: data.accountRequests, label: 'demande_compte_titre', icon: 'user-plus', url: adminUrl('admin_user_demandes') },
  ].filter(({ count }) => count !== null);
  return (
    <div className="list-group list-group-flush">
      {items.map(({ count, label, icon, url }) => (
        <Link key={label} to={url} reloadDocument={!isAdministration(url)} className="list-group-item list-group-item-action d-flex align-items-center gap-3">
          <i className={`fa-solid fa-${icon} fa-fw ${count ? 'text-warning' : 'text-secondary'}`} />
          <span className={`flex-grow-1 ${count ? '' : 'text-muted'}`}>{t(label)}</span>
          <span className={`badge badge-pill ${count ? 'badge-warning' : 'badge-light border'}`}>{count}</span>
        </Link>
      ))}
      {items.length === 0 && <div className="list-group-item text-muted">{t('tdb_aucune_donnee')}</div>}
    </div>
  );
}

function Warnings({ data }: { data: WidgetContents['anomalies'] }) {
  const { t } = useI18n();
  return (
    <ul className="list-group list-group-flush">
      {data.map(({ severity, message, action, page }) => (
        <li key={message} className="list-group-item d-flex align-items-center gap-3">
          <i className={`fa-solid fa-${severity === 'danger' ? 'circle' : 'triangle'}-exclamation fa-fw text-${severity}`} />
          <span className="flex-grow-1 text-break">{t(message)}</span>
          {action && page && (
            <Link to={page.startsWith('https:') ? page : adminUrl(page)} className={`btn btn-sm btn-outline-${severity} text-nowrap`}>
              {t(action)}
            </Link>
          )}
        </li>
      ))}
      {data.length === 0 && (
        <li className="list-group-item d-flex align-items-center gap-3">
          <i className="fa-solid fa-circle-check fa-fw text-success" />
          <span>{t('admin_accueil_aucune_anomalie')}</span>
        </li>
      )}
    </ul>
  );
}

/** Pastille du titre. */
export function WarningCount() {
  const { data = [] } = useWidget('anomalies');
  return data.length > 0 && <span className="badge badge-pill badge-danger">{data.length}</span>;
}

function Version({ data: { installed, latest } }: { data: WidgetContents['version'] }) {
  const { t } = useI18n();
  const icon = !latest ? 'circle-info text-secondary' : latest === installed ? 'circle-check text-success' : 'circle-arrow-up text-warning';
  return (
    <div className="card-body d-flex align-items-center gap-3">
      <i className={`fa-solid fa-${icon} fa-2x`} />
      <div className="flex-grow-1">
        <div>
          <span className="text-muted">{t('tdb_version_installee')}</span> <strong>{installed}</strong>
        </div>
        {latest && (
          <div>
            <span className="text-muted">{t('tdb_version_derniere')}</span> <strong>{latest}</strong>
          </div>
        )}
      </div>
      <Link to={adminUrl('admin_infos')} className="btn btn-sm btn-outline-secondary">
        {t('num_version_title')}
      </Link>
    </div>
  );
}

function News({ data: { html } }: { data: WidgetContents['actualites'] }) {
  // HTML nettoyé par l'API
  return html ? (
    <Html className="card-body" html={html} />
  ) : (
    <div className="card-body">
      <NoData />
    </div>
  );
}

function SeeBooking({ id }: { id: number }) {
  return (
    <td className="text-right pr-3">
      <Link to={bookingUrl(id)} aria-label={`Réservation ${id}`} reloadDocument>
        <i className="fa-solid fa-eye" />
      </Link>
    </td>
  );
}

function EmptyRow({ columns }: { columns: number }) {
  return (
    <tr>
      <td colSpan={columns} className="pl-3">
        <NoData />
      </td>
    </tr>
  );
}

function Moderation({ data }: { data: BookingSummary[] }) {
  const { t } = useI18n();
  const { moment } = useBookingFormat();
  return (
    <div className="card-body p-0">
      <table className="table table-sm table-hover mb-0">
        <thead>
          <tr>
            <th className="pl-3">{t('room')}</th>
            <th>{t('start_date')}</th>
            <th>{t('created_by')}</th>
            <th>{t('nom_beneficiaire')}</th>
            <th />
          </tr>
        </thead>
        <tbody>
          {data.map(({ id, room, start, creator, beneficiary }) => (
            <tr key={id}>
              <td className="pl-3">{room}</td>
              <td>{moment(start)}</td>
              <td>{creator}</td>
              <td>{beneficiary}</td>
              <SeeBooking id={id} />
            </tr>
          ))}
          {data.length === 0 && <EmptyRow columns={5} />}
        </tbody>
      </table>
    </div>
  );
}

function NextBookings({ data }: { data: BookingSummary[] }) {
  const { t } = useI18n();
  const { moment } = useBookingFormat();
  return (
    <div className="card-body p-0">
      <table className="table table-sm table-hover mb-0">
        <tbody>
          {data.map(({ id, room, start, title, beneficiary, isPending }) => (
            <tr key={id}>
              <td className="text-nowrap pl-3">{moment(start)}</td>
              <td>{room}</td>
              <td>
                {title}
                {beneficiary && <span className="text-muted"> — {beneficiary}</span>}
                {isPending && <i className="fa-solid fa-bell text-warning ml-1" title={t('admin_accueil_a_moderer')} />}
              </td>
              <SeeBooking id={id} />
            </tr>
          ))}
          {data.length === 0 && <EmptyRow columns={4} />}
        </tbody>
      </table>
    </div>
  );
}

const shortDate = (date: string) => date.split('-').reverse().slice(0, 2).join('/');

function Activity({ data }: { data: WidgetContents['activite'] }) {
  const { t } = useI18n();
  const highest = Math.max(...data.map(({ count }) => count), 1);
  return (
    <div className="card-body">
      <p className="mb-2">
        <span className="tdb-total font-weight-bold">{data.reduce((sum, { count }) => sum + count, 0)}</span> <span className="text-muted">{t('tdb_activite_total')}</span>
      </p>
      <div className="tdb-barres" role="img" aria-label={t('tdb_w_activite')}>
        {data.map(({ date, count }) => (
          <div key={date} className="tdb-barre" style={{ height: `${(count * 100) / highest}%` }} title={`${shortDate(date)} : ${count}`} />
        ))}
      </div>
      <div className="tdb-barres-legende">
        <span>{shortDate(data[0]?.date ?? '')}</span>
        <span>{shortDate(data.at(-1)?.date ?? '')}</span>
      </div>
    </div>
  );
}

function TopRooms({ data: { month, rooms } }: { data: WidgetContents['topressources'] }) {
  const highest = rooms[0]?.count ?? 1;
  return (
    <div className="card-body">
      <p className="small text-muted mb-2">{month.split('-').reverse().join('/')}</p>
      {rooms.map(({ name, count }, index) => (
        <div key={index} className="mb-2">
          <div className="d-flex justify-content-between small">
            <span>{name}</span>
            <span className="font-weight-bold">{count}</span>
          </div>
          <div className="progress" style={{ height: 6 }}>
            <div className="progress-bar" style={{ width: `${(count * 100) / highest}%` }} />
          </div>
        </div>
      ))}
      {rooms.length === 0 && <NoData />}
    </div>
  );
}

function Mails({ data }: { data: WidgetContents['mails'] }) {
  const { t } = useI18n();
  return (
    <>
      <div className="card-body p-0">
        <div className="list-group list-group-flush">
          {data.map(({ id, date, to, subject, hasFailed }) => (
            <Link key={id} to={`${adminUrl('admin_view_emails')}&p_idlogmail=${id}`} className="list-group-item list-group-item-action d-flex align-items-center gap-3">
              <i className={`fa-solid fa-fw ${hasFailed ? 'fa-circle-xmark text-danger' : 'fa-circle-check text-success'}`} />
              <span className="flex-grow-1 text-truncate">
                <span className="d-block text-truncate">{subject}</span>
                <small className="text-muted">{to}</small>
              </span>
              <small className="text-muted text-nowrap">{formatDateTime(date).replace(/\/\d{4}/, '')}</small>
            </Link>
          ))}
          {data.length === 0 && <div className="list-group-item text-muted">{t('tdb_aucune_donnee')}</div>}
        </div>
      </div>
      <SeeAll page="admin_view_emails" />
    </>
  );
}

function Connections({ data }: { data: WidgetContents['connexions'] }) {
  const { t } = useI18n();
  return (
    <>
      <div className="card-body p-0">
        <table className="table table-sm mb-0">
          <thead>
            <tr>
              <th className="pl-3" style={{ width: 10 }} />
              <th>{t('login_name')}</th>
              <th>{t('begining_of_session')}</th>
            </tr>
          </thead>
          <tbody>
            {data.map(({ login, start, isOpen }, index) => (
              <tr key={index}>
                <td className="pl-3">
                  <i className={`fa-solid fa-circle ${isOpen ? 'text-success' : 'text-secondary'}`} style={{ fontSize: '.6rem' }} />
                </td>
                <td>{login}</td>
                <td>{start}</td>
              </tr>
            ))}
            {data.length === 0 && <EmptyRow columns={3} />}
          </tbody>
        </table>
      </div>
      <SeeAll page="admin_view_connexions" />
    </>
  );
}

function SeeAll({ page }: { page: string }) {
  const { t } = useI18n();
  return (
    <div className="card-footer text-right">
      <Link to={adminUrl(page)} className="small">
        {t(page)} <i className="fa-solid fa-arrow-right" />
      </Link>
    </div>
  );
}

/** Blocs du tableau de bord. Pour en ajouter un : ici, dans Widget.php et dans WidgetData.php. */
export const WIDGETS: Record<string, WidgetDefinition> = {
  raccourcis: { title: 'tdb_w_raccourcis', icon: 'bolt', content: Shortcuts },
  chiffres: { title: 'tdb_w_chiffres', icon: 'gauge-high', content: withContent('chiffres', KeyFigures) },
  atraiter: { title: 'a_traiter', icon: 'list-check', content: withContent('atraiter', ToDo) },
  anomalies: { title: 'admin_accueil_anomalies', icon: 'triangle-exclamation', content: withContent('anomalies', Warnings) },
  version: { title: 'num_version_title', icon: 'code-branch', content: withContent('version', Version) },
  actualites: { title: 'admin_accueil_actualites', icon: 'newspaper', content: withContent('actualites', News) },
  moderation: { title: 'admin_accueil_a_moderer', icon: 'bell', content: withContent('moderation', Moderation) },
  activite: { title: 'tdb_w_activite', icon: 'chart-column', content: withContent('activite', Activity) },
  topressources: { title: 'tdb_w_top_ressources', icon: 'ranking-star', content: withContent('topressources', TopRooms) },
  prochaines: { title: 'tdb_w_prochaines', icon: 'calendar-day', content: withContent('prochaines', NextBookings) },
  mails: { title: 'tdb_w_mails', icon: 'envelope', content: withContent('mails', Mails) },
  connexions: { title: 'admin_accueil_dernieres_connexions', icon: 'right-to-bracket', content: withContent('connexions', Connections) },
};
