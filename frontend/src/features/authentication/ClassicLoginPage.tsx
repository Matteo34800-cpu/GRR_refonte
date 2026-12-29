import { Link } from 'react-router';


import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { ModuleContent } from '../modules/ModuleContent';
import { AboutGrr, LoginLinks, LoginMessages, PreviousPageLink } from './LoginParts';
import { SingleSignOnButton } from './SingleSignOnButton';
import { useLoginForm } from './useLoginForm';

const labelCell = { textAlign: 'right', width: '40%', fontVariant: 'small-caps' } as const;
const labelText = { fontWeight: 'normal', margin: 0 } as const;
const fieldCell = { textAlign: 'center', width: '60%' } as const;

export function ClassicLoginPage() {
  const config = useConfig();
  const { t } = useI18n();
  const { error, isPending, onSubmit } = useLoginForm();

  return (
    <div className="center">
      {config.loginShowsLogo && config.logo && <img src={config.logo} alt="logo" style={{ maxHeight: 200 }} />}
      <h1>{config.homeTitle}</h1>
      {config.loginShowsCompany && <h2>{config.company}</h2>}
      <LoginMessages error={error} />

      <form onSubmit={onSubmit} style={{ width: '100%', marginTop: 24, marginBottom: 48 }}>
        <fieldset style={{ paddingTop: 8, paddingBottom: 8, width: '40%', marginLeft: 'auto', marginRight: 'auto' }}>
          <legend style={{ fontVariant: 'small-caps' }}>{t('identification')}</legend>
          <p>{t('mentions_legal_connexion')}</p>
          <ModuleContent place="login-page" />
          <table style={{ width: '100%', borderCollapse: 'separate', borderSpacing: 10 }} cellPadding={5}>
            <tbody>
              {config.singleSignOn && (
                <>
                  <tr>
                    <td colSpan={2}>
                      <SingleSignOnButton />
                    </td>
                  </tr>
                  <tr>
                    <td colSpan={2}>
                      {t('connect_local')}
                      {t('deux_points')}
                    </td>
                  </tr>
                </>
              )}
              <tr>
                <td style={labelCell}>
                  <label htmlFor="login" style={labelText}>{t('login')}</label>
                </td>
                <td style={fieldCell}>
                  <input type="text" id="login" name="login" autoComplete="username" autoFocus required />
                </td>
              </tr>
              <tr>
                <td style={labelCell}>
                  <label htmlFor="password" style={labelText}>{t('pwd')}</label>
                </td>
                <td style={fieldCell}>
                  <input type="password" id="password" name="password" autoComplete="current-password" required />
                </td>
              </tr>
              <tr>
                <td colSpan={2}>
                  <input className="btn btn-primary" type="submit" value={t('connect')} disabled={isPending} />
                  {config.passwordResetEnabled && (
                    <>
                      <br />
                      <Link to="/reinitmdp" reloadDocument>{t('reinit_mdp_lien')}</Link>
                    </>
                  )}
                </td>
              </tr>
            </tbody>
          </table>
        </fieldset>
      </form>

      {config.accountRequestsEnabled && (
        <>
          <h4>
            <Link to="/creationcompte" className="btn btn-primary" reloadDocument>
              {t('crea_compte_inscrivez')}
            </Link>
          </h4>
          <br />
          <br />
        </>
      )}
      <LoginLinks />
      <PreviousPageLink>
        {' - '}
        <b>{config.company}</b>
      </PreviousPageLink>
      <br />
      <br />
      <AboutGrr />
    </div>
  );
}
