import type { ReactNode } from 'react';

/** Lien « mailto: », ou formulaire de contact ouvert dans une petite fenêtre. */
export function ContactLink({ url, children }: { url: string; children: ReactNode }) {
  return (
    <a
      href={url}
      onClick={(event) => {
        if (!url.startsWith('mailto:') && window.open(url, 'contact', 'popup,width=600,height=480')) {
          event.preventDefault();
        }
      }}
    >
      {children}
    </a>
  );
}
