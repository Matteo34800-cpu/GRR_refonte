import { useEffect } from 'react';

const BODY_CLASSES = ['sidebar-mini', 'layout-fixed'];
/** En dessous, le menu recouvre la page au lieu de la décaler. */
const NARROW_SCREEN = 992;

/** AdminLTE met en page d'après les classes de <body>, que React ne gère pas. */
export function useAdminBody(isMenuToggled: boolean) {
  useEffect(() => {
    document.body.classList.add(...BODY_CLASSES);
    return () => document.body.classList.remove(...BODY_CLASSES);
  }, []);
  useEffect(() => {
    const isNarrow = window.innerWidth < NARROW_SCREEN;
    document.body.classList.toggle('sidebar-collapse', isNarrow !== isMenuToggled);
    document.body.classList.toggle('sidebar-open', isNarrow && isMenuToggled);
    return () => document.body.classList.remove('sidebar-collapse', 'sidebar-open');
  }, [isMenuToggled]);
}
