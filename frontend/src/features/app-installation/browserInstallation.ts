/** Proposition d'installation du navigateur (Chrome et Edge), absente des types de TypeScript. */
interface InstallPrompt extends Event {
  prompt: () => Promise<void>;
  userChoice: Promise<{ outcome: 'accepted' | 'dismissed' }>;
}

interface State {
  prompt: InstallPrompt | null;
  isInstalled: boolean;
}

// Le navigateur ne prévient qu'une fois, parfois avant le premier affichage : on écoute dès le chargement
let state: State = { prompt: null, isInstalled: matchMedia('(display-mode: standalone)').matches };
const listeners = new Set<() => void>();

function change(next: State) {
  state = next;
  listeners.forEach((notify) => notify());
}

window.addEventListener('beforeinstallprompt', (event) => {
  event.preventDefault();
  change({ ...state, prompt: event as InstallPrompt });
});
window.addEventListener('appinstalled', () => change({ prompt: null, isInstalled: true }));

export function subscribe(listener: () => void) {
  listeners.add(listener);
  return () => void listeners.delete(listener);
}

export const getState = () => state;

/** Faux si le navigateur ne propose rien ou si la personne refuse. */
export async function install(): Promise<boolean> {
  const { prompt } = state;
  if (!prompt) {
    return false;
  }
  // Une proposition ne sert qu'une fois
  change({ ...state, prompt: null });
  await prompt.prompt();
  return (await prompt.userChoice).outcome === 'accepted';
}
