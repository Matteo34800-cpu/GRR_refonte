import { useEffect, useState } from 'react';

import { useI18n } from '../../shared/i18n/i18n';
import './room-pictures.css';

const SECONDS_PER_PICTURE = 5;

/** Une photo, ou un carrousel avec ses miniatures. Il avance seul, sauf sous la souris. */
export function RoomPictures({ urls }: { urls: string[] }) {
  const { t } = useI18n();
  const [current, setCurrent] = useState(0);
  const [isPaused, setIsPaused] = useState(false);
  const count = urls.length;

  useEffect(() => {
    if (count < 2 || isPaused) {
      return;
    }
    const timer = setTimeout(() => setCurrent((current + 1) % count), SECONDS_PER_PICTURE * 1000);
    return () => clearTimeout(timer);
  }, [current, count, isPaused]);

  const labelOf = (index: number) => `${t('Image_de_la_ressource')} ${index + 1}`;
  if (count === 1) {
    return (
      <a href={urls[0]} target="_blank" rel="noopener">
        <img src={urls[0]} alt={t('Image_de_la_ressource')} style={{ maxWidth: '100%' }} />
      </a>
    );
  }
  return (
    <>
      <div className="carousel carousel-dark slide photos-ressource mx-auto mt-2" onMouseEnter={() => setIsPaused(true)} onMouseLeave={() => setIsPaused(false)}>
        <div className="carousel-inner">
          {urls.map((url, index) => (
            <div key={url} className={`carousel-item ${index === current ? 'active' : ''}`}>
              <a href={url} target="_blank" rel="noopener">
                <img src={url} className="d-block mx-auto" alt={labelOf(index)} loading={index === 0 ? undefined : 'lazy'} />
              </a>
            </div>
          ))}
        </div>
        {([['prev', 'previous', -1], ['next', 'next', 1]] as const).map(([side, label, step]) => (
          <button key={side} className={`carousel-control-${side}`} type="button" onClick={() => setCurrent((current + step + count) % count)}>
            <span className={`carousel-control-${side}-icon`} aria-hidden="true" />
            <span className="visually-hidden">{t(label)}</span>
          </button>
        ))}
      </div>
      <div className="miniatures-ressource mx-auto">
        {urls.map((url, index) => (
          <button key={url} type="button" className={index === current ? 'active' : ''} aria-current={index === current} aria-label={labelOf(index)} onClick={() => setCurrent(index)}>
            <img src={url} alt="" loading="lazy" />
          </button>
        ))}
      </div>
    </>
  );
}
