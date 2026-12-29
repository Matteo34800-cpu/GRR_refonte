import type { CalendarDate } from '../../shared/date';
import type { RequestFormData } from './api';

export interface RequestValues {
  lastName: string;
  firstName: string;
  email: string;
  phone: string;
  subject: string;
  areaId: string;
  roomId: string;
  date: CalendarDate;
  hour: number;
  minute: number;
  durationHours: string;
  durationMinutes: number;
  captcha: string;
}

export type RequestErrors = Partial<Record<keyof RequestValues, string>>;

/** Dit ce qui manque, avec les mêmes textes que l'ancienne version. */
export function validate(values: RequestValues, form: RequestFormData, t: (key: string) => string): RequestErrors {
  const errors: RequestErrors = {};
  const check = (field: keyof RequestValues, isValid: boolean, message: string) => {
    if (!isValid) {
      errors[field] ??= message;
    }
  };
  const frenchDate = (date: CalendarDate) => date.split('-').reverse().join('/');

  check('lastName', values.lastName.trim() !== '', 'Votre nom est obligatoire');
  check('firstName', values.firstName.trim() !== '', 'Votre prénom est obligatoire');
  check('email', values.email.trim() !== '', 'Ce champ est obligatoire.');
  check('email', /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(values.email.trim()), 'Veuillez fournir une adresse électronique valide.');
  check('phone', values.phone.trim() === '' || /^[0-9 +().-]{6,14}$/.test(values.phone.trim()), 'Numéro de téléphone invalide');
  check('subject', values.subject.trim() !== '', 'Le sujet de votre demande est obligatoire');
  check('areaId', values.areaId !== '', 'Choisissez un domaine');
  check('roomId', values.roomId !== '', 'Choisissez une ressource');
  check('date', values.date !== '', t('date_invalide'));
  check('date', values.date >= form.firstDay, t('begin_bookings') + frenchDate(form.firstDay));
  check('date', values.date <= form.lastDay, t('end_bookings') + frenchDate(form.lastDay));
  check('durationHours', /^\d+$/.test(values.durationHours) && durationOf(values) > 0, 'La durée doit être supérieure à 0');
  check('captcha', !form.needsCaptcha || values.captcha.trim() !== '', 'Ce champ est obligatoire.');
  return errors;
}

/** En minutes. */
export function durationOf({ durationHours, durationMinutes }: RequestValues): number {
  return Number(durationHours) * 60 + durationMinutes;
}
