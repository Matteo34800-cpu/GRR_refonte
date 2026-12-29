import { Link } from 'react-router';


import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { ContactLink } from '../../shared/ui/ContactLink';
import { CustomLinks } from '../../shared/ui/CustomLinks';
import { Html } from '../../shared/ui/Html';

const GRR_WEBSITE = 'https://grr.devome.com/';

/** Message d'accueil choisi par l'administrateur (HTML nettoyé par l'API), puis les avertissements. */
export function LoginMessages({ error }: { error: string | null }) {
  const { homeMessageHtml, loginDisabled } = useConfig();
  const { t } = useI18n();
  const warnings = [loginDisabled && t('msg_login3'), error].filter(Boolean);

  return (
    <>
      <Html as="p" html={homeMessageHtml} />
      {warnings.map((warning) => (
        <div key={String(warning)} role="alert">
          <br />
          <br />
          <p>
            <span className="avertissement">{warning}</span>
          </p>
        </div>
      ))}
    </>
  );
}

export function LoginLinks() {
  const { administratorContactUrl, bookingRequestsEnabled, loginLinks } = useConfig();
  const { t } = useI18n();

  return (
    <>
      <CustomLinks links={loginLinks} />
      <p>
        {administratorContactUrl && (
          <>
            [<ContactLink url={administratorContactUrl}>{t('administrator_contact')}</ContactLink>]{' '}
          </>
        )}
        {bookingRequestsEnabled && (
          <>
            [<Link to="/contactresa" reloadDocument>{t('formulaire_reservation')}</Link>]{' '}
          </>
        )}
        [
        <Link to="/page?pageaffiche=cgu" target="_blank">
          {t('cgu')}
        </Link>
        ]
      </p>
    </>
  );
}

export function AboutGrr() {
  const { t } = useI18n();
  return (
    <p className="small">
      {t('msg_login1')}
      <a href={GRR_WEBSITE}>{GRR_WEBSITE}</a>
    </p>
  );
}

export function PreviousPageLink({ children }: { children?: React.ReactNode }) {
  const { t } = useI18n();
  return (
    <a
      href="/"
      onClick={(event) => {
        event.preventDefault();
        window.history.back();
      }}
    >
      {t('previous')}
      {children}
    </a>
  );
}
