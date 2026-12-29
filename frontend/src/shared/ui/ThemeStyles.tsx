import { useLocation } from 'react-router';

const BOOTSTRAP = 'jslib/bootstrap/css/bootstrap.min.css';
const FONT_AWESOME = 'jslib/fontawesome-free/css/all.min.css';
const DEFAULT_THEME = 'css/themes/default/css/style.css';
const ADMINISTRATION = [FONT_AWESOME, 'jslib/toastr/toastr.min.css', 'jslib/summernote/summernote-lite.min.css', 'css/adminlte/adminlte.min.css'];

/** L'administration a son propre habillage : on y entre et on en sort par un chargement complet de la page. */
export const isAdministration = (pathname: string) => /^\/admin(\/|$)/.test(pathname);

interface Props {
  theme: string;
  customColors: string | null;
  customCss: string | null;
}

/**
 * Feuilles de style de GRR, dans l'ordre de l'ancienne version : le thème choisi passe après le thème de base, et ce que l'administrateur ajoute passe après les deux.
 * La page de connexion n'a jamais chargé Bootstrap ; on y accède toujours par un chargement complet de la page.
 */
function sheetsFor(pathname: string, { theme, customColors, customCss }: Props): string[] {
  return [
    ...(pathname === '/login' ? [] : [legacy(BOOTSTRAP)]),
    legacy(DEFAULT_THEME),
    ...(theme === 'default' ? [] : [legacy(`css/themes/${theme}/css/style.css`)]),
    legacy('css/grr-header.css'),
    ...(theme === 'perso' && customColors ? [customColors] : []),
    legacy('jslib/select2/css/select2.min.css'),
    legacy(FONT_AWESOME),
    ...(customCss ? [customCss] : []),
  ];
}

const legacy = (path: string) => `/legacy/${path}`;

export function ThemeStyles(props: Props) {
  const { pathname } = useLocation();
  return isAdministration(pathname) ? <AdministrationStyles /> : <Sheets paths={sheetsFor(pathname, props)} />;
}

export function AdministrationStyles() {
  return <Sheets paths={ADMINISTRATION.map(legacy)} />;
}

/** Habillage de base, avant de connaître le thème choisi. */
export function DefaultStyles() {
  return <Sheets paths={[legacy(DEFAULT_THEME)]} />;
}

function Sheets({ paths }: { paths: string[] }) {
  return paths.map((sheet) => <link key={sheet} rel="stylesheet" href={sheet} precedence="legacy" />);
}
