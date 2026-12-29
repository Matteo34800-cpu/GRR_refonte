import { useQueryErrorResetBoundary } from '@tanstack/react-query';
import { Component, useEffect, type ReactNode } from 'react';
import { useRouteError } from 'react-router';

import { ApiError } from '../api/client';
import { useI18n } from '../i18n/i18n';

export const NOT_FOUND = 'Page introuvable';
const UNEXPECTED = 'Cette page n’a pas pu être affichée. L’adresse est peut-être incomplète.';

/** Remplace une page qu'on ne peut pas afficher : refus de l'API, adresse incomplète ou défaut du programme. */
export function PageError({ error }: { error: unknown }) {
  const { t } = useI18n();
  const { reset } = useQueryErrorResetBoundary();
  // Sans cela, revenir sur la page redonnerait la même erreur sans interroger l'API
  useEffect(reset, [reset]);
  const { message, params } = error instanceof ApiError ? error : { message: UNEXPECTED, params: {} };

  return (
    <div className="center" role="alert">
      <h2>{t(message, params)}</h2>
      <p>
        <button type="button" className="btn btn-default" onClick={() => window.history.back()}>
          {t('returnprev')}
        </button>{' '}
        <a className="btn btn-default" href="/">
          {t('welcome')}
        </a>
      </p>
    </div>
  );
}

/** Même message, pour les erreurs que le routeur a interceptées. */
export function RouteError() {
  return <PageError error={useRouteError()} />;
}

/** Garde ce qui l'entoure affiché (menu de l'administration) quand son contenu échoue. */
export class PageErrorBoundary extends Component<{ children: ReactNode; fallback?: (error: unknown) => ReactNode }, { error: unknown }> {
  state = { error: null };

  static getDerivedStateFromError(error: unknown) {
    return { error };
  }

  render() {
    const { children, fallback = (error: unknown) => <PageError error={error} /> } = this.props;
    return this.state.error === null ? children : fallback(this.state.error);
  }
}
