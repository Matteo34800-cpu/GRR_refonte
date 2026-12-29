import { useI18n } from '../../../shared/i18n/i18n';
import { Card } from '../form/Card';

export interface PictureChanges {
  main: string;
  removed: string[];
  added: File[];
}

interface Props {
  /** Null pour une nouvelle ressource, qui n'a pas encore de photo. */
  roomId: number | null;
  names: string[];
  changes: PictureChanges;
  onChange: (changes: PictureChanges) => void;
}

/** Photos de la ressource. Rien n'est changé avant l'enregistrement du formulaire. */
export function PicturesCard({ roomId, names, changes, onChange }: Props) {
  const { t } = useI18n();
  const { main, removed, added } = changes;
  return (
    <Card title={t('Image_de_la_ressource')} icon="image">
      {names.length === 0 ? (
        <p className="text-muted">{t('Pas_image_disponible')}</p>
      ) : (
        <div className="row">
          {names.map((name, index) => {
            const url = `/api/rooms/${roomId}/pictures/${encodeURIComponent(name)}`;
            return (
              <div key={name} className="col-sm-6 col-md-4 mb-3">
                <div className="border rounded p-2 h-100 text-center">
                  <a href={url} target="_blank" rel="noopener">
                    <img src={url} alt={`${t('Image_de_la_ressource')} ${index + 1}`} className="img-fluid mb-2" style={{ maxHeight: 120 }} loading="lazy" />
                  </a>
                  <label className="d-block text-left font-weight-normal mb-0">
                    <input type="radio" name="p_photo_principale" checked={name === (main || names[0])} onChange={() => onChange({ ...changes, main: name })} /> {t('admin_edit_ressource_photo_principale')}
                  </label>
                  <label className="d-block text-left font-weight-normal mb-0">
                    <input
                      type="checkbox"
                      checked={removed.includes(name)}
                      onChange={(event) => onChange({ ...changes, removed: event.target.checked ? [...removed, name] : removed.filter((other) => other !== name) })}
                    />{' '}
                    {t('supprimer_image_ressource')}
                  </label>
                </div>
              </div>
            );
          })}
        </div>
      )}
      <p className="mb-1">{t('choisir_image_ressource')}</p>
      <div className="custom-file">
        <input
          type="file"
          id="doc_file"
          className="custom-file-input"
          accept=".jpg,.jpeg,.png,.gif,.webp"
          multiple
          // Vide le champ une fois les photos envoyées
          key={added.length === 0 ? 'empty' : 'chosen'}
          onChange={(event) => onChange({ ...changes, added: [...(event.target.files ?? [])] })}
        />
        <label className="custom-file-label text-truncate" htmlFor="doc_file" data-browse={t('fichier_joint_parcourir')}>
          {added.length > 0 ? added.map(({ name }) => name).join(', ') : t('select_fichier')}
        </label>
      </div>
    </Card>
  );
}
