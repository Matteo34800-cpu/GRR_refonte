import { useState, type ReactNode, type SubmitEvent } from 'react';

import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { SuccessMessage } from '../../shared/ui/SuccessMessage';
import { useCurrentUser } from '../authentication/session';
import { useAccount, useResetPreferences, useSaveAccount, type Account, type Profile } from './api';
import { Field } from './Field';
import { isValid, NO_PASSWORD, PasswordFields } from './PasswordFields';
import { PreferenceFields } from './PreferenceFields';

const STATUS_LABELS = { visiteur: 'statut_visitor', utilisateur: 'statut_user', gestionnaire_utilisateur: 'statut_user_administrator', administrateur: 'statut_administrator' };

export function ProfilePage() {
  const { t } = useI18n();
  const user = useCurrentUser();
  const { data: account, error, dataUpdatedAt } = useAccount();
  const saving = useSaveAccount();
  const resetting = useResetPreferences();
  const problem = error ?? saving.error ?? resetting.error;
  return (
    <div className="compte-cartes">
      {user?.mustCompleteName && <div className="alert alert-warning">{t('nom_prenom_valides')}</div>}
      {problem && <ErrorMessage error={problem} />}
      {(saving.isSuccess || resetting.isSuccess) && !problem && <SuccessMessage>{t('message_records')}</SuccessMessage>}
      {account && (
        <ProfileForm
          // Repart des valeurs enregistrées
          key={dataUpdatedAt}
          account={account}
          isSaving={saving.isPending || resetting.isPending}
          onSave={(changes) => {
            resetting.reset();
            saving.mutate(changes);
          }}
          onReset={() => {
            saving.reset();
            resetting.mutate();
          }}
        />
      )}
    </div>
  );
}

interface FormProps {
  account: Account;
  isSaving: boolean;
  onSave: ReturnType<typeof useSaveAccount>['mutate'];
  onReset: () => void;
}

function ProfileForm({ account, isSaving, onSave, onReset }: FormProps) {
  const { t } = useI18n();
  const { can, emailIsRequired } = account;
  const [profile, setProfile] = useState<Profile>(() => {
    const { lastName, firstName, email, mobilePhone, landlinePhone, preferences } = account;
    return { lastName, firstName, email, mobilePhone, landlinePhone, preferences };
  });
  const [password, setPassword] = useState(NO_PASSWORD);
  const [isChecked, setIsChecked] = useState(false);

  function submit(event: SubmitEvent) {
    event.preventDefault();
    const changesPassword = password.new !== '' || password.confirmation !== '';
    setIsChecked(changesPassword);
    if (!changesPassword) {
      onSave(profile);
    } else if (isValid(password, account.passwordRules)) {
      onSave({ ...profile, password: { current: password.current, new: password.new } });
    }
  }

  const field = (name: Exclude<keyof Profile, 'preferences'>, id: string, label: string, canChange: boolean, input: { type?: string; autoComplete: string; maxLength: number; required?: boolean }) => (
    <Field id={id} label={`${t(label)}${input.required ? ' *' : ''}`}>
      <input
        className="form-control"
        id={id}
        type="text"
        {...input}
        disabled={!canChange}
        value={profile[name]}
        onChange={(event) => setProfile({ ...profile, [name]: event.target.value })}
      />
    </Field>
  );

  return (
    <form id="param_account" onSubmit={submit}>
      <div className="row g-3">
        <Card icon="user" title="compte_identite">
          <Field id="login" label={t('login')}>
            <input className="form-control" id="login" type="text" value={account.login} disabled />
          </Field>
          {field('lastName', 'nom', 'last_name', can.name, { autoComplete: 'family-name', maxLength: 30, required: can.name })}
          {field('firstName', 'prenom', 'first_name', can.name, { autoComplete: 'given-name', maxLength: 30, required: can.name })}
          <Field id="statut" label={t('statut')}>
            <input className="form-control" id="statut" type="text" value={t(STATUS_LABELS[account.status])} disabled />
          </Field>
          {(can.name || emailIsRequired) && (
            <p className="small text-muted mb-0">
              <em>{t('required')}</em>
            </p>
          )}
        </Card>
        <Card icon="address-card" title="compte_coordonnees">
          {field('email', 'mail', 'mail_user', can.email, { type: 'email', autoComplete: 'email', maxLength: 100, required: emailIsRequired })}
          {field('mobilePhone', 'telephone_mobile', 'telephone_mobile', can.phones, { type: 'tel', autoComplete: 'tel', maxLength: 20 })}
          {field('landlinePhone', 'telephone_fixe', 'telephone_fixe', can.phones, { type: 'tel', autoComplete: 'tel', maxLength: 20 })}
        </Card>
        <Card icon="key" title="pwd_change">
          {can.password ? (
            <PasswordFields rules={account.passwordRules} value={password} isChecked={isChecked} onChange={setPassword} />
          ) : (
            <p className="mb-0">{t('user_change_pwd_interdit')}</p>
          )}
        </Card>
        <Card icon="sliders" title="compte_preferences">
          <PreferenceFields account={account} value={profile.preferences} onChange={(preferences) => setProfile({ ...profile, preferences })} />
        </Card>
      </div>
      <div className="compte-actions">
        <button className="btn btn-primary" type="submit" disabled={isSaving}>
          <Icon name="floppy-disk" /> {t('save')}
        </button>
        <button className="btn btn-outline-secondary" type="button" disabled={isSaving} onClick={onReset}>
          <Icon name="rotate-left" /> {t('reset')}
        </button>
      </div>
    </form>
  );
}

function Card({ icon, title, children }: { icon: string; title: string; children: ReactNode }) {
  const { t } = useI18n();
  return (
    <div className="col-lg-6">
      <div className="card">
        <div className="card-header">
          <Icon name={icon} /> {t(title)}
        </div>
        <div className="card-body">{children}</div>
      </div>
    </div>
  );
}
