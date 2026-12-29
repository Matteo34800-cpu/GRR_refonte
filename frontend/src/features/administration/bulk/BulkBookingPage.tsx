import { useMutation, useQueryClient, useSuspenseQuery } from '@tanstack/react-query';
import { useState, type FormEvent, type ReactNode } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { DayCheckbox } from '../calendars/DayCheckbox';
import { MonthTables } from '../calendars/MonthTables';
import { useCheckedDays } from '../calendars/useCheckedDays';
import { WeekdayShortcuts } from '../calendars/WeekdayShortcuts';
import { CheckboxList } from '../form/CheckboxList';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { FormRow, RadioChoices, SelectField, TextField } from '../form/fields';
import { useForm, type Form } from '../form/useForm';
import { useToasts } from '../toast';
import { HoursFields } from './HoursFields';
import { commonTypes, hoursKind, type BulkArea, type BulkChoices, type Operation } from './operation';

const ACTIONS = 1;
const ROOMS = 2;
const DAYS = 3;
const RESULT = 4;
const MAX_TITLE_LENGTH = 80;

const actionName = (isDeletion: boolean) => (isDeletion ? 'suppression' : 'resa');

/** Réserver ou libérer le même horaire sur beaucoup de journées et de ressources, en quatre étapes. */
export function BulkBookingPage() {
  const { t } = useI18n();
  const toasts = useToasts();
  const queryClient = useQueryClient();
  const { data: choices } = useSuspenseQuery({ queryKey: ['admin', 'bulk-booking'], queryFn: () => api.get<BulkChoices>('/admin/bulk-booking') });
  const blank: Operation = {
    isDeletion: false, areas: [], rooms: [], beneficiary: choices.defaultBeneficiary, title: '', description: '', type: '', startTime: '', endTime: '', firstPeriod: 0, lastPeriod: 0,
  };
  const form = useForm(blank);
  const days = useCheckedDays([]);
  const [step, setStep] = useState(ACTIONS);
  const [isConfirming, setIsConfirming] = useState(false);
  const { values, change } = form;
  const chosenAreas = choices.areas.filter(({ id }) => values.areas.includes(id));
  // Une ressource cochée puis dont le domaine est retiré ne compte plus
  const rooms = chosenAreas.flatMap((area) => area.rooms.map(({ id }) => id)).filter((id) => values.rooms.includes(id));
  const concernedAreas = chosenAreas.filter((area) => area.rooms.some(({ id }) => rooms.includes(id)));

  const run = useMutation({
    mutationFn: () => api.post<{ created: number; deleted: number }>('/admin/bulk-booking', { ...values, rooms, days: days.list() }),
    onSuccess: () => {
      setStep(RESULT);
      return queryClient.invalidateQueries();
    },
    onError: toasts.failed,
  });

  function submit(event: FormEvent) {
    event.preventDefault();
    if (step === ACTIONS && chosenAreas.length === 0) {
      toasts.show('error', t('admin_reservation_bloc_aucun_domaine'));
    } else if (step === ROOMS && rooms.length === 0) {
      toasts.show('error', t('choose_a_room'));
    } else if (step === DAYS && days.list().length === 0) {
      toasts.show('error', t('admin_reservation_bloc_aucun_jour'));
    } else if (step === DAYS) {
      setIsConfirming(true);
    } else {
      if (step === ROOMS) {
        change({ startTime: values.startTime || (concernedAreas[0]?.openingTime ?? ''), firstPeriod: 0, lastPeriod: (concernedAreas[0]?.periods.length ?? 1) - 1 });
      }
      setStep(step + 1);
    }
  }

  function restart() {
    change(blank);
    days.clear();
    setStep(ACTIONS);
  }

  return (
    <form className="card card-primary card-outline" onSubmit={submit}>
      <Steps current={step} />
      <div className="card-body">
        {step === ACTIONS && <ActionStep form={form} areas={choices.areas} />}
        {step > ACTIONS && (
          <h5 className="mb-3">
            {t(`admin_reservation_bloc_action_${actionName(values.isDeletion)}`)}
            {step === DAYS && !values.isDeletion && (
              <>
                {' : '}
                <em>{values.title}</em>
              </>
            )}
          </h5>
        )}
        {step === ROOMS && <RoomStep form={form} areas={chosenAreas} people={choices.people} />}
        {step === DAYS && (
          <>
            <div className="row">
              <div className="col-lg-6">
                <h6>{t('admin_reservation_bloc_horaire')}</h6>
                <HoursFields kind={hoursKind(concernedAreas)} periods={concernedAreas[0]?.periods ?? []} form={form} />
              </div>
              <div className="col-lg-6">
                <h6>{t('admin_reservation_bloc_jours')}</h6>
                <WeekdayShortcuts days={days} firstDay={choices.firstDay} lastDay={choices.lastDay} />
              </div>
            </div>
            <MonthTables firstDay={choices.firstDay} lastDay={choices.lastDay} renderDay={(day) => <DayCheckbox key={day} day={day} days={days} />} />
          </>
        )}
        {step === RESULT && run.data && <Result isDeletion={values.isDeletion} {...run.data} />}
      </div>
      <div className="card-footer">
        {step === RESULT ? (
          <button type="button" className="btn btn-primary" onClick={restart}>
            <i className="fas fa-redo" /> {t('admin_reservation_bloc_nouvelle')}
          </button>
        ) : (
          <>
            <button type="submit" className={`btn float-right ${step === DAYS ? 'btn-danger' : 'btn-primary'}`} disabled={run.isPending}>
              {step === DAYS ? (
                <>
                  <i className={`fas ${values.isDeletion ? 'fa-trash-alt' : 'fa-calendar-plus'}`} /> {t(`admin_reservation_bloc_valider_${actionName(values.isDeletion)}`)}
                </>
              ) : (
                <>
                  {t('next')} <i className="fas fa-chevron-right" />
                </>
              )}
            </button>
            {step > ACTIONS && (
              <button type="button" className="btn btn-default" onClick={() => setStep(step - 1)}>
                <i className="fas fa-chevron-left" /> {t('admin_reservation_bloc_precedent')}
              </button>
            )}
          </>
        )}
      </div>
      {isConfirming && (
        <ConfirmationDialog title={t('attention')} onConfirm={() => run.mutate()} onClose={() => setIsConfirming(false)}>
          {t('admin_reservation_bloc_confirmer')}
        </ConfirmationDialog>
      )}
    </form>
  );
}

