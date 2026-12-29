import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';

export type CustomFieldType = 'text' | 'numeric' | 'checkbox' | 'textarea' | 'list';

export interface CustomFieldDetails {
  name: string;
  type: CustomFieldType;
  /** Séparés par « | » ; un « & » devant marque ceux qui sont proposés d'office. */
  choices: string;
  isRequired: boolean;
  isShownInPlanning: boolean;
  isShownInMails: boolean;
  /** Exclut l'affichage dans les plannings et dans les mails. */
  isConfidential: boolean;
  notifiedEmails: string;
}

export interface AreaFields {
  id: number;
  name: string;
  fields: (CustomFieldDetails & { id: number })[];
}

export const useCustomFields = () => useSuspenseQuery({ queryKey: ['admin', 'custom-fields'], queryFn: () => api.get<AreaFields[]>('/admin/custom-fields') }).data;
