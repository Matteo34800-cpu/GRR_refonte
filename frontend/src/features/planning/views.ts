/** Plannings, avec celui qu'on ouvre depuis chacun en choisissant une ressource ou tout un domaine. */
export const views = {
  jour: { ofRoom: 'jour', ofArea: 'jour' },
  semaine: { ofRoom: 'semaine', ofArea: 'semaine_all' },
  semaine_all: { ofRoom: 'semaine', ofArea: 'semaine_all' },
  mois: { ofRoom: 'mois', ofArea: 'mois_all' },
  mois_all: { ofRoom: 'mois', ofArea: 'mois_all' },
  mois2_all: { ofRoom: 'mois', ofArea: 'mois2_all' },
} as const;

export type PlanningView = keyof typeof views;

/** Semaine ou mois d'une seule ressource. */
export function isRoomView(view: PlanningView): boolean {
  return view === 'semaine' || view === 'mois';
}

/** Le mois en tableau est trop serré pour y déplacer une réservation à la souris. */
export function canMoveIn(view: PlanningView): boolean {
  return view !== 'mois2_all';
}
