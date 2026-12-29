import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { NumberField, RadioChoices } from '../form/fields';
import { SettingsLayout } from './SettingsLayout';
import { useSettingsForm } from './useSettingsForm';

interface Values {
  allow_search_level: number;
  default_report_days: number;
}

export const SEARCH_LABELS = { allow_search_level: 'allow_search_level_msg', default_report_days: 'default_report_days_explain' };

export function SearchSettingsPage() {
  const { t } = useI18n();
  const form = useSettingsForm<Values>('admin_page_stat', SEARCH_LABELS);
  const { label, ...access } = form.field('allow_search_level');
  return (
    <SettingsLayout form={form}>
      <Card title={t('admin_config2')} icon="lock" className="">
        <h5>{label}</h5>
        <RadioChoices
          {...access}
          choices={[
            [0, t('allow_search_level0')],
            [1, t('allow_search_level1')],
            [2, t('allow_search_level2')],
            [6, t('allow_search_level5')],
          ]}
        />
      </Card>
      <Card title={t('admin_config6')} icon="brush" className="">
        <NumberField {...form.field('default_report_days')} columns={[8, 4]} min={0} />
      </Card>
    </SettingsLayout>
  );
}
