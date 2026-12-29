import { Navigate, useRouteError } from 'react-router';

import { ApiError } from '../shared/api/client';

const MESSAGES: Record<string, string> = {
  database_unreachable: 'La base de données ne répond pas. Si cela dure, vérifiez les informations de connexion du fichier « connect.inc.php ».',
};

/** Rien n'a pu être chargé, pas même les traductions. */
export function StartupError() {
  const error = useRouteError();
  const key = error instanceof ApiError ? error.message : '';
  if (key === 'not_installed') {
    return <Navigate to="/installation" replace />;
  }
  return (
    <div style={{ textAlign: 'center' }} role="alert">
      <h1>Gestion et Réservation de Ressources</h1>
      <p>{MESSAGES[key] ?? 'GRR ne répond pas.'}</p>
      <p>
        <button type="button" onClick={() => window.location.reload()}>
          Réessayer
        </button>
      </p>
    </div>
  );
}
