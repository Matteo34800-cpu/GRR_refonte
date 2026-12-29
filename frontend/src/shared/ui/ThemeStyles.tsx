import { useLocation } from 'react-router';

const BOOTSTRAP = '/libraries/bootstrap.min.css';
const FONT_AWESOME = '/libraries/fontawesome-free/css/all.min.css';
const DEFAULT_THEME = '/styles/themes/default.css';
const ADMINISTRATION = [FONT_AWESOME, '/libraries/toastr.min.css', '/libraries/summernote/summernote-lite.min.css', '/libraries/adminlte.min.css'];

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
    ...(pathname === '/login' ? [] : [BOOTSTRAP]),
    DEFAULT_THEME,
    ...(theme === 'default' ? [] : [`/styles/themes/${theme}.css`]),
    '/styles/header.css',
    ...(theme === 'perso' && customColors ? [customColors] : []),
    '/libraries/select2.min.css',
    FONT_AWESOME,
    ...(customCss ? [customCss] : []),
  ];
}

export function ThemeStyles(props: Props) {
  const { pathname } = useLocation();
  return isAdministration(pathname) ? <AdministrationStyles /> : <Sheets paths={sheetsFor(pathname, props)} />;
}

export function AdministrationStyles() {
  return <Sheets paths={ADMINISTRATION} />;
}

/** Habillage de base, avant de connaître le thème choisi. */
export function DefaultStyles() {
  return <Sheets paths={[DEFAULT_THEME]} />;
}

function Sheets({ paths }: { paths: string[] }) {
  return paths.map((sheet) => <link key={sheet} rel="stylesheet" href={sheet} precedence="grr" />);
}
