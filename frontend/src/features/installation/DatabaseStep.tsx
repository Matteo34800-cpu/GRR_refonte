import { useState } from 'react';

import { useDatabaseChoice, type Connection } from './api';
import { Field, Message, Refusal, StepForm } from './fields';
import { DBMS } from './model';
import { useTexts } from './texts';

interface Props {
  connection: Connection;
  databases: string[];
  fileName: string;
  onNext: (connection: Connection) => void;
}

const DEFAULT_NAME = 'grr';

/** Choix de la base, ou création d'une nouvelle, et préfixe des tables. */
export function DatabaseStep({ connection, databases, fileName, onNext }: Props) {
  const t = useTexts();
  const [existing, setExisting] = useState<string | null>(null);
  const [newName, setNewName] = useState(DEFAULT_NAME);
  const [tablePrefix, setTablePrefix] = useState(connection.tablePrefix);
  const choice = useDatabaseChoice();
  // L'hébergeur interdit parfois de lister les bases : celle de l'utilisateur porte souvent son nom
  const isListed = databases.length > 0;
  const choices = isListed ? databases : [connection.user];

  const submit = () => {
    const chosen = { ...connection, tablePrefix, database: existing ?? newName };
    choice.mutate({ connection: chosen, isNew: existing === null }, { onSuccess: () => onNext(chosen) });
  };

  return (
    <>
      {choice.error ? (
        <Refusal title={t('selection_titre')} error={choice.error} />
      ) : (
        <Message type="success" title={t('connexion_titre')}>
          {t('connexion_reussie')}
        </Message>
      )}
      <StepForm title={t('etape2_titre')} isPending={choice.isPending} onSubmit={submit}>
        <h4>{t('choisir_base')}</h4>
        <p>
          <b>{t('plusieurs_bases', DBMS)}</b>
        </p>
        {!isListed && (
          <>
            <p>
              <b>{t('bases_illisibles')}</b> {t('bases_illisibles_raison')}
            </p>
            <p>{t('base_login')}</p>
          </>
        )}
        {choices.map((name) => (
          <div key={name} className="form-check">
            <input className="form-check-input" type="radio" name="base" id={`base-${name}`} checked={existing === name} onChange={() => setExisting(name)} />
            <label className="form-check-label" htmlFor={`base-${name}`}>
              {name}
            </label>
          </div>
        ))}
        <div className="form-check mt-2">
          <input className="form-check-input" type="radio" name="base" id="base-nouvelle" checked={existing === null} onChange={() => setExisting(null)} />
          <label className="form-check-label" htmlFor="base-nouvelle">
            {t('nouvelle_base')}
          </label>
          <input
            type="text"
            className="form-control form-control-sm d-inline-block w-auto ml-2"
            size={20}
            pattern="[A-Za-z0-9_]+"
            aria-label={t('nouvelle_base_nom')}
            value={newName}
            onChange={(event) => setNewName(event.target.value)}
          />
        </div>

        <h4 className="mt-4">{t('prefixe_titre')}</h4>
        <p>
          {t('prefixe_texte')} <b>{t('prefixe_regle')}</b>
        </p>
        <Field id="table_prefix" label={t('prefixe_titre')} required pattern="[a-z0-9_]+" value={tablePrefix} onChange={setTablePrefix} />

        <h4 className="text-danger mt-4">
          <b>{t('attention')}</b>
        </h4>
        <ul>
          <li>{t('attention_fichier', { '%fichier%': fileName })}</li>
          <li>{t('attention_tables')}</li>
        </ul>
      </StepForm>
    </>
  );
}
