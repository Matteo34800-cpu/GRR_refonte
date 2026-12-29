import { useSuspenseQuery } from '@tanstack/react-query';
import { Link } from 'react-router';

import { api } from '../../../shared/api/client';
import { displayMoment } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { Html } from '../../../shared/ui/Html';
import type { Column } from '../../../shared/ui/table/columns';
import { DataTable } from '../../../shared/ui/table/DataTable';
import { Card } from '../form/Card';
import { adminUrl } from '../menu';
import { usePageParams } from '../usePageParams';

interface LoggedMail {
  id: number;
  date: string;
  from: string;
  to: string;
  subject: string;
  bookingId: number | null;
  /** Réponse du serveur de mail, vide si le mail est parti. */
  error: string;
}

const ERROR_LENGTH = 8;

export function MailLogPage() {
  const { t } = useI18n();
  const { p_idlogmail: openedId } = usePageParams('p_idlogmail');
  const { data: mails } = useSuspenseQuery({ queryKey: ['admin', 'mail-log'], queryFn: () => api.get<(LoggedMail & { excerpt: string })[]>('/admin/mail-log') });
  const oldest = mails.at(-1);
  const columns: Column<(typeof mails)[number]>[] = [
    { title: t('date2'), text: ({ date }) => displayMoment(date), sortBy: ({ date }) => date },
    { title: t('mail_de'), text: ({ from }) => from },
    { title: t('mail_a'), text: ({ to }) => to },
    { title: t('mail_sujet'), text: ({ subject }) => subject },
    { title: t('mail_message'), text: ({ excerpt }) => excerpt },
    { title: t('entryid'), text: ({ bookingId }) => String(bookingId ?? '') },
    { title: t('error'), text: ({ error }) => error, render: ({ error }) => error.slice(0, ERROR_LENGTH) },
    {
      title: '',
      isControl: true,
      text: () => '',
      render: ({ id, subject }) => (
        <Link to={`${adminUrl('admin_view_emails')}&p_idlogmail=${id}`} className="btn btn-sm btn-info" aria-label={`${t('mail_message')} : ${subject}`} onClick={() => window.scrollTo(0, 0)}>
          <i className="fa-solid fa-eye" />
        </Link>
      ),
    },
  ];
  return (
    <>
      {openedId !== null && <OpenedMail id={openedId} />}
      <Card className="" icon="list" title={`${t('log_mail')}${oldest ? displayMoment(oldest.date).split(' ')[0] : '-'}`}>
        <DataTable columns={columns} rows={mails} rowKey={({ id }) => id} rowClass={({ error }) => (error ? 'table-danger' : '')} />
      </Card>
    </>
  );
}

function OpenedMail({ id }: { id: number }) {
  const { t } = useI18n();
  const { data: mail } = useSuspenseQuery({
    queryKey: ['admin', 'mail-log', id],
    queryFn: () => api.get<LoggedMail & { html: string; template: string; recipient: number | null }>(`/admin/mail-log/${id}`),
  });
  return (
    <div className={`card card-outline ${mail.error ? 'card-danger' : 'card-success'}`}>
      <div className="card-body p-0">
        <div className="mailbox-read-info">
          <h5>{mail.subject}</h5>
          <h6>
            From: {mail.from}
            <span className="mailbox-read-time float-right">{displayMoment(mail.date)}</span>
          </h6>
          <h6>To: {mail.to}</h6>
        </div>
        {mail.error && (
          <div className="mailbox-controls with-border text-center">
            <span className="mailbox-read-time text-danger">
              {t('error')}: {mail.error}
            </span>
          </div>
        )}
        <Html className="mailbox-read-message" html={mail.html} />
        <div className="mailbox-controls with-border text-center">
          <hr />
          <span className="mailbox-read-time text-info">
            <i>
              template: {mail.template} | type: {mail.recipient} | idresa: {mail.bookingId}
            </i>
          </span>
        </div>
      </div>
    </div>
  );
}
