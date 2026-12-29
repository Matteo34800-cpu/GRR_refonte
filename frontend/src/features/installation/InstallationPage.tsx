import { useState, type ReactNode } from 'react';
import { Link, Navigate, useSearchParams } from 'react-router';

import { createTranslate } from '../../shared/i18n/i18n';
import { AdministrationStyles } from '../../shared/ui/ThemeStyles';
import { Card } from '../administration/form/Card';
import { useInstallation, type Installation } from './api';
import { DatabaseStep } from './DatabaseStep';
import { InstallationFrame } from './InstallationFrame';
import { DBMS, EMPTY_CONNECTION } from './model';
import { RequirementsStep } from './RequirementsStep';
import { ServerStep } from './ServerStep';
import { SiteStep } from './SiteStep';
import { TextsContext, useTexts } from './texts';

const LAST_STEP = 5;

/** Assistant d'installation. Rien n'est gardé sur le serveur avant la dernière étape : recharger la page fait recommencer. */
export function InstallationPage() {
  const [query, setQuery] = useSearchParams();
  const installation = useInstallation(query.get('langue'));
  const [step, setStep] = useState(0);
  const isOpen = installation.server !== null;

  return (
    <TextsContext value={createTranslate(installation.texts)}>
      <AdministrationStyles />
      <InstallationFrame installation={installation} step={isOpen ? step : LAST_STEP}>
        {isOpen ? <Steps installation={installation} step={step} onStep={setStep} onLocaleChange={(langue) => setQuery({ langue }, { replace: true })} /> : <Closed installation={installation} />}
      </InstallationFrame>
    </TextsContext>
  );
}

interface StepsProps {
  installation: Installation;
  step: number;
  onStep: (step: number) => void;
  onLocaleChange: (locale: string) => void;
}

function Steps({ installation, step, onStep, onLocaleChange }: StepsProps) {
  const t = useTexts();
  const [connection, setConnection] = useState(EMPTY_CONNECTION);
  const [databases, setDatabases] = useState<string[]>([]);
  const { server } = installation;

  if (!server) {
    return null;
  }
  if (!server.connectionFile.isWritable) {
    return <FileRights name={server.connectionFile.name} />;
  }
  switch (step) {
    case 0:
      return <RequirementsStep installation={installation} server={server} onLocaleChange={onLocaleChange} onNext={() => onStep(1)} />;
    case 1:
      return (
        <ServerStep
          connection={connection}
          onNext={(accepted, found) => {
            setConnection(accepted);
            setDatabases(found);
            onStep(2);
          }}
        />
      );
    case 2:
      return (
        <DatabaseStep
          connection={connection}
          databases={databases}
          fileName={server.connectionFile.name}
          onNext={(chosen) => {
            setConnection(chosen);
            onStep(3);
          }}
        />
      );
    case 3:
      return <SiteStep installation={installation} server={server} connection={connection} onNext={() => onStep(4)} />;
    case 4:
      return (
        <Card title={t('etape4_titre')} className="card-primary" footer={<NextButton onClick={() => onStep(LAST_STEP)}>{t('suivant')}</NextButton>}>
          <p>{t('etape4_texte')}</p>
        </Card>
      );
    default:
      return <Finished />;
  }
}

function Finished() {
  const t = useTexts();
  const [before, after] = t('termine_connexion').split('%identifiant%');
  return (
    <Card
      title={t('etape5_titre')}
      className="card-success"
      footer={
        <div className="text-center">
          {/* Chargement complet : les feuilles de style de l'assistant ne doivent pas rester */}
          <Link to="/login" className="btn btn-success" reloadDocument>
            {t('se_connecter')}
          </Link>
        </div>
      }
    >
      <p>{t('termine_texte')}</p>
      <p>
        {before}
        <b>ADMINISTRATEUR</b>
        {after}
      </p>
    </Card>
  );
}

function FileRights({ name }: { name: string }) {
  const t = useTexts();
  return (
    <Card title={t('droits_titre', DBMS)} className="card-danger" footer={<NextButton onClick={() => window.location.reload()}>{t('continuer')}</NextButton>}>
      <p>{t('droits_ecriture', { '%fichier%': name })}</p>
      <p>{t('droits_ftp')}</p>
    </Card>
  );
}

/** Une base est déjà configurée : l'assistant ne sert plus, il dit seulement ce qui ne va pas. */
function Closed({ installation }: { installation: Installation }) {
  const t = useTexts();
  if (installation.state === 'outdated') {
    return <Navigate to="/installation/maj.php" replace />;
  }
  const messages: Record<Exclude<Installation['state'], 'outdated'>, string> = {
    missing: '',
    unreachable: t('connexion_echec'),
    tables_missing: `${t('erreur_tables')} ${installation.missingTables.join(', ')}`,
    settings_missing: t('erreur_reglages', { '%table%': 'setting' }),
    installed: t('deja_installe'),
  };
  return (
    <Card
      title={t('etape5_erreur_titre')}
      className="card-danger"
      footer={
        <div className="text-right">
          <Link to="/" className="btn btn-danger" reloadDocument>
            {t('retour')}
          </Link>
        </div>
      }
    >
      <p>{messages[installation.state]}</p>
    </Card>
  );
}

function NextButton({ onClick, children }: { onClick: () => void; children: ReactNode }) {
  return (
    <div className="text-right">
      <button type="button" className="btn btn-primary" onClick={onClick}>
        {children}
      </button>
    </div>
  );
}
