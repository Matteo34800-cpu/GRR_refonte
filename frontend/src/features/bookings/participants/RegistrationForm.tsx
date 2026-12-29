import { useState } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { ErrorMessage } from '../../../shared/ui/ErrorMessage';
import { useParticipantChoices, useRegisterParticipants, type Choice } from './api';

interface Props {
  bookingId: number;
  onSaved: () => void;
}

/** Deux listes : les comptes à gauche, les inscrits à droite. */
export function RegistrationForm({ bookingId, onSaved }: Props) {
  const { t } = useI18n();
  const { data, error } = useParticipantChoices(bookingId);
  const registration = useRegisterParticipants(bookingId);
  const [changed, setChanged] = useState<string[] | null>(null);
  const [selectedOut, setSelectedOut] = useState<string[]>([]);
  const [selectedIn, setSelectedIn] = useState<string[]>([]);
  if (error) {
    return <ErrorMessage error={error} />;
  }
  if (!data) {
    return null;
  }
  const registered = changed ?? data.registered;
  // Un inscrit dont le compte a été supprimé n'est plus dans la liste des comptes
  const people = [...data.people, ...data.registered.filter((login) => !data.people.some((person) => person.login === login)).map((login) => ({ login, name: login }))];

  const add = (logins: string[]) => {
    setChanged([...registered, ...logins.filter((login) => !registered.includes(login))]);
    setSelectedOut([]);
  };
  const remove = (logins: string[]) => {
    setChanged(registered.filter((login) => !logins.includes(login)));
    setSelectedIn([]);
  };

  return (
    <div>
      <h3>
        {t('add_multiple_user_to_list')}
        {t('deux_points')}
      </h3>
      {registration.error && <ErrorMessage error={registration.error} />}
      <div className="participant-lists">
        <PeopleList
          label={t('participant_register_form')}
          people={people.filter(({ login }) => !registered.includes(login))}
          selected={selectedOut}
          onSelect={setSelectedOut}
          onMove={(login) => add([login])}
        />
        <button type="button" aria-label="Retirer" onClick={() => remove(selectedIn)}>
          &lt;&lt;
        </button>
        <button type="button" aria-label="Ajouter" onClick={() => add(selectedOut)}>
          &gt;&gt;
        </button>
        <PeopleList
          label={t('participant_inscrit')}
          people={people.filter(({ login }) => registered.includes(login))}
          selected={selectedIn}
          onSelect={setSelectedIn}
          onMove={(login) => remove([login])}
        />
        <button type="button" disabled={registration.isPending} onClick={() => registration.mutate(registered, { onSuccess: onSaved })}>
          {t('save')}
        </button>
      </div>
    </div>
  );
}

interface ListProps {
  label: string;
  people: Choice[];
  selected: string[];
  onSelect: (logins: string[]) => void;
  /** Double clic sur un nom : il change de liste. */
  onMove: (login: string) => void;
}

function PeopleList({ label, people, selected, onSelect, onMove }: ListProps) {
  return (
    <select
      multiple
      size={8}
      aria-label={label}
      value={selected}
      onChange={(event) => onSelect(Array.from(event.target.selectedOptions, ({ value }) => value))}
    >
      {people.map(({ login, name }) => (
        <option key={login} value={login} onDoubleClick={() => onMove(login)}>
          {name}
        </option>
      ))}
    </select>
  );
}
