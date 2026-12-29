import { useState } from 'react';

import { Icon } from './Dropdown';

interface Props {
  value: string;
  className?: string;
  onChange: (value: string) => void;
}

/** Texte à recopier depuis une image. Un texte ne sert qu'une fois : après un envoi, changer la « key » du composant affiche une nouvelle image. */
export function CaptchaField({ value, className, onChange }: Props) {
  const [drawnAt, setDrawnAt] = useState(() => Date.now());
  return (
    <>
      <img id="captcha-image" src={`/api/captcha?t=${drawnAt}`} alt="Captcha" />{' '}
      <button className="btn btn-default" type="button" id="captcha-refresh" aria-label="Changer d'image" onClick={() => setDrawnAt(Date.now())}>
        <Icon name="sync" />
      </button>{' '}
      <input type="text" name="captcha" id="captcha" aria-label="Captcha" autoComplete="off" className={className} value={value} onChange={(event) => onChange(event.target.value)} />
    </>
  );
}
