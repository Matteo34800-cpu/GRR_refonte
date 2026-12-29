import { useQuery } from '@tanstack/react-query';
import type { ReactNode } from 'react';
import { useSearchParams } from 'react-router';

import { api } from '../../shared/api/client';
import { ErrorMessage } from '../bookings/BookingSheet';

/** Page rédigée par l'administrateur, comme les conditions d'utilisation. */
export function ContentPage() {
  const [query] = useSearchParams();
  return <PageContent name={query.get('pageaffiche') ?? ''} />;
}

/** Le HTML est nettoyé par l'API. */
export function PageContent({ name, children }: { name: string; children?: ReactNode }) {
  const { data, error } = useQuery({
    queryKey: ['pages', name],
    queryFn: () => api.get<{ title: string; html: string }>(`/pages/${encodeURIComponent(name)}`),
  });
  if (error) {
    return <ErrorMessage error={error} />;
  }
  return data ? (
    <div id="page-resa" className="col col-lg-12 col-md-12 col-xs-12">
      <div className="container" style={{ overflowWrap: 'break-word', maxWidth: '100%', boxSizing: 'border-box' }}>
        <h1>{data.title}</h1>
        <div style={{ whiteSpace: 'pre-wrap', padding: '1.4em 0', maxWidth: '100%', boxSizing: 'border-box' }} dangerouslySetInnerHTML={{ __html: data.html }} />
        {children}
        <br />
        <br />
      </div>
    </div>
  ) : null;
}
