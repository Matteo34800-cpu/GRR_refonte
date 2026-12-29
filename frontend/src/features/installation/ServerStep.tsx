import { useForm } from '../administration/form/useForm';
import { useDatabases, type Connection } from './api';
import { Field, Refusal, StepForm } from './fields';
import { DBMS } from './model';
import { useTexts } from './texts';

/** Connexion au serveur de base de données. */
export function ServerStep({ connection, onNext }: { connection: Connection; onNext: (connection: Connection, databases: string[]) => void }) {
  const t = useTexts();
  const { values, bind, change } = useForm(connection);
  const search = useDatabases();
  const submit = () => search.mutate(values, { onSuccess: ({ host, databases }) => onNext({ ...values, host }, databases) });

  return (
    <>
      {search.error && <Refusal title={t('connexion_titre')} error={search.error} />}
      <StepForm title={t('etape1_titre')} isPending={search.isPending} onSubmit={submit}>
        <p>{t('codes_connexion', DBMS)}</p>
        <Field id="adresse_db" label={t('adresse_serveur')} help={t('adresse_aide')} {...bind('host')} />
        <Field id="port_db" label={t('port_serveur')} help={t('port_aide')} type="number" min={1} max={65535} required value={String(values.port || '')} onChange={(port) => change({ port: Number(port) })} />
        <Field id="login_db" label={t('utilisateur')} autoComplete="off" {...bind('user')} />
        <Field id="pass_db" label={t('mot_de_passe')} type="password" autoComplete="off" {...bind('password')} />
      </StepForm>
    </>
  );
}
