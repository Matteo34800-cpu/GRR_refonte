import { api } from '../../../shared/api/client';
import { Switch, TextField } from '../form/fields';
import { FloatingButtons } from '../form/FloatingButtons';
import { SecretField } from '../form/SecretField';
import { useForm, type Binding } from '../form/useForm';
import { useSave } from '../form/useSave';
import { adminUrl } from '../menu';
import { Subtitle } from '../Subtitle';
import { useTextParam } from '../usePageParams';
import { moduleUrl, useModuleSettings, type ModuleField } from './api';

/** Réglages du module « m », décrits par le module lui-même. */
export function ModuleSettingsPage() {
  const id = useTextParam('m') ?? '';
  const { name, fields } = useModuleSettings(id);
  const { values, bind, change } = useForm<Record<string, string | null>>(Object.fromEntries(fields.map((field) => [field.name, field.value])));
  const save = useSave(
    () => api.put(`${moduleUrl(id)}/settings`, values),
    // Les secrets enregistrés ne sont plus à envoyer
    () => change(Object.fromEntries(fields.filter(({ kind }) => kind === 'secret').map((field) => [field.name, null]))),
  );
  return (
    <form
      onSubmit={(event) => {
        event.preventDefault();
        save.mutate();
      }}
    >
      <Subtitle>{name}</Subtitle>
      <div className="card">
        <div className="card-body">
          {fields.map((field) => (
            <Field key={field.name} field={field} {...bind(field.name)} />
          ))}
        </div>
      </div>
      <FloatingButtons backUrl={adminUrl('admin_module')} isSaving={save.isPending} />
    </form>
  );
}

function Field({ field: { name, kind, label, help, hasStored }, value, onChange }: { field: ModuleField } & Binding<string | null>) {
  switch (kind) {
    case 'toggle':
      return <Switch id={name} label={label} help={help} value={value === '1'} onChange={(checked) => onChange(checked ? '1' : '0')} />;
    case 'secret':
      return <SecretField id={name} label={label} hasStored={hasStored} value={value} onChange={onChange} />;
    case 'text':
      return (
        <>
          <TextField id={name} label={label} value={value ?? ''} onChange={onChange} />
          {help && <small className="form-text text-muted">{help}</small>}
        </>
      );
  }
}
