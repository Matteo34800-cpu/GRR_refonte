import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';

export interface ModuleRow {
  id: string;
  name: string;
  summary: string;
  version: string;
  author: string;
  licence: string;
  isInstalled: boolean;
  isActive: boolean;
  hasSettings: boolean;
}

export interface ModuleField {
  name: string;
  kind: 'text' | 'toggle' | 'secret';
  label: string;
  help: string;
  /** Nulle pour un secret, qui n'est jamais montré. */
  value: string | null;
  hasStored: boolean;
}

export const moduleUrl = (id: string) => `/admin/modules/${encodeURIComponent(id)}`;

export function useModules(): ModuleRow[] {
  return useSuspenseQuery({ queryKey: ['admin', 'modules'], queryFn: () => api.get<ModuleRow[]>('/admin/modules') }).data;
}

export function useModuleSettings(id: string) {
  return useSuspenseQuery({ queryKey: ['admin', 'modules', id], queryFn: () => api.get<{ name: string; fields: ModuleField[] }>(`${moduleUrl(id)}/settings`) }).data;
}
