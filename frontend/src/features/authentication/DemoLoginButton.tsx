import { useMutation } from '@tanstack/react-query';
import { useSearchParams } from 'react-router';

import { openPage, safeReturnPath, signIn } from './session';

// Compte créé par la commande app:demo:install du backend
const DEMO_ACCOUNT = { login: 'ALICE', password: 'Demo-1234' };

/** Temporaire : connexion en un clic pendant la refonte. LoginPage ne l'affiche qu'en développement. */
export function DemoLoginButton() {
  const [query] = useSearchParams();
  const { mutate, isPending, isError } = useMutation({
    mutationFn: () => signIn(DEMO_ACCOUNT.login, DEMO_ACCOUNT.password),
    onSuccess: () => openPage(safeReturnPath(query.get('url'))),
  });

  return (
    <div style={{ position: 'fixed', right: 16, bottom: 16, textAlign: 'right' }}>
      {isError && (
        <p role="alert" className="avertissement">
          Connexion avec le compte de démo impossible
        </p>
      )}
      <button type="button" className="btn btn-warning" disabled={isPending} onClick={() => mutate()}>
        Compte de démo (temporaire)
      </button>
    </div>
  );
}
