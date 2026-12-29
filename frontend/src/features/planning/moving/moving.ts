import { createContext, use, useState, type DragEvent } from 'react';

import type { Edge, Place } from './api';

export interface Moving {
  /** Réservation en cours de déplacement. */
  draggedId: number | null;
  canSwap: boolean;
  drag: (id: number | null) => void;
  moveTo: (place: Place) => void;
  swapWith: (id: number) => void;
  stretch: (id: number, edge: Edge, place: Place) => void;
}

/** null dans les plannings où les réservations ne se déplacent pas. */
export const MovingContext = createContext<Moving | null>(null);

/** Case libre où lâcher une réservation. */
export function useFreePlace(place: Place) {
  const moving = use(MovingContext);
  const { isOver, ...events } = useDropTarget(moving !== null && moving.draggedId !== null, () => moving?.moveTo(place));
  return { ...events, className: isOver ? 'resa-deplacement-cible' : '' };
}

/** Réservation à déplacer, qui en reçoit aussi une autre pour un échange. */
export function useMovableBooking(id: number) {
  const moving = use(MovingContext);
  const isDragged = moving?.draggedId === id;
  const canSwap = moving !== null && moving.canSwap && moving.draggedId !== null && !isDragged;
  const { isOver, ...events } = useDropTarget(canSwap, () => moving?.swapWith(id));
  if (!moving) {
    return { className: '' };
  }
  return {
    ...events,
    draggable: true,
    onDragStart: (event: DragEvent<HTMLElement>) => {
      // Le lien de la case se laisserait glisser à la place de la réservation
      const { left, top } = event.currentTarget.getBoundingClientRect();
      event.dataTransfer.clearData();
      event.dataTransfer.setData('text/plain', String(id));
      event.dataTransfer.effectAllowed = 'move';
      event.dataTransfer.setDragImage(event.currentTarget, event.clientX - left, event.clientY - top);
      moving.drag(id);
    },
    onDragEnd: () => moving.drag(null),
    className: [isDragged && 'resa-deplacee', canSwap && (isOver ? 'resa-echange-cible' : 'resa-echange-possible')].filter(Boolean).join(' '),
  };
}

function useDropTarget(isActive: boolean, onDropped: () => void) {
  const [isOver, setOver] = useState(false);
  if (!isActive) {
    return { isOver: false };
  }
  return {
    isOver,
    onDragOver: (event: DragEvent<HTMLElement>) => {
      event.preventDefault();
      // Une réservation est dans la case d'un jour : seule la cible la plus proche répond
      event.stopPropagation();
      setOver(true);
    },
    onDragLeave: (event: DragEvent<HTMLElement>) => {
      if (!event.currentTarget.contains(event.relatedTarget as Node | null)) {
        setOver(false);
      }
    },
    onDrop: (event: DragEvent<HTMLElement>) => {
      event.preventDefault();
      event.stopPropagation();
      setOver(false);
      onDropped();
    },
  };
}
