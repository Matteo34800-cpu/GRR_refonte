import { useLocation } from 'react-router';

/** Réponse provisoire pour les pages de l'ancienne version qui ne sont pas encore portées. */
export function NotPortedPage() {
  const { pathname } = useLocation();
  return (
    <div className="center">
      <h1>Page pas encore portée</h1>
      <p>« {pathname} » arrivera dans une prochaine branche.</p>
    </div>
  );
}
