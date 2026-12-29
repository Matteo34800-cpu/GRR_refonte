import { Suspense } from 'react';
import { Outlet } from 'react-router';

import { Header } from './Header';

export function MainLayout() {
  return (
    <>
      <Header />
      <section>
        <Suspense fallback={null}>
          <Outlet />
        </Suspense>
      </section>
    </>
  );
}
