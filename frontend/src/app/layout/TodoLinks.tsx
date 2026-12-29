import { Link } from 'react-router';

import type { Session } from '../../features/authentication/session';
import { useI18n } from '../../shared/i18n/i18n';
import { isAdministration } from '../../shared/ui/ThemeStyles';
import { Dropdown, Icon } from '../../shared/ui/Dropdown';

/** Ce qui attend une décision : un lien direct s'il n'y en a qu'une sorte, sinon un menu avec le total. */
export function TodoLinks({ session: { pendingModerations, pendingRequests, pendingAccountRequests } }: { session: Session }) {
  const { t } = useI18n();
  const todos = [
    { count: pendingModerations, url: '/moderationsliste', icon: 'bell', label: t(pendingModerations === 1 ? 'resaToModerate' : 'resasToModerate') },
    { count: pendingRequests, url: '/moderationsliste', icon: 'envelope-open-text', label: ` ${t('demande_resa_titre')}` },
    { count: pendingAccountRequests, url: '/admin/admin.php?p=admin_user_demandes', icon: 'user-plus', label: ` ${t('demande_compte_titre')}` },
  ].filter(({ count }) => count > 0);
  const links = (className: string) =>
    todos.map(({ count, url, icon, label }) => (
      <Link key={icon} className={className} to={url} reloadDocument={isAdministration(url)}>
        <Icon name={icon} />
        {count}
        {label}
      </Link>
    ));

  if (todos.length <= 1) {
    return links('grr-header__link grr-header__link--alert');
  }
  return (
    <Dropdown
      className="grr-header__todo-menu"
      title={t('a_traiter')}
      label={
        <>
          <Icon name="bell" />
          <span>{t('a_traiter')}</span>
          <span className="grr-header__badge">{todos.reduce((total, { count }) => total + count, 0)}</span>
        </>
      }
    >
      {links('grr-dropdown__item')}
    </Dropdown>
  );
}
