import { useSuspenseQuery } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { HtmlEditor } from '../../../shared/ui/html-editor/HtmlEditor';
import { Card } from '../form/Card';
import { TextField } from '../form/fields';
import { useForm } from '../form/useForm';
import { useSave } from '../form/useSave';
import { SettingsLayout } from '../settings/SettingsLayout';

interface Terms {
  title: string;
  html: string;
}

/** Conditions générales d'utilisation. */
export function TermsPage() {
  const { t } = useI18n();
  const { data } = useSuspenseQuery({ queryKey: ['admin', 'terms'], queryFn: () => api.get<Terms>('/admin/terms') });
  const { values, bind } = useForm(data);
  const save = useSave(() => api.put('/admin/terms', values));
  return (
    <SettingsLayout
      form={{
        isSaving: save.isPending,
        submit: (event) => {
          event.preventDefault();
          save.mutate();
        },
      }}
    >
      <Card title={t('cgu_titre')} icon="lock" className="">
        <p>{t('cgu_grr')}</p>
        <TextField id="p_titre" label={t('admin_champ_titre')} columns={[2, 10]} maxLength={255} {...bind('title')} />
        <HtmlEditor id="summernote" label={t('cgu_titre')} {...bind('html')} />
      </Card>
    </SettingsLayout>
  );
}
