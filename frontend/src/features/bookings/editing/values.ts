import { rules } from '../repetition';
import type { AreaOptions, BookingFormData, BookingValues, CustomField, RoomOption } from './api';
import { savedDefault } from './defaults';

/** Domaine et ressources choisis : ils décident des champs affichés. Quand il y a plusieurs ressources, la première compte. */
export function selection(form: BookingFormData, roomIds: number[]): { area: AreaOptions; rooms: RoomOption[]; room: RoomOption } {
  const area = form.areas.find(({ rooms }) => rooms.some(({ id }) => id === roomIds[0])) ?? form.areas[0]!;
  const rooms = area.rooms.filter(({ id }) => roomIds.includes(id));
  return { area, rooms, room: rooms[0] ?? area.rooms[0]! };
}

/** @param ownName nom de la personne connectée */
export function initialValues(form: BookingFormData, ownName: string): BookingValues {
  const values: BookingValues = { ...form.values, isAllDay: false, isConfirmed: false, notifiesBeneficiary: true };
  if (form.mode !== 'create') {
    return values;
  }
  const { area, room } = selection(form, values.roomIds);
  const beneficiary = room.canChooseBeneficiary ? form.people.find(({ login }) => login === savedDefault('beneficiary')) : undefined;
  return {
    ...values,
    beneficiary: beneficiary?.login ?? values.beneficiary,
    title: area.title === 'beneficiaryName' ? (beneficiary?.name ?? ownName) : values.title,
  };
}

/** Un seul type : pas de choix à faire. */
export function chosenType(area: AreaOptions, room: RoomOption, values: BookingValues): string {
  const exists = (letter: string | null | undefined) => area.types.some((type) => type.letter === letter);
  if (area.types.length === 1) {
    return area.types[0]!.letter;
  }
  if (values.type !== null) {
    return values.type;
  }
  const saved = room.canChooseBeneficiary ? savedDefault('type') : null;
  return (exists(saved) ? saved : area.defaultType) ?? '';
}

export function customFieldValue(field: CustomField, values: BookingValues): string {
  return values.customFields[field.id] ?? field.default;
}

/** Ce qui décide si la réservation est possible, sans les textes libres. */
export function placePayload(form: BookingFormData, values: BookingValues) {
  const { room } = selection(form, values.roomIds);
  const { roomIds, start, end, duration, isAllDay, confirmBefore, isConfirmed } = values;
  return {
    roomIds,
    start,
    ...(room.asksDuration ? { duration, isAllDay } : { end }),
    confirmBefore,
    isConfirmed,
    ...(room.canChooseBeneficiary ? { beneficiary: values.externalBeneficiary ? undefined : values.beneficiary } : {}),
    ...(values.repetition && room.maxSeriesDays !== 0 ? { repetition: values.repetition, changesSeries: form.mode === 'changeSeries' } : {}),
  };
}

export function savePayload(form: BookingFormData, values: BookingValues) {
  const { area, room } = selection(form, values.roomIds);
  return {
    ...placePayload(form, values),
    ...(room.canChooseBeneficiary && values.externalBeneficiary ? { externalBeneficiary: values.externalBeneficiary } : {}),
    title: values.title,
    description: values.description,
    type: chosenType(area, room, values),
    customFields: Object.fromEntries(area.customFields.map((field) => [field.id, customFieldValue(field, values)])),
    maxParticipants: values.maxParticipants ?? room.defaultMaxParticipants ?? 0,
    ...(room.asksKey ? { isKeyGiven: values.isKeyGiven } : {}),
    ...(form.asksMail ? { isMailReceived: values.isMailReceived } : {}),
    ...(room.asksBorrowing ? { isBorrowed: values.isBorrowed } : {}),
    notifiesBeneficiary: values.notifiesBeneficiary,
  };
}

export type FieldErrors = Partial<Record<string, string>>;

type Translate = (key: string) => string;

/** Erreurs visibles sans interroger le serveur, par nom de champ. */
export function fieldErrors(form: BookingFormData, values: BookingValues, t: Translate): FieldErrors {
  const { area, room } = selection(form, values.roomIds);
  const missing = (what: string) => t('you_have_not_entered') + what;
  const errors: FieldErrors = {};
  const require = (field: string, value: string, message: string) => {
    if (value.trim() === '') {
      errors[field] = message;
    }
  };
  if (room.canChooseBeneficiary && values.externalBeneficiary) {
    require('benef_ext_nom', values.externalBeneficiary.name, missing(t('nom_beneficiaire')));
  }
  if (area.title !== 'optional') {
    require('name', values.title, missing(t('brief_description')));
  }
  if (area.description === 'required') {
    require('description', values.description, missing(t('fulldescription')));
  }
  if (area.types.length > 1) {
    require('type', chosenType(area, room, values), t('choose_a_type'));
  }
  if (values.roomIds.length === 0) {
    errors.rooms = t('choose_a_room');
  }
  for (const field of area.customFields.filter(({ isRequired }) => isRequired)) {
    require(`addon_${field.id}`, customFieldValue(field, values), missing(field.name));
  }
  for (const [name, moment] of [['start', values.start], ...(room.asksDuration ? [] : [['end', values.end]] as const)] as const) {
    require(`${name}_date`, moment.date, t('incomplete_date'));
    if (area.periods === null) {
      require(`${name}_time`, moment.time ?? '', t('heure_invalide'));
    }
  }
  const { repetition } = values;
  if (repetition?.rule === rules.weekly && repetition.weekdays.length === 0) {
    errors.rep_num_weeks = t('choose_a_day');
  }
  if (repetition) {
    require('rep_end_date', repetition.lastDay, t('incomplete_date'));
  }
  return errors;
}
