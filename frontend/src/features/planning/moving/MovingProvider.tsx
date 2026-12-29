import { useState, type ReactNode } from 'react';

import { SwapDialog } from '../../bookings/exchange/SwapDialog';
import { useChangePlace } from './api';
import { MovingContext } from './moving';
import './moving.css';

/** Permet de déplacer, d'étirer et d'échanger à la souris les réservations du planning. */
export function MovingProvider({ canSwap, children }: { canSwap: boolean; children: ReactNode }) {
  const [draggedId, drag] = useState<number | null>(null);
  const [swap, setSwap] = useState<{ id: number; otherId: number } | null>(null);
  const { mutate: change } = useChangePlace();

  function drop(action: (id: number) => void) {
    drag(null);
    if (draggedId !== null) {
      action(draggedId);
    }
  }

  return (
    <MovingContext
      value={{
        draggedId,
        canSwap,
        drag,
        moveTo: (place) => drop((id) => change({ id, place })),
        swapWith: (otherId) => drop((id) => setSwap({ id, otherId })),
        stretch: (id, edge, place) => change({ id, edge, place }),
      }}
    >
      {children}
      {swap && <SwapDialog {...swap} onClose={() => setSwap(null)} />}
    </MovingContext>
  );
}
