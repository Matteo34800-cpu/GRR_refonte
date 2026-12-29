import { Card } from '../administration/form/Card';
import type { Installation, Server } from './api';
import { DBMS } from './model';
import { useTexts } from './texts';

interface Props {
  installation: Installation;
  server: Server;
  onLocaleChange: (locale: string) => void;
  onNext: () => void;
}

export function RequirementsStep({ installation, server, onLocaleChange, onNext }: Props) {
  const t = useTexts();
  return (
    <>
      <Card title={`${t('langue_titre')} / Language`} icon="language" className="card-primary">
        <p>{t('langue_texte')}</p>
        <div className="row">
          {installation.locales.map(({ code, name }) => (
            <div key={code} className="col-6 col-md-4 col-lg-3 mb-2">
              <button
                type="button"
                lang={code.slice(0, 2)}
                aria-pressed={code === installation.locale}
                className={`btn btn-block text-left ${code === installation.locale ? 'btn-primary' : 'btn-outline-secondary'}`}
                onClick={() => onLocaleChange(code)}
              >
                <img src={`/legacy/images/drapeaux/${code}_dp.png`} alt="" width="20" height="13" className="mr-1" /> {name}
              </button>
            </div>
          ))}
        </div>
      </Card>
      <Card
        title={t('prerequis_titre')}
        className="card-info"
        footer={
          <div className="text-center">
            <button type="button" className="btn btn-success" onClick={onNext}>
              {t('installer')}
            </button>
          </div>
        }
      >
        <p>{t('prerequis_compatibilite')}</p>
        <p>{t('prerequis_codes', DBMS)}</p>
        <p>{t('prerequis_licence')}</p>
        <p>{t('prerequis_responsabilite')}</p>
        <Checks server={server} />
      </Card>
    </>
  );
}

function Checks({ server }: { server: Server }) {
  const t = useTexts();
  return (
    <div className="table-responsive">
      <table className="table table-striped mb-0">
        <thead>
          <tr>
            <th>{t('col_composant')}</th>
            <th>{t('col_statut')}</th>
            <th>{t('col_commentaire')}</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>PHP &gt;= {server.php.minimum}</td>
            <td>
              <span className="badge bg-green">{server.php.version}</span>
            </td>
            <td />
          </tr>
          <tr>
            <td>
              MySQL &gt;= {server.minimumMysql} / MariaDB &gt;= {server.minimumMariaDb}
            </td>
            <td>-</td>
            <td>{t('controle_manuel')}</td>
          </tr>
          {server.extensions.map(({ name, isLoaded }) => (
            <tr key={name}>
              <td>PHP {name}</td>
              <td>
                <Status isGood={isLoaded} />
              </td>
              <td />
            </tr>
          ))}
          {server.folders.map(({ path, isWritable }) => (
            <tr key={path}>
              <td>{t('dossier_ecriture', { '%dossier%': path })}</td>
              <td>
                <Status isGood={isWritable} />
              </td>
              <td>{!isWritable && t('dossier_refuse', { '%dossiers%': path })}</td>
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function Status({ isGood }: { isGood: boolean }) {
  const t = useTexts();
  return <span className={`badge ${isGood ? 'bg-green' : 'bg-red'}`}>{t(isGood ? 'oui' : 'non')}</span>;
}
