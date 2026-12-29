import { createContext, useContext, type ReactNode } from 'react';
import { createPortal } from 'react-dom';

/** Emplacement du sous-titre, dans le titre de la page. */
export const SubtitleSlot = createContext<HTMLElement | null>(null);

/** Précise le titre de la page, quand il dépend de ce qu'elle affiche. */
export function Subtitle({ children }: { children: ReactNode }) {
  const slot = useContext(SubtitleSlot);
  return slot && createPortal(<> - {children}</>, slot);
}
