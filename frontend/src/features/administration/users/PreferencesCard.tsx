import { useConfig } from '../../../shared/api/config';
import { useI18n } from '../../../shared/i18n/i18n';
import type { Preferences } from '../../account/api';
import { LIST_TYPES } from '../../account/preferences';
import { Card } from '../form/Card';
import { SelectField } from '../form/fields';
import { PlaceFields } from '../form/PlaceFields';
import type { Binding } from '../form/useForm';
import type { FormChoices } from './api';

const COLUMNS: [number, number] = [6, 6];

export function PreferencesCard({ choices: { sites, areas, themes }, value, onChange }: { choices: FormChoices } & Binding<Preferences>) {
  const { t } = useI18n();
  const { locales } = useConfig();
  const change = (changes: Partial<Preferences>) => onChange({ ...value, ...changes });
  const byAdministrator = ['', t('compte_choix_admin')] as const;

  return (
    <Card title={t('admin_user_parametres_affichage')} icon="user-gear" className="col-12">
      <SelectField
        id="p_area_list_format"
        label={t('explain_area_list_format')}
        columns={COLUMNS}
        choices={Object.entries(LIST_TYPES).map(([type, label]) => [type, t(label)])}
        value={value.listType}
        onChange={(listType) => change({ listType })}
      />
      <PlaceFields {...{ sites, areas, value }} columns={COLUMNS} onChange={change} />
      <SelectField
        id="p_default_css"
        label={t('explain_css')}
        columns={COLUMNS}
        choices={[byAdministrator, ...themes.map(({ id, name }) => [id, name] as const)]}
        value={value.theme}
        onChange={(theme) => change({ theme })}
      />
      <SelectField
        id="p_default_language"
        label={t('choose_language')}
        columns={COLUMNS}
        choices={[byAdministrator, ...locales.map(({ code, name }) => [code, name] as const)]}
        value={value.locale}
        onChange={(locale) => change({ locale })}
      />
    </Card>
  );
}
