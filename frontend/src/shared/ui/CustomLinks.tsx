import { Fragment } from 'react';

export interface CustomLink {
  label: string;
  url: string;
  opensNewTab: boolean;
}

/** Liens ajoutés par l'administrateur. */
export function CustomLinks({ links }: { links: CustomLink[] }) {
  return links.length === 0 ? null : (
    <>
      <br />
      {links.map(({ label, url, opensNewTab }, index) => (
        <Fragment key={index}>
          {index > 0 && ' - '}
          <a href={url} {...(opensNewTab ? { target: '_blank', rel: 'noopener' } : {})}>
            {label}
          </a>
        </Fragment>
      ))}
    </>
  );
}
