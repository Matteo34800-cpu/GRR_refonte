import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';

import { api } from '../../shared/api/client';
import { Dialog } from '../../shared/ui/Dialog';
import { useSession } from '../authentication/session';
import { closeAnnouncement, isAnnouncementClosed } from './closedAnnouncement';
import { PageContent } from './ContentPage';

/** Annonce de l'administrateur : montrée une fois par connexion, jusqu'à ce que la personne demande de ne plus la voir. */
export function Announcement() {
  const { hasAnnouncement } = useSession();
  const queryClient = useQueryClient();
  const [isClosed, setIsClosed] = useState(isAnnouncementClosed);
  const dismissal = useMutation({
    mutationFn: () => api.post<void>('/pages/popup/dismissal'),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['me'] }),
  });
  if (!hasAnnouncement || isClosed) {
    return null;
  }

  function close() {
    closeAnnouncement();
    setIsClosed(true);
  }

  return (
    <Dialog label="Information" onClose={close}>
      <PageContent name="popup">
        <button type="button" className="btn btn-success" disabled={dismissal.isPending} onClick={() => dismissal.mutate(undefined, { onSuccess: close })}>
          Valider et ne plus me rappeler
        </button>
      </PageContent>
    </Dialog>
  );
}
