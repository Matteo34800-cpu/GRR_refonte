import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';
import { NumberField, Switch, TextField } from '../form/fields';
import { FloatingButtons } from '../form/FloatingButtons';
import { SecretField } from '../form/SecretField';
import { fieldId, useSettingsForm } from '../settings/useSettingsForm';

interface Values {
  api_actif: boolean;
  api_token_duree: number;
  verif_reservation_auto: boolean;
  /** Mots de passe : nuls pour garder ceux enregistrés. */
  motdepasse_verif_auto_grr: string | null;
  motdepasse_backup: string | null;
}

interface Context {
  apiUrl: string;
  activeTokens: number;
  hasTasksPassword: boolean;
  hasBackupPassword: boolean;
}

export const APPLICATION_LABELS = {
  api_actif: 'api_admin_activer',
  api_token_duree: 'api_admin_duree',
  verif_reservation_auto: 'suppression_automatique_des_reservations',
  motdepasse_verif_auto_grr: 'verif_reservation_auto2',
  motdepasse_backup: 'execution_automatique_backup_mdp',
};

/** Accès des autres programmes : l'API et les tâches lancées par le planificateur du serveur. */
export function ApplicationSettingsPage() {
  const { t } = useI18n();
  const [revokesTokens, setRevokesTokens] = useState(false);
  const form = useSettingsForm<Values, Context>('admin_application_interne', APPLICATION_LABELS, {
    alsoSave: async () => {
      form.change({ motdepasse_verif_auto_grr: null, motdepasse_backup: null });
      if (revokesTokens) {
        await api.delete('/admin/api-tokens');
        setRevokesTokens(false);
      }
    },
  });
  const { values, context, field } = form;
  const isScheduled = form.bind('verif_reservation_auto');
  const scheduledId = fieldId('verif_reservation_auto');
  return (
    <form onSubmit={form.submit}>
      <Card className="" icon="plug" title={t('api_admin_titre')}>
        <p>{t('api_admin_explain')}</p>
        <Switch {...field('api_actif')} isStrong />
        {values.api_actif && (
          <>
            <p>
              {t('api_admin_url')} <code>{context.apiUrl}</code>
            </p>
            <p className="text-muted">{t('api_admin_https')}</p>
            <NumberField {...field('api_token_duree')} min={1} max={365} columns={[6, 6]} />
            <p>
              {t('api_admin_nb_jetons')} <b>{context.activeTokens}</b>
            </p>
            <Switch id="p_api_revoquer" className="custom-switch-on-danger" label={t('api_admin_revoquer')} isStrong value={revokesTokens} onChange={setRevokesTokens} />
          </>
        )}
      </Card>
      <Card className="" icon="clock" title={t('suppression_automatique_des_reservations')}>
        <p>{t('Explications_suppression_automatique_des_reservations')}</p>
        {[false, true].map((choice) => (
          <div key={String(choice)}>
            <input type="radio" id={`${scheduledId}${choice ? '' : '_0'}`} name={scheduledId} checked={isScheduled.value === choice} onChange={() => isScheduled.onChange(choice)} />{' '}
            <label htmlFor={`${scheduledId}${choice ? '' : '_0'}`}>{t(`verif_reservation_auto${choice ? 1 : 0}`)}</label>
          </div>
        ))}
        <br />
        {values.verif_reservation_auto && (
          <TextField
            {...field('motdepasse_verif_auto_grr')}
            type="password"
            autoComplete="new-password"
            placeholder={context.hasTasksPassword ? t('admin_config_ldap_pwd_inchange') : ''}
            columns={[8, 4]}
            value={values.motdepasse_verif_auto_grr ?? ''}
            onChange={(typed) => form.change({ motdepasse_verif_auto_grr: typed === '' ? null : typed })}
          />
        )}
      </Card>
      <Card className="" icon="database" title={t('execution_automatique_backup')}>
        <p>{t('execution_automatique_backup_explications')}</p>
        <SecretField {...field('motdepasse_backup')} hasStored={context.hasBackupPassword} columns={[6, 6]} />
      </Card>
      <FloatingButtons isSaving={form.isSaving} />
    </form>
  );
}
