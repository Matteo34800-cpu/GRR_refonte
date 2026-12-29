import { api } from '../../../shared/api/client';
import { useI18n } from '../../../shared/i18n/i18n';
import { FormRow } from '../form/fields';
import { useSave } from '../form/useSave';

type PublicImage = 'logo' | 'login';

/** Envoie l'image choisie, s'il y en a une. */
export async function uploadImage(image: PublicImage, file: File | null): Promise<void> {
  if (file) {
    const body = new FormData();
    body.append('file', file);
    await api.post(`/admin/images/${image}`, body);
  }
}

interface Props {
  image: PublicImage;
  label: string;
  /** Adresse de l'image actuelle. */
  url: string | null;
  file: File | null;
  onChange: (file: File | null) => void;
}

/** Image du site. Une nouvelle image n'est envoyée qu'avec le formulaire ; la suppression est immédiate. */
export function ImageField({ image, label, url, file, onChange }: Props) {
  const { t } = useI18n();
  const remove = useSave(() => api.delete(`/admin/images/${image}`));
  return (
    <>
      <FormRow id="doc_file" label={label}>
        <div className="input-group">
          <div className="custom-file">
            <input
              type="file"
              id="doc_file"
              className="custom-file-input"
              accept=".jpg,.jpeg,.png,.gif,.webp"
              key={file ? 'chosen' : 'empty'}
              onChange={(event) => onChange(event.target.files?.[0] ?? null)}
            />
            <label className="custom-file-label text-truncate" htmlFor="doc_file" data-browse={t('fichier_joint_parcourir')}>
              {file?.name ?? t('select_fichier')}
            </label>
          </div>
          {url && (
            <div className="input-group-append">
              <button type="button" className="btn btn-danger" disabled={remove.isPending} onClick={() => remove.mutate()}>
                {t('delete')}
              </button>
            </div>
          )}
        </div>
      </FormRow>
      {url && (
        <div className="form-group">
          <img src={url} alt={label} height="100" />
        </div>
      )}
    </>
  );
}
