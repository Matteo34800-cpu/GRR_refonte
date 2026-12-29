import { Link } from 'react-router';

import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';
import { useRoomSheet } from './api';
import './room-card.css';

/** Résumé de la ressource sous son planning, avec un lien vers sa fiche. */
export function RoomCard({ room }: { room: number }) {
  const { t } = useI18n();
  const { data } = useRoomSheet(room);
  if (!data) {
    return null;
  }
  const { name, description, commentHtml, pictures } = data;
  return (
    <article className="resource-card" aria-labelledby="resource-card-title">
      {pictures[0] && <img className="resource-card__photo" src={pictures[0]} alt={`${t('Image_de_la_ressource')} — ${name}`} loading="lazy" />}
      <div className="resource-card__body">
        <h2 id="resource-card-title">{name}</h2>
        {description && <p>{description}</p>}
        {commentHtml && <p>{htmlToText(commentHtml)}</p>}
        <Link to={`/ressourcefiche?id_room=${room}`}>
          {t('fiche_ressource')} <Icon name="arrow-right" />
        </Link>
      </div>
    </article>
  );
}

/** Garde les retours à la ligne, mais ni images ni mise en forme. */
function htmlToText(html: string): string {
  const withLines = html.replace(/<br\s*\/?>|<\/(p|div|li)>/gi, '\n');
  return (new DOMParser().parseFromString(withLines, 'text/html').body.textContent ?? '').trim();
}
