import { useMutation, useQuery } from '@tanstack/react-query';
import { useState, type SubmitEvent } from 'react';
import { useNavigate } from 'react-router';

import { api } from '../../shared/api/client';
import { useI18n } from '../../shared/i18n/i18n';
import { PasswordChecklist } from '../../shared/password/PasswordChecklist';
import { meetsAllRules, type PasswordRules } from '../../shared/password/rules';
import { CaptchaField } from '../../shared/ui/CaptchaField';
import { Icon } from '../../shared/ui/Dropdown';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { FieldProblem } from '../../shared/ui/FieldProblem';

interface AccountRequestForm {
  needsCaptcha: boolean;
  passwordRules: PasswordRules;
}

const NO_VALUES = { lastName: '', firstName: '', email: '', phone: '', password: '', confirmation: '', comment: '', captcha: '' };

type Values = typeof NO_VALUES;

export function AccountRequestPage() {
  const { data: form, error } = useQuery({ queryKey: ['account-request-form'], queryFn: () => api.get<AccountRequestForm>('/account-request-form') });
  return (
    <div id="page-resa" className="col col-lg-12 col-md-12 col-xs-12">
      <div className="container">
        {error && <ErrorMessage error={error} />}
        {form && <RequestForm form={form} />}
      </div>
    </div>
  );
}

function RequestForm({ form: { needsCaptcha, passwordRules } }: { form: AccountRequestForm }) {
  const { t, locale } = useI18n();
  const navigate = useNavigate();
  const [values, setValues] = useState(NO_VALUES);
  const [attempt, setAttempt] = useState(0);
  const [isChecked, setIsChecked] = useState(false);
  const problems = isChecked ? findProblems(values, passwordRules, needsCaptcha, t('champ_obligatoire')) : {};
  const change = (changes: Partial<Values>) => setValues((current) => ({ ...current, ...changes }));

  const sending = useMutation({
    mutationFn: (input: Values) => api.post<void>('/account-request-form', { ...input, locale }),
    onSuccess: () => {
      setValues(NO_VALUES);
      setIsChecked(false);
    },
    // Une image ne sert qu'une fois
    onSettled: () => {
      change({ captcha: '' });
      setAttempt((count) => count + 1);
    },
  });

  function submit(event: SubmitEvent) {
    event.preventDefault();
    setIsChecked(true);
    if (Object.keys(findProblems(values, passwordRules, needsCaptcha, '')).length === 0) {
      sending.mutate(values);
    }
  }

  const field = (name: keyof Values, icon: string, placeholder: string, input: { type?: string; maxLength?: number; autoComplete?: string }) => (
    <div className="col col-lg-6 col-md-6 col-xs-12">
      <div className="form-group">
        <div className="input-group">
          <div className="input-group-addon">
            <Icon name={icon} />
          </div>
          <input
            type="text"
            size={8}
            {...input}
            className={`form-control ${problems[name] ? 'is-invalid' : ''}`}
            placeholder={placeholder}
            aria-label={placeholder}
            value={values[name]}
            onChange={(event) => change({ [name]: event.target.value })}
          />
        </div>
        <FieldProblem>{problems[name]}</FieldProblem>
      </div>
    </div>
  );

  return (
    <>
      {sending.error && <ErrorMessage error={sending.error} />}
      {sending.isSuccess && (
        <div className="alert alert-success" role="status">
          Votre demande a bien été prise en compte. Vous recevrez un mail après que votre demande soit traitée.
        </div>
      )}
      <form id="frmContact" noValidate onSubmit={submit}>
        <div id="formContact">
          <h2>Demande de création de compte</h2>
          <p>Vous pouvez demander la création d&apos;un compte. Celui-ci sera actif uniquement après validation du gestionnaire.</p>
          <div className="row">
            {field('lastName', 'user', 'Votre nom', { maxLength: 30 })}
            {field('firstName', 'user', 'Votre prénom', { maxLength: 30 })}
          </div>
          <div className="row">
            {field('email', 'at', 'Votre adresse de courriel', { type: 'email', maxLength: 100 })}
            {field('phone', 'phone', 'Votre numéro de téléphone', { maxLength: 14 })}
          </div>
          <div className="row">
            {field('password', 'lock', `Choisissez un mot de passe ${passwordRules.length} caractères minimum`, { type: 'password', autoComplete: 'new-password' })}
            {field('confirmation', 'lock', 'Re-saisir mot de passe', { type: 'password', autoComplete: 'new-password' })}
          </div>
          <PasswordChecklist rules={passwordRules} password={values.password} confirmation={values.confirmation} />
          <div className="row">
            <label htmlFor="commentaire">Commentaire pour le gestionnaire :</label>
            <textarea className="form-control" id="commentaire" cols={30} rows={4} value={values.comment} onChange={(event) => change({ comment: event.target.value })} />
            <br />
          </div>
          {needsCaptcha && (
            <div>
              <CaptchaField key={attempt} className={problems.captcha ? 'is-invalid' : ''} value={values.captcha} onChange={(captcha) => change({ captcha })} />
              <FieldProblem>{problems.captcha}</FieldProblem>
              <br />
              <br />
            </div>
          )}
          <div className="row">
            <div className="col col-lg-6 col-md-6 col-xs-12">
              <div className="form-group">
                <input className="btn btn-primary" type="submit" value="Envoyer la demande de création de compte" disabled={sending.isPending} />{' '}
                <input className="btn btn-danger" type="button" value="Retour" onClick={() => navigate(-1)} />
              </div>
            </div>
          </div>
        </div>
      </form>
    </>
  );
}

function findProblems(values: Values, rules: PasswordRules, needsCaptcha: boolean, required: string): Partial<Record<keyof Values, string>> {
  const problems: Partial<Record<keyof Values, string | false>> = {
    lastName: values.lastName.trim() === '' && 'Votre nom est obligatoire',
    firstName: values.firstName.trim() === '' && 'Votre prénom est obligatoire',
    email: !/^\S+@\S+\.\S+$/.test(values.email.trim()) && (values.email ? 'Adresse invalide' : required),
    phone: values.phone.trim() !== '' && !/^[0-9 +().-]{6,14}$/.test(values.phone.trim()) && 'Numéro de téléphone invalide',
    password: !meetsAllRules(rules, values.password) && 'Le mot de passe ne remplit pas toutes les conditions ci-dessous',
    confirmation: values.password !== values.confirmation && 'Les mots de passe sont différents',
    captcha: needsCaptcha && values.captcha.trim() === '' && required,
  };
  return Object.fromEntries(Object.entries(problems).filter(([, problem]) => problem !== false));
}
