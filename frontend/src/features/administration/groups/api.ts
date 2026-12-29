import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';

export interface GroupDetails {
  name: string;
  description: string;
  /** Garde ses droits mais n'est plus proposé. */
  isArchived: boolean;
}

export interface GroupRow extends GroupDetails {
  id: number;
  memberCount: number;
}

export interface GroupForm extends GroupDetails {
  members: string[];
  people: { login: string; name: string; isActive: boolean }[];
  /** Seul un administrateur change les membres d'un groupe qui administre quelque chose. */
  canChangeMembers: boolean;
}

export const useGroups = () => useSuspenseQuery({ queryKey: ['admin', 'groups'], queryFn: () => api.get<GroupRow[]>('/admin/groups') }).data;
export const useGroup = (id: number) => useSuspenseQuery({ queryKey: ['admin', 'groups', id], queryFn: () => api.get<GroupForm>(`/admin/groups/${id}`) }).data;
