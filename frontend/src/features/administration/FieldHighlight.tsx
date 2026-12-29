import { useEffect } from 'react';
import { useLocation } from 'react-router';

const DURATION = 2500;

/** Quand l'adresse désigne un champ (« #p_company »), le montre et le met en évidence un instant. */
export function FieldHighlight() {
  const { hash, key } = useLocation();
  useEffect(() => {
    const field = hash ? document.getElementById(decodeURIComponent(hash.slice(1))) : null;
    const block = field?.closest('.form-group, .custom-control, tr') ?? field;
    if (!block) {
      return;
    }
    block.scrollIntoView?.({ block: 'center' });
    block.classList.add('bg-warning', 'rounded');
    field?.focus({ preventScroll: true });
    const timer = setTimeout(() => block.classList.remove('bg-warning'), DURATION);
    return () => {
      clearTimeout(timer);
      block.classList.remove('bg-warning');
    };
  }, [hash, key]);
  return null;
}
