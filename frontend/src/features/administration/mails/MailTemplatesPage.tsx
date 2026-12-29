import { useQueryClient, useSuspenseQuery } from '@tanstack/react-query';
import { Suspense, useState } from 'react';

import { api } from '../../../shared/api/client';
import { useConfig } from '../../../shared/api/config';
import { useI18n } from '../../../shared/i18n/i18n';
import { HtmlEditor } from '../../../shared/ui/html-editor/HtmlEditor';
import { ConfirmationDialog } from '../form/ConfirmationDialog';
import { useSave } from '../form/useSave';
import { isBlank, isFrame, TEMPLATE_TABS } from './templates';

interface Text {
  subject: string;
  body: string;
}

interface Template extends Text {
  hasDefault: boolean;
  /** Jamais écrit dans cette langue : celui d'une autre langue est envoyé. */
  isInherited: boolean;
}

/** Textes modifiés et pas encore enregistrés, par « langue/modèle ». */
type Changes = Record<string, Text>;

const keyOf = (locale: string, name: string) => `${locale}/${name}`;
const ALL = 'all';

export function MailTemplatesPage() {
  const { t } = useI18n();
  const { locales } = useConfig();
  const queryClient = useQueryClient();
  const [locale, setLocale] = useState(locales[0]?.code ?? '');
  const [tab, setTab] = useState(TEMPLATE_TABS[0]!);
  const [changes, setChanges] = useState<Changes>({});
  const [toReset, setToReset] = useState<string | null>(null);
  // Change à chaque réinitialisation : les éditeurs repartent alors du nouveau texte
  const [version, setVersion] = useState(0);

  const save = useSave(
    () =>
      api.put('/admin/mail-templates', {
        templates: Object.entries(changes).map(([key, text]) => {
          const [locale, name] = key.split('/');
          return { locale, name, ...text };
        }),
      }),
    async () => {
      await queryClient.invalidateQueries({ queryKey: ['admin', 'mail-templates'] });
      setChanges({});
    },
  );
  const reset = useSave(
    async (key: string) => {
      await api.delete(key === ALL ? '/admin/mail-templates' : `/admin/mail-templates/${key}`);
      return key;
    },
    async (key) => {
      await queryClient.invalidateQueries({ queryKey: ['admin', 'mail-templates'] });
      setChanges((current) => (key === ALL ? {} : Object.fromEntries(Object.entries(current).filter(([other]) => other !== key))));
      setVersion((current) => current + 1);
    },
  );

  return (
    <form
      className="card card-primary card-outline card-tabs"
      onSubmit={(event) => {
        event.preventDefault();
        save.mutate();
      }}
    >
      <div className="card-header p-0 pt-1 border-bottom-0">
        <ul className="nav nav-tabs" role="tablist">
          {locales.map(({ code }) => (
            <li key={code} className="nav-item">
              <button type="button" role="tab" aria-selected={code === locale} className={`nav-link ${code === locale ? 'active' : 'text-primary'}`} onClick={() => setLocale(code)}>
                {t(`langue_${code}`)} ({code})
              </button>
            </li>
          ))}
        </ul>
      </div>
      <div className="card-body">
        <div className="row">
          <div className="col-2">
            <div className="nav flex-column nav-tabs h-100" role="tablist" aria-orientation="vertical">
              {TEMPLATE_TABS.map((other) => (
                <button key={other.id} type="button" role="tab" aria-selected={other === tab} className={`nav-link text-left ${other === tab ? 'active' : 'text-primary'}`} onClick={() => setTab(other)}>
                  {t(other.title)}
                </button>
              ))}
            </div>
          </div>
          <div className="col-10">
            <h3>{t(tab.title)}</h3>
            <Suspense>
              <Templates
                key={`${locale}/${tab.id}/${version}`}
                locale={locale}
                descriptions={tab.templates}
                changes={changes}
                onChange={(key, text) => setChanges((current) => ({ ...current, [key]: text }))}
                onReset={setToReset}
              />
            </Suspense>
          </div>
        </div>
      </div>
      <div className="text-center">
        <button type="button" className="btn btn-danger" onClick={() => setToReset(ALL)}>
          <i className="fas fa-undo" /> {t('default')}
        </button>{' '}
        <button type="submit" className="btn btn-primary" disabled={save.isPending}>
          <i className="fas fa-save" /> {t('save')}
        </button>
      </div>
      {toReset !== null && (
        <ConfirmationDialog title={t(toReset === ALL ? 'default' : 'mail_reinit')} onConfirm={() => reset.mutate(toReset)} onClose={() => setToReset(null)}>
          {t(toReset === ALL ? 'mail_reinit_tous_confirm' : 'mail_reinit_confirm')}
        </ConfirmationDialog>
      )}
    </form>
  );
}

interface TemplatesProps {
  locale: string;
  descriptions: Record<string, string>;
  changes: Changes;
  onChange: (key: string, text: Text) => void;
  onReset: (key: string) => void;
}

function Templates({ locale, descriptions, changes, onChange, onReset }: TemplatesProps) {
  const { t } = useI18n();
  const { data: templates } = useSuspenseQuery({ queryKey: ['admin', 'mail-templates', locale], queryFn: () => api.get<Record<string, Template>>(`/admin/mail-templates/${locale}`) });
  return Object.entries(descriptions).map(([name, description]) => {
    const template = templates[name];
    if (!template) {
      return null;
    }
    const key = keyOf(locale, name);
    const { subject, body } = changes[key] ?? template;
    return (
      <div key={name}>
        <p>{t(description)}</p>
        {!isFrame(name) && (
          <div className="form-group">
            <input type="text" className="form-control" aria-label={`${t(description)} : ${t('mail_sujet')}`} maxLength={255} value={subject} onChange={(event) => onChange(key, { body, subject: event.target.value })} />
          </div>
        )}
        <div className="form-group">
          <HtmlEditor id={`p_mails_${name}_${locale}`} label={t(description)} value={body} height={280} onChange={(html) => onChange(key, { subject, body: html })} />
        </div>
        {isBlank(body) && (
          <p className="text-muted small">
            <i className="fas fa-info-circle" /> {t(isFrame(name) && !template.isInherited ? 'mail_habillage_vide' : 'mail_modele_vide_repli')}
          </p>
        )}
        {template.hasDefault && (
          <p>
            <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => onReset(key)}>
              <i className="fas fa-undo" /> {t('mail_reinit')}
            </button>
          </p>
        )}
        <hr />
      </div>
    );
  });
}
