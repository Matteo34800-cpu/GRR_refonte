const BOOTSTRAP = 'jslib/bootstrap/css/bootstrap.min.css';

/**
 * Feuilles de style de GRR, dans l'ordre de l'ancienne version : le thème choisi passe après le thème de base.
 * La page de connexion n'a jamais chargé Bootstrap ; on y accède toujours par un chargement complet de la page.
 */
export function ThemeStyles({ theme }: { theme: string }) {
  const sheets = [
    ...(window.location.pathname === '/login' ? [] : [BOOTSTRAP]),
    'css/themes/default/css/style.css',
    ...(theme === 'default' ? [] : [`css/themes/${theme}/css/style.css`]),
    'css/grr-header.css',
    'jslib/select2/css/select2.min.css',
    'jslib/fontawesome-free/css/all.min.css',
  ];
  return sheets.map((sheet) => <link key={sheet} rel="stylesheet" href={`/legacy/${sheet}`} precedence="legacy" />);
}
