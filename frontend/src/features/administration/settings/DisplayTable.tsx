import { useI18n } from '../../../shared/i18n/i18n';
import type { Binding } from '../form/useForm';

export interface DisplayChoice extends Binding<boolean> {
  id: string;
  label: string;
  /** Le réglage enregistre « cacher » et non « afficher ». */
  isInverted?: boolean;
}

/** Tableau de choix « afficher » ou « ne pas afficher ». */
export function DisplayTable({ choices }: { choices: DisplayChoice[] }) {
  const { t } = useI18n();
  return (
    <table className="table table-sm">
      <thead>
        <tr>
          <th />
          <th className="text-center" style={{ width: '25%' }}>
            {t('afficher_oui')}
          </th>
          <th className="text-center" style={{ width: '25%' }}>
            {t('afficher_non')}
          </th>
        </tr>
      </thead>
      <tbody>
        {choices.map(({ id, label, value, onChange, isInverted = false }) => (
          <tr key={id}>
            <td>{label}</td>
            {[!isInverted, isInverted].map((choice, index) => {
              const name = index === 0 ? id : `${id}_non`;
              return (
                <td key={name} className="text-center">
                  <div className="custom-control custom-radio">
                    <input type="radio" className="custom-control-input" id={name} name={id} checked={value === choice} onChange={() => onChange(choice)} />
                    <label className="custom-control-label" htmlFor={name}>
                      <span className="sr-only">
                        {label} : {t(index === 0 ? 'afficher_oui' : 'afficher_non')}
                      </span>
                    </label>
                  </div>
                </td>
              );
            })}
          </tr>
        ))}
      </tbody>
    </table>
  );
}
