import { useQuery } from '@tanstack/react-query';
import { Link } from 'react-router';

import { api } from '../../shared/api/client';
import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { Html } from '../../shared/ui/Html';
import { singleSignOnUrl } from '../authentication/singleSignOn';

/** Endroits où un module peut ajouter du contenu. Mêmes valeurs que Place, côté serveur. */
type Place = 'login-page' | 'login-link' | 'header' | 'planning' | 'room-form';

function useModuleContent(place: Place, room?: number): string[] {
  const { data } = useQuery({
    queryKey: ['module-content', room],
    queryFn: () => api.get<Partial<Record<Place, string[]>>>(`/module-content${room ? `?room=${room}` : ''}`),
    staleTime: Infinity,
  });
  return data?.[place] ?? [];
}

interface Props {
  place: Place;
  className?: string;
  /** Ressource affichée, pour le formulaire d'une ressource. */
  room?: number;
}

/** Contenu ajouté par les modules actifs. */
export function ModuleContent({ place, className, room }: Props) {
  return useModuleContent(place, room).map((html, index) => <Html key={index} className={className} html={html} />);
}

/** Lien de connexion du bandeau, qu'un module peut remplacer. */
export function LoginLink() {
  const { t } = useI18n();
  const { singleSignOn } = useConfig();
  const [html] = useModuleContent('login-link');
  const className = 'grr-header__auth grr-header__auth--login';
  return html && !singleSignOn?.isCas ? (
    <Html as="span" className={className} html={html} />
  ) : (
    <span className={className}>
      {singleSignOn?.isCas ? (
        <>
          <a href={singleSignOnUrl(null)}>{t('authentification')}</a>
          <br />
          <small>
            <i>
              <Link to="/login" reloadDocument>{t('connect_local')}</Link>
            </i>
          </small>
        </>
      ) : (
        <Link to="/login" reloadDocument>{t('connect')}</Link>
      )}
    </span>
  );
}
