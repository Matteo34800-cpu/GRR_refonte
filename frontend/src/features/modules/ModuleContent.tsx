import { useQuery } from '@tanstack/react-query';

import { api } from '../../shared/api/client';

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
  return useModuleContent(place, room).map((html, index) => <div key={index} className={className} dangerouslySetInnerHTML={{ __html: html }} />);
}

/** Lien de connexion du bandeau, qu'un module peut remplacer. */
export function LoginLink({ label }: { label: string }) {
  const [html] = useModuleContent('login-link');
  const className = 'grr-header__auth grr-header__auth--login';
  return html ? (
    <span className={className} dangerouslySetInnerHTML={{ __html: html }} />
  ) : (
    <span className={className}>
      <a href="/login">{label}</a>
    </span>
  );
}
