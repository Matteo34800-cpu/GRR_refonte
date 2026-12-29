import { useRef } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { Icon } from '../../../shared/ui/Dropdown';
import './file-picker.css';

const ACCEPTED = '.jpg,.jpeg,.png,.gif,.webp,.pdf';

/** Nom du fichier choisi et bouton « Parcourir », à la place du champ du navigateur. */
export function FilePicker({ file, onChange }: { file: File | null; onChange: (file: File | null) => void }) {
  const { t } = useI18n();
  const input = useRef<HTMLInputElement>(null);
  return (
    <>
      <input
        ref={input}
        type="file"
        hidden
        accept={ACCEPTED}
        aria-label={t('fichier_joint')}
        onChange={(event) => {
          onChange(event.target.files?.[0] ?? null);
          // Permet de choisir de nouveau le même fichier
          event.target.value = '';
        }}
      />
      <div className="input-group file-picker">
        <input type="text" className="form-control file-name" id="selectedfile" readOnly placeholder={t('fichier_joint_nom')} value={file?.name ?? ''} />
        <button type="button" className="btn btn-default" onClick={() => input.current?.click()}>
          <Icon name="paperclip" /> {t('fichier_joint_parcourir')}
        </button>
      </div>
    </>
  );
}
