import { Suspense } from 'react';
import { Outlet, useSearchParams } from 'react-router';

import { Announcement } from '../../features/content/Announcement';
import { Header } from './Header';

/** Le bandeau disparaît dans les versions à imprimer (« pview=1 »). */
export function MainLayout() {
  const [query] = useSearchParams();
  return (
    <>
      {query.get('pview') !== '1' && <Header />}
      <section>
        <Suspense fallback={null}>
          <Outlet />
          <Announcement />
        </Suspense>
      </section>
    </>
  );
}
