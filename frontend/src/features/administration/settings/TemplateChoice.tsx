import { useI18n } from '../../../shared/i18n/i18n';
import type { Binding } from '../form/useForm';
import './template-choice.css';

const TEMPLATES = [
  { id: 1, name: 'centre' },
  { id: 2, name: 'droite' },
];

/** Modèle de la page de connexion, choisi sur une image. */
export function TemplateChoice({ id, label, value, onChange }: { id: string; label: string } & Binding<number>) {
  const { t } = useI18n();
  return (
    <div className="row" id={id} role="radiogroup" aria-label={label}>
      <strong className="col-12">{label}</strong>
      {TEMPLATES.map((template) => (
        <label key={template.id} className="template-choice">
          <input type="radio" name={id} checked={value === template.id} onChange={() => onChange(template.id)} />
          <div className="card">
            <img src={`/legacy/images/templatelogin${template.id}.png`} alt="" />
            <div className="card-body">
              <div>
                {template.id} - {t(`admin_connexion_template_${template.name}`)}
              </div>
              <div className="text-muted small mt-2">{t(`admin_connexion_template_${template.name}_explain`)}</div>
            </div>
          </div>
        </label>
      ))}
    </div>
  );
}
