import { useI18n } from '../../shared/i18n/i18n';
import { ErrorMessage } from '../../shared/ui/ErrorMessage';
import { useConnections } from './api';

const COLORS = { open: 'green', expired: 'red', closed: 'black' };

export function ConnectionsPage() {
  const { t } = useI18n();
  const { data: connections, error } = useConnections();
  return (
    <div>
      <p>{t('see_connexions_explain')}</p>
      {error && <ErrorMessage error={error} />}
      <table className="table-bordered">
        <thead>
          <tr>
            {['begining_of_session', 'end_of_session', 'ip_adress', 'navigator', 'referer'].map((title) => (
              <th key={title} className="col">
                {t(title)}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {connections?.map(({ start, end, ip, userAgent, referer, state }, index) => (
            // La liste n'est jamais réordonnée, et deux connexions peuvent partager la même seconde
            <tr key={index} style={{ color: COLORS[state] }}>
              {[start, end, ip, userAgent, referer].map((text, column) => (
                <td key={column} className="col">
                  {text}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}
