import { useSearchParams } from 'react-router';

import { PageContent } from './PageContent';

/** Page rédigée par l'administrateur, comme les conditions d'utilisation. */
export function ContentPage() {
  const [query] = useSearchParams();
  return <PageContent name={query.get('pageaffiche') ?? ''} />;
}
