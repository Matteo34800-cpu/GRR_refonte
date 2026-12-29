import { useEffect, useEffectEvent, type RefObject } from 'react';

/** Appelle `onDismiss` quand on clique en dehors de l'élément ou qu'on appuie sur Échap, tant qu'il est ouvert. */
export function useDismiss(container: RefObject<HTMLElement | null>, isOpen: boolean, onDismiss: (reason: 'click' | 'escape') => void) {
  const dismiss = useEffectEvent(onDismiss);

  useEffect(() => {
    if (!isOpen) {
      return;
    }
    const onClick = (event: MouseEvent) => {
      if (!container.current?.contains(event.target as Node)) {
        dismiss('click');
      }
    };
    const onKeyDown = (event: KeyboardEvent) => {
      if (event.key === 'Escape') {
        dismiss('escape');
      }
    };
    document.addEventListener('click', onClick);
    document.addEventListener('keydown', onKeyDown);
    return () => {
      document.removeEventListener('click', onClick);
      document.removeEventListener('keydown', onKeyDown);
    };
  }, [container, isOpen]);
}
