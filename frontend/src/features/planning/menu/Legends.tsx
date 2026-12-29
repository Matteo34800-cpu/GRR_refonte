import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import type { Navigation } from '../api';
import { planningIcons } from '../icons';

const TYPES_PER_ROW = 2;

export function TypeLegend({ types }: { types: NonNullable<Navigation['typeLegend']> }) {
  const { t } = useI18n();
  const rows = Array.from({ length: Math.ceil(types.length / TYPES_PER_ROW) }, (_, row) => types.slice(row * TYPES_PER_ROW, (row + 1) * TYPES_PER_ROW));
  return (
    <table className="legende">
      <caption>{t('show_color_key')}</caption>
      <tbody>
        {rows.map((row, index) => (
          <tr key={index}>
            {row.map(({ name, color }) => (
              <td key={color} className={`type${color}`}>
                {name}
              </td>
            ))}
            {row.length < TYPES_PER_ROW && <td />}
          </tr>
        ))}
      </tbody>
    </table>
  );
}

export function IconLegend({ icons }: { icons: NonNullable<Navigation['iconLegend']> }) {
  const { t } = useI18n();
  return (
    <table className="legende legende-icones">
      <caption>{t('show_icon_key')}</caption>
      <tbody>
        {icons.map((name) => {
          const { icon, label, className = '' } = planningIcons[name];
          return (
            <tr key={name}>
              <td className="text-left">
                <Icon name={icon} className={`fa-fw mr-1 ${className}`} />
                {t(label)}
              </td>
            </tr>
          );
        })}
      </tbody>
    </table>
  );
}
