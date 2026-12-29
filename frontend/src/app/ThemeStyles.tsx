/** Feuilles de style de GRR, dans l'ordre de l'ancienne version : le thème choisi passe après le thème de base. */
export function ThemeStyles({ theme }: { theme: string }) {
  const sheets = [
    'jslib/bootstrap/css/bootstrap.min.css',
    'css/themes/default/css/style.css',
    ...(theme === 'default' ? [] : [`css/themes/${theme}/css/style.css`]),
    'css/grr-header.css',
    'jslib/fontawesome-free/css/all.min.css',
  ];
  return sheets.map((sheet) => <link key={sheet} rel="stylesheet" href={`/legacy/${sheet}`} precedence="legacy" />);
}