function Steps({ current }: { current: number }) {
  const { t } = useI18n();
  return (
    <div className="card-header">
      <ul className="nav nav-pills card-header-pills">
        {[ACTIONS, ROOMS, DAYS, RESULT].map((step) => (
          <li key={step} className="nav-item" aria-current={step === current ? 'step' : undefined}>
            <span className={`nav-link ${step === current ? 'active' : step > current ? 'text-muted' : ''}`}>
              {step < current ? <i className="fas fa-check text-success" /> : <span className={`badge ${step === current ? 'badge-light' : 'badge-secondary'}`}>{step}</span>} {t(`admin_reservation_bloc_etape${step}`)}
            </span>
          </li>
        ))}
      </ul>
    </div>
  );
}

function ActionStep({ form, areas }: { form: Form<Operation>; areas: BulkArea[] }) {
  const { t } = useI18n();
  return (
    <>
      <p>{t('admin_reservation_bloc_expl')}</p>
      <div className="callout callout-warning py-2">
        <i className="fas fa-exclamation-triangle text-warning" /> {t('admin_reservation_bloc_avertissement')}
      </div>
      <ChoiceRow label={t('admin_reservation_bloc_action')}>
        <RadioChoices isStrong id="p_type_resa" {...form.bind('isDeletion')} choices={[false, true].map((isDeletion) => [isDeletion, t(`admin_reservation_bloc_action_${actionName(isDeletion)}`)] as const)} />
      </ChoiceRow>
      <ChoiceRow label={t('admin_reservation_bloc_domaines')}>
        <CheckboxList id="p_domaine" groups={[{ options: areas }]} {...form.bind('areas')} />
      </ChoiceRow>
    </>
  );
}

function RoomStep({ form, areas, people }: { form: Form<Operation>; areas: BulkArea[]; people: BulkChoices['people'] }) {
  const { t } = useI18n();
  const groups = areas.filter(({ rooms }) => rooms.length > 0).map(({ name, rooms }) => ({ title: name, options: rooms }));
  return (
    <>
      {!form.values.isDeletion && (
        <>
          <SelectField id="p_beneficiaire" label={t('admin_reservation_bloc_beneficiaire')} choices={people.map(({ login, name }) => [login, name] as const)} {...form.bind('beneficiary')} />
          <TextField id="p_nom" label={t('namebooker')} maxLength={MAX_TITLE_LENGTH} required {...form.bind('title')} />
          <FormRow id="p_description" label={t('fulldescription')}>
            <textarea id="p_description" className="form-control" rows={3} value={form.values.description} onChange={(event) => form.change({ description: event.target.value })} />
          </FormRow>
          <FormRow id="p_type" label={`${t('type')} *`}>
            <select id="p_type" className="form-control" required value={form.values.type} onChange={(event) => form.change({ type: event.target.value })}>
              <option value="">{t('choose')}</option>
              {commonTypes(areas).map(({ letter, name }) => (
                <option key={letter} value={letter}>
                  {name}
                </option>
              ))}
            </select>
          </FormRow>
        </>
      )}
      <ChoiceRow label={`${t('rooms')} *`}>
        {groups.length === 0 ? <p className="text-muted">{t('admin_reservation_bloc_aucune_ressource')}</p> : <CheckboxList id="p_ressource" groups={groups} {...form.bind('rooms')} />}
      </ChoiceRow>
    </>
  );
}

function ChoiceRow({ label, children }: { label: string; children: ReactNode }) {
  return (
    <FormRow label={label}>
      <div className="pt-2">{children}</div>
    </FormRow>
  );
}

function Result({ isDeletion, created, deleted }: { isDeletion: boolean; created: number; deleted: number }) {
  const { t } = useI18n();
  return (
    <ul className="list-group">
      {!isDeletion && (
        <li className="list-group-item d-flex justify-content-between">
          {t('admin_reservation_bloc_resultat_creees')} <span className="badge badge-success">{created}</span>
        </li>
      )}
      <li className="list-group-item d-flex justify-content-between">
        {t('admin_reservation_bloc_resultat_supprimees')} <span className={`badge ${deleted > 0 ? 'badge-danger' : 'badge-secondary'}`}>{deleted}</span>
      </li>
    </ul>
  );
}
