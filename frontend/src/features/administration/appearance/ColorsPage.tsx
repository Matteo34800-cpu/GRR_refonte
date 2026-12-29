import { useState } from 'react';

import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { Html } from '../../../shared/ui/Html';
import { ColorField } from '../form/fields';
import { useSave } from '../form/useSave';
import { useSettingsForm } from '../settings/useSettingsForm';
import { COLOR_GROUPS } from './colors';
import { CssEditor } from './CssEditor';

const PAGE = 'admin_couleurs';
const LABELS = Object.fromEntries(COLOR_GROUPS.flatMap(([, colors]) => colors));

type Colors = Record<string, string>;

export function ColorsPage() {
  const { t } = useI18n();
  const [isCssTab, setIsCssTab] = useState(false);
  const tab = (isCss: boolean, name: string) => (
    <li className="nav-item" role="presentation">
      <button type="button" role="tab" aria-selected={isCss === isCssTab} className={`nav-link ${isCss === isCssTab ? 'active' : 'text-white'}`} onClick={() => setIsCssTab(isCss)}>
        {name}
      </button>
    </li>
  );
  return (
    <div className="card card-primary card-tabs">
      <div className="card-header p-0 pt-1">
        <ul className="nav nav-tabs" role="tablist">
          {tab(false, t('admin_couleurs'))}
          {tab(true, 'CSS')}
        </ul>
      </div>
      <div className="card-body" role="tabpanel">
        {isCssTab ? <CssTab /> : <ColorsTab />}
      </div>
    </div>
  );
}

function ColorsTab() {
  const { t } = useI18n();
  const form = useSettingsForm<Colors>(PAGE, LABELS);
  const reset = useSave(async () => {
    await api.delete('/admin/styles/colors');
    form.change((await api.get<{ values: Colors }>(`/admin/settings/${PAGE}`)).values);
  });
  return (
    <form onSubmit={form.submit}>
      <Html as="p" html={t('admin_couleurs_explications')} />
      {COLOR_GROUPS.map(([title, colors]) => (
        <fieldset key={title} aria-label={t(title)}>
          <h3>{t(title)}</h3>
          {colors.map(([name]) => (
            <ColorField key={name} {...form.field(name)} columns={[3, 3]} />
          ))}
        </fieldset>
      ))}
      <Buttons isBusy={form.isSaving || reset.isPending} onReset={() => reset.mutate()} />
    </form>
  );
}

function CssTab() {
  const { t } = useI18n();
  const { context } = useSettingsForm<Colors, { css: string }>(PAGE, LABELS);
  const [css, setCss] = useState(context.css);
  const save = useSave((value: string) => api.put('/admin/styles/css', { css: value }));
  return (
    <form
      className="card card-outline card-info"
      onSubmit={(event) => {
        event.preventDefault();
        save.mutate(css);
      }}
    >
      <div className="card-header">
        <h3 className="card-title">{t('admin_couleurs_css_perso')}</h3>
        <br />
        <div className="bg-danger color-palette mb-3">{t('admin_couleurs_css_avertissement')}</div>
      </div>
      <div className="card-body p-0">
        <CssEditor label={t('admin_couleurs_css_perso')} value={css} onChange={setCss} />
      </div>
      <div className="card-footer">
        <Buttons
          isBusy={save.isPending}
          onReset={() => {
            setCss('');
            save.mutate('');
          }}
        />
      </div>
    </form>
  );
}

function Buttons({ isBusy, onReset }: { isBusy: boolean; onReset: () => void }) {
  const { t } = useI18n();
  return (
    <div className="text-center">
      <button type="button" className="btn btn-danger" style={{ fontVariant: 'small-caps' }} disabled={isBusy} onClick={onReset}>
        <i className="fas fa-undo" /> {t('default')}
      </button>{' '}
      <button type="submit" className="btn btn-primary" style={{ fontVariant: 'small-caps' }} disabled={isBusy}>
        <i className="fas fa-save" /> {t('save')}
      </button>
    </div>
  );
}
