import type { HTMLAttributes } from 'react';

interface Props extends HTMLAttributes<HTMLElement> {
  as?: 'div' | 'p' | 'small' | 'span';
  html: string;
}

/** Texte mis en forme, qui vient de l'API, déjà nettoyé, ou des traductions. Jamais ce qu'une personne vient de saisir. */
export function Html({ as: Tag = 'div', html, ...attributes }: Props) {
  return <Tag {...attributes} dangerouslySetInnerHTML={{ __html: html }} />;
}
