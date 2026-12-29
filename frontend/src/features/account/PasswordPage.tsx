import { useState, type SubmitEvent } from 'react';

import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { SuccessMessage } from '../../shared/ui/SuccessMessage';
import { useCurrentUser } from '../authentication/session';
import { useAccount, useChangePassword, type Account } from './api';
import { Field } from './Field';
import { isValid, NO_PASSWORD, PasswordFields } from './PasswordFields';

/** Changement de mot de passe, parfois imposé juste après la connexion. */
export function PasswordPage() {
  const { t } = useI18n();
  const user = useCurrentUser();
  const { data: account, error } = useAccount();
  return (
    <div id="page-changemdp">
      {user?.mustChangePassword && <div className="alert alert-warning">{t('user_change_pwd_obligatoire')}</div>}
      {error && <ErrorMessage error={error} />}
      {account && <PasswordForm account={account} />}
    </div>
  );
}

function PasswordForm({ account: { login, can, passwordRules } }: { account: Account }) {
  const { t } = useI18n();
  const [password, setPassword] = useState(NO_PASSWORD);
  const [isChecked, setIsChecked] = useState(false);
  const saving = useChangePassword();

  function submit(event: SubmitEvent) {
    event.preventDefault();
    setIsChecked(true);
    if (isValid(password, passwordRules)) {
      saving.mutate(
        { current: password.current, new: password.new },
        {
          onSuccess: () => {
            setPassword(NO_PASSWORD);
            setIsChecked(false);
          },
        },
      );
    }
  }

  return (
    <form id="form_changemdp" noValidate onSubmit={submit}>
      {saving.error && <ErrorMessage error={saving.error} />}
      {saving.isSuccess && <SuccessMessage>{t('update_pwd_succeed')}</SuccessMessage>}
      <div className="card">
        <div className="card-header">
          <Icon name="key" /> {t('pwd_change')}
        </div>
        <div className="card-body">
          <Field id="login" label={t('login')} isWide>
            <input className="form-control" id="login" type="text" value={login} autoComplete="username" readOnly />
          </Field>
          {can.password ? (
            <PasswordFields rules={passwordRules} value={password} isChecked={isChecked} onChange={setPassword} />
          ) : (
            <p className="mb-0 mt-2">{t('user_change_pwd_interdit')}</p>
          )}
        </div>
      </div>
      {can.password && (
        <div className="mt-3 mb-4">
          <button className="btn btn-primary" type="submit" disabled={saving.isPending}>
            <Icon name="floppy-disk" /> {t('save')}
          </button>
        </div>
      )}
    </form>
  );
}
