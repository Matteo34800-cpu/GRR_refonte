import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Column } from '../../../shared/ui/table/columns';
import { DataTable } from '../../../shared/ui/table/DataTable';
import { Card } from '../form/Card';
import { useSave } from '../form/useSave';

interface Person {
  login: string;
  name: string;
  email: string;
  /** Les autres ont été identifiés par un service externe, qui les reconnecterait. */
  isLocal: boolean;
}

interface Session {
  login: string;
  name: string;
  start: string;
  end: string;
  /** Null sur un site de démonstration, comme les deux suivants. */
  ip: string | null;
  userAgent: string | null;
  referer: string | null;
  state: 'open' | 'closed' | 'expired';
}

export function ConnectionLogPage() {
  const { t } = useI18n();
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'connections'], queryFn: () => api.get<{ connected: Person[]; sessions: Session[] }>('/admin/connections') });
  const disconnect = useSave((login: string) => api.delete(`/admin/connections/${encodeURIComponent(login)}`));
  const hidden = t('demo_info_cache');
  const people: Column<Person>[] = [
    { title: t('login_name'), text: ({ login }) => login },
    { title: t('names'), text: ({ name }) => name },
    {
      title: t('send_a_mail'),
      isControl: true,
      text: () => '',
      render: ({ email }) => (
        <a href={`mailto:${email}`} className="btn btn-info btn-sm" aria-label={`${t('send_a_mail')} : ${email}`}>
          <i className="icon fa fa-envelope" />
        </a>
      ),
    },
    {
      title: t('action'),
      isControl: true,
      text: () => '',
      render: ({ login, isLocal }) =>
        isLocal && (
          <button type="button" className="btn btn-link btn-sm p-0" onClick={() => disconnect.mutate(login)}>
            {t('disconnect2')}
          </button>
        ),
    },
  ];
  const sessions: Column<Session>[] = [
    { title: t('login_name'), text: ({ login }) => login },
    { title: t('names'), text: ({ name }) => name },
    { title: t('begining_of_session'), text: ({ start }) => start },
    { title: t('end_of_session'), text: ({ end }) => end },
    { title: t('ip_adress'), text: ({ ip }) => ip ?? hidden },
    { title: t('navigator'), text: ({ userAgent }) => userAgent ?? hidden },
    { title: t('referer'), text: ({ referer }) => referer ?? hidden },
  ];
  const oldest = data.sessions.at(-1)?.start.slice(0, 10).split('-').reverse().join('/');
  return (
    <>
      <Card className="" icon="person-arrow-down-to-line" title={t('users_connected')}>
        <DataTable columns={people} rows={data.connected} rowKey={({ login }) => login} />
      </Card>
      <Card className="" icon="list" title={`${t('log')}${oldest ?? ''}`}>
        <p>{t('msg_explain_log')}</p>
        <DataTable columns={sessions} rows={data.sessions} rowKey={({ login, start }) => `${login} ${start}`} rowClass={({ state }) => (state === 'open' ? 'table-success' : '')} initialPageSize={25} />
      </Card>
    </>
  );
}
