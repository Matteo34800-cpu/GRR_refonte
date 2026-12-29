const BOOTSTRAP = 'jslib/bootstrap/css/bootstrap.min.css';
const FONT_AWESOME = 'jslib/fontawesome-free/css/all.min.css';
const ADMINISTRATION = [FONT_AWESOME, 'jslib/toastr/toastr.min.css', 'jslib/summernote/summernote-lite.min.css', 'css/adminlte/adminlte.min.css'];

/** L'administration a son propre habillage : on y entre et on en sort par un chargement complet de la page. */
export const isAdministration = (pathname: string) => /^\/admin(\/|$)/.test(pathname);

/**
 * Feuilles de style de GRR, dans l'ordre de l'ancienne version : le thème choisi passe après le thème de base.
 * La page de connexion n'a jamais chargé Bootstrap ; on y accède toujours par un chargement complet de la page.
 */
function sheetsFor(pathname: string, theme: string): string[] {
  if (isAdministration(pathname)) {
    return ADMINISTRATION;
  }
  return [
    ...(pathname === '/login' ? [] : [BOOTSTRAP]),
    'css/themes/default/css/style.css',
    ...(theme === 'default' ? [] : [`css/themes/${theme}/css/style.css`]),
    'css/grr-header.css',
    'jslib/select2/css/select2.min.css',
    FONT_AWESOME,
  ];
}

export function ThemeStyles({ theme }: { theme: string }) {
  return sheetsFor(window.location.pathname, theme).map((sheet) => <link key={sheet} rel="stylesheet" href={`/legacy/${sheet}`} precedence="legacy" />);
}
