import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState, type FormEvent, type ReactNode } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { Checkbox, Select } from '../form/fields';
import { useToasts } from '../toast';

type Color = 'warning' | 'danger';

/** Ce qui s'efface, dans l'API et à l'écran. */
const LOGS = [
  ['connection-log', 'admin_view_connexions', 'warning'],
  ['mail-log', 'admin_view_emails', 'warning'],
  ['booking-log', 'admin_log_resa_liste', 'warning'],
] as const;
const DATED = [...LOGS, ['bookings', 'admin_nettoyage_resa', 'danger']] as const;
const ALL = [
  ...LOGS,
  ['school-holidays', 'calendrier_vacances', 'warning'],
  ['public-holidays', 'calendrier_feries', 'warning'],
  ['closed-days', 'admin_calend_ignore', 'warning'],
  ['deleted-bookings', 'reservations_supprimes', 'danger'],
  ['bookings', 'reservations_et_logs', 'danger'],
] as const;
const STATUSES = [
  ['visiteur', 'statut_visitor'],
  ['utilisateur', 'statut_user'],
] as const;
const NO_GROUP = 0;

export function CleaningBeforeDate() {
  const { t } = useI18n();
  const [before, setBefore] = useState('');
  const [data, setData] = useState<string[]>([]);
  return (
    <CleaningForm
      title={t('supprimer_avant_date')}
      send={() => api.post('/admin/maintenance/cleaning', { before, data })}
      onDone={() => setData([])}
    >
      <div className="input-group">
        <div className="input-group-prepend">
          <span className="input-group-text">
            <i className="far fa-calendar-alt" />
          </span>
        </div>
        <input type="date" required aria-label={t('supprimer_avant_date')} className="form-control" value={before} onChange={(event) => setBefore(event.target.value)} />
      </div>
      <DataCheckboxes id="before" choices={DATED} value={data} onChange={setData} />
    </CleaningForm>
  );
}

export function FullCleaning({ groups }: { groups: { id: number; name: string }[] }) {
  const { t } = useI18n();
  const [data, setData] = useState<string[]>([]);
  const [statuses, setStatuses] = useState<string[]>([]);
  const [hasGroup, setHasGroup] = useState(false);
  const [group, setGroup] = useState(NO_GROUP);

  async function send() {
    await api.post('/admin/maintenance/cleaning', { data });
    await api.post('/admin/maintenance/account-removal', { statuses, group: hasGroup && group !== NO_GROUP ? group : null });
  }

  return (
    <CleaningForm
      title={t('supprimer_tout')}
      send={send}
      onDone={() => {
        setData([]);
        setStatuses([]);
        setHasGroup(false);
      }}
    >
      <DataCheckboxes id="all" choices={ALL} value={data} onChange={setData} />
      <DataCheckboxes id="users" choices={STATUSES.map(([status, name]) => [status, `${t('admin_user')} - ${t(name)}`, 'danger'])} value={statuses} onChange={setStatuses} />
      <div className="d-flex align-items-center">
        <Checkbox isStrong color="danger" id="group" label={`${t('admin_user')} ${t('admin_groupe')} -`} value={hasGroup} onChange={setHasGroup} />
        &nbsp;
        <Select
          aria-label={t('admin_groupe')}
          className="custom-select custom-select-sm w-auto"
          value={group}
          onChange={setGroup}
          choices={[[NO_GROUP, '---'], ...groups.map(({ id, name }) => [id, name] as const)]}
        />
      </div>
    </CleaningForm>
  );
}

function DataCheckboxes({ id, choices, value, onChange }: { id: string; choices: readonly (readonly [string, string, Color])[]; value: string[]; onChange: (value: string[]) => void }) {
  const { t } = useI18n();
  return choices.map(([name, label, color]) => (
    <Checkbox
      isStrong
      key={name}
      id={`${id}_${name}`}
      label={t(label)}
      color={color}
      value={value.includes(name)}
      onChange={(isChecked) => onChange(isChecked ? [...value, name] : value.filter((other) => other !== name))}
    />
  ));
}

function CleaningForm({ title, send, onDone, children }: { title: string; send: () => Promise<unknown>; onDone: () => void; children: ReactNode }) {
  const { t } = useI18n();
  const toasts = useToasts();
  const queryClient = useQueryClient();
  const [isConfirming, setIsConfirming] = useState(false);
  const clean = useMutation({
    mutationFn: send,
    onSuccess: () => {
      onDone();
      toasts.show('success', t('message_records'));
    },
    onError: toasts.failed,
    // Même après une erreur, une partie a pu être effacée
    onSettled: () => queryClient.invalidateQueries(),
  });

  function submit(event: FormEvent) {
    event.preventDefault();
    setIsConfirming(true);
  }

  return (
    <form className="card card-danger" aria-label={title} onSubmit={submit}>
      <div className="card-header">
        <h3 className="card-title">{title}</h3>
      </div>
      <div className="card-body">{children}</div>
      <div className="card-footer">
        <button type="submit" className="btn btn-danger btn-md" disabled={clean.isPending}>
          {t('delete')}
        </button>
      </div>
      {isConfirming && (
        <ConfirmationDialog title={title} onConfirm={() => clean.mutate()} onClose={() => setIsConfirming(false)}>
          {t('avertissement_actions_irreverssibles')}
        </ConfirmationDialog>
      )}
    </form>
  );
}
