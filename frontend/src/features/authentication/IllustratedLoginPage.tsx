import { Link } from 'react-router';


import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { ModuleContent } from '../modules/ModuleContent';
import './illustrated-login.css';
import { AboutGrr, LoginLinks, LoginMessages, PreviousPageLink } from './LoginParts';
import { SingleSignOnButton } from './SingleSignOnButton';
import { useLoginForm } from './useLoginForm';

export function IllustratedLoginPage() {
  const config = useConfig();
  const { t } = useI18n();
  const { error, isPending, onSubmit } = useLoginForm();
  const background = config.loginImage ? `url('${config.loginImage}') no-repeat` : undefined;

  return (
    <div className="container illustrated-login">
      <div className="row">
        <div className="col-md-8" style={{ background, backgroundSize: '100%' }} />
        <div className="col-md-4">
          {config.loginShowsLogo && config.logo && (
            <div style={{ textAlign: 'center' }}>
              <img src={config.logo} alt="logo" style={{ maxHeight: 150 }} />
            </div>
          )}
          <h3>{config.homeTitle}</h3>
          {config.loginShowsCompany && <h4>{config.company}</h4>}
          <LoginMessages error={error} />
          <ModuleContent place="login-page" />
          <SingleSignOnButton />
          <hr />
          <form onSubmit={onSubmit} style={{ marginTop: 24 }}>
            <p>
              {t('connect_local')}
              {t('deux_points')}
            </p>
            <div className="form-group row col-sm-12">
              <div className="col-sm-12 control-label">
                <input className="form-control" id="login" name="login" placeholder={t('login')} aria-label={t('login')} autoComplete="username" autoFocus required />
              </div>
            </div>
            <div className="form-group row col-sm-12">
              <div className="col-sm-12 control-label">
                <input
                  className="form-control"
                  type="password"
                  name="password"
                  placeholder={t('pwd')}
                  aria-label={t('pwd')}
                  autoComplete="current-password"
                  required
                />
              </div>
            </div>
            <input className="btn btn-primary" type="submit" value={t('connect')} disabled={isPending} />
            {config.passwordResetEnabled && (
              <Link to="/reinitmdp" className="btn btn-link" reloadDocument>
                {t('reinit_mdp_lien')}
              </Link>
            )}
            {config.accountRequestsEnabled && (
              <Link to="/creationcompte" className="btn btn-primary" reloadDocument>
                {t('crea_compte_inscrivez')}
              </Link>
            )}
          </form>
          <hr />
          <br />
          <LoginLinks />
          <footer>
            <PreviousPageLink />
            <br />
            <br />
            <AboutGrr />
          </footer>
        </div>
      </div>
    </div>
  );
}
