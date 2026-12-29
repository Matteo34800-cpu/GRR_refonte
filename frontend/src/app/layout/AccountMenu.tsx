import { Link } from 'react-router';

import { openPage, signOut, type CurrentUser } from '../../features/authentication/session';
import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { Dropdown, Icon } from '../../shared/ui/Dropdown';

const MAX_FULL_NAME_LENGTH = 40;

export function AccountMenu({ user }: { user: CurrentUser }) {
  const { t } = useI18n();
  const { authenticationRequired } = useConfig();
  const fullName = `${user.firstName} ${user.lastName}`;

  return (
    <Dropdown
      className="grr-header__account-menu"
      label={
        <>
          <Icon name="circle-user" className="grr-header__account-icon" />
          <span className="grr-header__account-name">{fullName.length > MAX_FULL_NAME_LENGTH ? user.lastName : fullName}</span>
        </>
      }
    >
      <Link className="grr-dropdown__item" to="/account?pc=moncompte">
        <Icon name="user-gear" />
        {t('manage_my_account')}
      </Link>
      <div className="grr-dropdown__separator" role="separator" />
      <div className="grr-dropdown__raw grr-dropdown__raw--logout">
        <a
          href="/deconnexion"
          onClick={(event) => {
            event.preventDefault();
            void signOut(authenticationRequired).then(openPage);
          }}
        >
          {t('disconnect')}
        </a>
      </div>
    </Dropdown>
  );
}
