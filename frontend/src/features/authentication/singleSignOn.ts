const ATTEMPTED_KEY = 'single_sign_on_attempted';

/** Adresse qui fait reconnaître la personne par la connexion unique, puis ouvre la page demandée. */
export function singleSignOnUrl(returnUrl: string | null, isSilent = false): string {
  const query = new URLSearchParams({ ...(returnUrl && { url: returnUrl }), ...(isSilent && { silent: '1' }) }).toString();
  return `/api/sso/login${query && `?${query}`}`;
}

/** Ouvrir l'accueil n'essaie la connexion unique qu'une fois par onglet : un échec ne tourne pas en boucle. */
export const wasSignOnAttempted = () => sessionStorage.getItem(ATTEMPTED_KEY) !== null;

export const skipAutomaticSignOn = () => sessionStorage.setItem(ATTEMPTED_KEY, '1');
