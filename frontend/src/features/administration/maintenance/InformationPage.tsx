import { useSuspenseQuery } from '@tanstack/react-query';
import { useState, type ReactNode } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Html } from '../../../shared/ui/Html';

interface Information {
  version: string;
  databaseVersion: string;
  isDatabaseUpToDate: boolean;
  tablePrefix: string;
  latestVersion: string | null;
  searchesUpdates: boolean;
  server: Server | null;
  time: { timestamp: number; php: string; timezone: string; database: string };
  configuration: Record<string, string>;
}

interface Server {
  system: string;
  php: { version: string; isSupported: boolean };
  extensions: { name: string; isLoaded: boolean }[];
  database: { name: string; version: string; isSupported: boolean };
  folders: { path: string; isWritable: boolean }[];
  phpInfoHtml: string;
}

/** Versions et réglages du serveur, à donner pour demander de l'aide. */
export function InformationPage() {
  const { t } = useI18n();
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'information'], queryFn: () => api.get<Information>('/admin/information') });
  const [current, setCurrent] = useState('grr');
  const support = supportText(data, t);
  const tabs: { id: string; title: string; content: ReactNode }[] = [
    { id: 'grr', title: t('admin_infos_onglet_grr'), content: <GrrTab data={data} support={support} /> },
    { id: 'serveur', title: t('admin_infos_onglet_serveur'), content: <ServerTab data={data} /> },
    // Page écrite par PHP lui-même
    ...(data.server ? [{ id: 'infosphp', title: t('admin_infos_onglet_php'), content: <Html className="table-responsive" html={data.server.phpInfoHtml} /> }] : []),
    { id: 'fichierconfig', title: t('admin_infos_onglet_config'), content: <ConfigurationTab configuration={data.configuration} /> },
  ];
  return (
    <div className="card card-primary card-outline card-tabs">
      <div className="card-header p-0 pt-1 border-bottom-0">
        <ul className="nav nav-tabs" role="tablist">
          {tabs.map(({ id, title }) => (
            <li key={id} className="nav-item" role="presentation">
              <button type="button" role="tab" aria-selected={id === current} className={`nav-link ${id === current ? 'active' : 'text-primary'}`} onClick={() => setCurrent(id)}>
                {title}
              </button>
            </li>
          ))}
          <li className="pull-right" role="presentation">
            <button type="button" className="btn btn-info pull-right btn-block btn-sm" onClick={() => void navigator.clipboard.writeText(support)}>
              {t('admin_infos_copier')}
            </button>
          </li>
        </ul>
      </div>
      <div className="card-body" role="tabpanel">
        {tabs.find(({ id }) => id === current)?.content}
      </div>
    </div>
  );
}

function supportText({ version, databaseVersion, server, time }: Information, t: (key: string) => string): string {
  return [
    `${t('num_version')} ${version}`,
    `${t('num_versionbdd')} ${databaseVersion}`,
    ...(server ? [`${t('system')} ${server.system}`, `Version PHP : ${server.php.version}`, `${t('database')} ${server.database.name} => ${server.database.version}`] : []),
    '',
    `Time : ${time.timestamp}`,
    `Timezone : ${time.timezone}`,
  ].join('\n');
}

function GrrTab({ data, support }: { data: Information; support: string }) {
  const { t } = useI18n();
  return (
    <ul className="list-group list-group-unbordered">
      <Row label={t('num_version')}>{data.version}</Row>
      <Row label={t('num_versionbdd')}>{data.databaseVersion}</Row>
      <Row label={t('prefixe')}>{data.tablePrefix}</Row>
      <Row label={t('maj_bdd')}>{data.isDatabaseUpToDate ? t('admin_msg_maj_bdd_aucune') : t('maj_bdd_not_update')}</Row>
      <Row label={t('maj_recherche_grr')}>
        <Update data={data} />
      </Row>
      <li className="list-group-item">
        <p className="col col-sm-6">
          <b>{t('admin_infos_support')}</b> <i>{t('admin_infos_support_explain')}</i> :
        </p>
        <textarea readOnly rows={8} cols={60} aria-label={t('admin_infos_support')} value={support} />
      </li>
    </ul>
  );
}

function Update({ data: { version, latestVersion, searchesUpdates } }: { data: Information }) {
  const { t } = useI18n();
  if (!searchesUpdates) {
    return t('maj_recherche_desactive');
  }
  if (latestVersion === null) {
    return t('maj_impossible_rechercher');
  }
  return latestVersion === version ? t('maj_dispo_aucune') : `${t('maj_dispo')} (${latestVersion})`;
}

function ServerTab({ data: { server, time } }: { data: Information }) {
  const { t } = useI18n();
  return (
    <ul className="list-group list-group-unbordered">
      {server && (
        <>
          <Row label={t('system')}>{server.system}</Row>
          <Row label={t('admin_infos_version_php')}>
            <Badge isGood={server.php.isSupported}>{server.php.version}</Badge>
          </Row>
          {server.extensions.map(({ name, isLoaded }) => (
            <Row key={name} label={`PHP ${name}`}>
              <Badge isGood={isLoaded}>{capitalize(t(isLoaded ? 'YES' : 'NO'))}</Badge>
            </Row>
          ))}
          <Row label={t('database')}>{server.database.name}</Row>
          <Row label={t('admin_infos_version_bdd')}>
            <Badge isGood={server.database.isSupported}>{server.database.version}</Badge>
          </Row>
          <Title>{t('admin_infos_dossiers')}</Title>
          {server.folders.map(({ path, isWritable }) => (
            <Row key={path} label={`${t('admin_infos_droits_dossier')} "${path}"`}>
              <Badge isGood={isWritable}>{t('admin_infos_ecriture')}</Badge>
            </Row>
          ))}
        </>
      )}
      <Title>{t('admin_infos_temps')}</Title>
      <Row label={t('admin_infos_time')}>{time.timestamp}</Row>
      <Row label={t('admin_infos_date_heure_php')}>{time.php}</Row>
      <Row label={t('admin_infos_fuseau')}>{time.timezone}</Row>
      <Row label={t('admin_infos_date_heure_sql')}>{time.database}</Row>
    </ul>
  );
}

function ConfigurationTab({ configuration }: { configuration: Record<string, string> }) {
  return (
    <ul className="list-group list-group-unbordered">
      {Object.entries(configuration).map(([name, value]) => (
        <Row key={name} label={name}>
          {value}
        </Row>
      ))}
    </ul>
  );
}

function Row({ label, children }: { label: string; children: ReactNode }) {
  return (
    <li className="list-group-item">
      <div className="row">
        <p className="col col-sm-6">{label}</p>
        <b>{children}</b>
      </div>
    </li>
  );
}

function Title({ children }: { children: ReactNode }) {
  return (
    <li className="list-group-item">
      <b className="col col-sm-12">{children}</b>
    </li>
  );
}

function Badge({ isGood, children }: { isGood: boolean; children: ReactNode }) {
  return <small className={`badge pull-left ${isGood ? 'bg-green' : 'bg-red'}`}>{children}</small>;
}

const capitalize = (text: string) => text.charAt(0).toUpperCase() + text.slice(1).toLowerCase();
