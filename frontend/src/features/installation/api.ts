import { useMutation, useQueryClient, useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';

export interface Installation {
  state: 'missing' | 'unreachable' | 'outdated' | 'tables_missing' | 'settings_missing' | 'installed';
  missingTables: string[];
  version: string;
  locale: string;
  locales: { code: string; name: string }[];
  texts: Record<string, string>;
  server: Server | null;
}

export interface Server {
  connectionFile: { name: string; isWritable: boolean };
  php: { version: string; minimum: string };
  minimumMysql: string;
  minimumMariaDb: string;
  extensions: { name: string; isLoaded: boolean }[];
  folders: { path: string; isWritable: boolean }[];
  timezone: string;
  timezones: string[];
}

export interface Connection {
  host: string;
  port: number;
  user: string;
  password: string;
  database: string;
  tablePrefix: string;
}

export interface NewSite {
  company: string;
  url: string;
  webmasterEmail: string;
  supportEmail: string;
  locale: string;
  timezone: string;
  email: string;
  password: string;
}

/** Sans langue demandée, celle du navigateur. L'état lu au départ reste valable jusqu'à la fin de l'assistant. */
export function useInstallation(locale: string | null) {
  return useSuspenseQuery({
    queryKey: ['installation', locale],
    queryFn: () => api.get<Installation>(`/installation${locale ? `?langue=${encodeURIComponent(locale)}` : ''}`),
    staleTime: Infinity,
  }).data;
}

export const useDatabases = () => useMutation({ mutationFn: (connection: Connection) => api.post<{ host: string; databases: string[] }>('/installation/databases', connection) });

export const useDatabaseChoice = () => useMutation({ mutationFn: (choice: { connection: Connection; isNew: boolean }) => api.post<void>('/installation/database', choice) });

export const useInstall = () => useMutation({ mutationFn: (request: { connection: Connection; site: NewSite }) => api.post<void>('/installation', request) });

export interface Upgrade {
  isNeeded: boolean;
  version: string;
  newVersion: string;
  locale: string;
  texts: Record<string, string>;
}

const UPGRADE = ['installation', 'upgrade'];

export const useUpgradeState = () => useSuspenseQuery({ queryKey: UPGRADE, queryFn: () => api.get<Upgrade>('/installation/update') }).data;

export function useUpgrade() {
  const client = useQueryClient();
  return useMutation({ mutationFn: () => api.post<void>('/installation/update'), onSuccess: () => client.invalidateQueries({ queryKey: UPGRADE }) });
}
