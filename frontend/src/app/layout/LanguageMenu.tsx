import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { Dropdown, Icon } from '../../shared/ui/Dropdown';

const flag = (code: string) => `/legacy/images/drapeaux/${code}_dp.png`;

export function LanguageMenu() {
  const { locales } = useConfig();
  const { locale, setLocale } = useI18n();

  return (
    <Dropdown
      className="grr-dropdown--end grr-header__languages"
      title={locales.find(({ code }) => code === locale)?.name}
      label={
        <>
          <img src={flag(locale)} alt="" width="20" height="13" />
          <span className="grr-header__language-code">{locale.slice(0, 2).toUpperCase()}</span>
        </>
      }
    >
      {locales.map(({ code, name }) => (
        <a
          key={code}
          className={`grr-dropdown__item ${code === locale ? 'is-current' : ''}`}
          href="#"
          lang={code}
          aria-current={code === locale || undefined}
          onClick={(event) => {
            event.preventDefault();
            setLocale(code);
          }}
        >
          <img src={flag(code)} alt="" width="20" height="13" />
          {name}
          {code === locale && <Icon name="check" className="grr-dropdown__check" />}
        </a>
      ))}
    </Dropdown>
  );
}
