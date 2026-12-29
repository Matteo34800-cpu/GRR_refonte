import { useConfig } from '../../shared/api/config';
import { ClassicLoginPage } from './ClassicLoginPage';
import { DemoLoginButton } from './DemoLoginButton';
import { IllustratedLoginPage } from './IllustratedLoginPage';

/** L'administrateur choisit entre deux présentations de la page de connexion. */
export function LoginPage() {
  return (
    <>
      {useConfig().loginTemplate === 2 ? <IllustratedLoginPage /> : <ClassicLoginPage />}
      {import.meta.env.DEV && <DemoLoginButton />}
    </>
  );
}
