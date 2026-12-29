import type { Navigation } from './api';

/** Une classe « typeX » par couleur de réservation, comme dans l'ancienne version. */
export function PlanningColors({ colors }: Pick<Navigation, 'colors'>) {
  const rules = Object.entries(colors).map(([key, { background, text, icon }]) => {
    const cell = `td.type${CSS.escape(key)}`;
    return [
      `${cell}{background:${safe(background)} !important;color:${safe(text)} !important}`,
      `${cell} a.lienCellule{color:${safe(text)} !important}`,
      `${cell} i.icone{color:${safe(icon)} !important}`,
    ].join('\n');
  });
  return <style>{rules.join('\n')}</style>;
}

/** Une couleur saisie dans l'administration ne doit pas pouvoir ajouter d'autres règles. */
function safe(color: string): string {
  return /^[#\w(),.% ]+$/.test(color) ? color : 'inherit';
}
