import { useMutation, useQueryClient } from '@tanstack/react-query';

import { api } from '../../../shared/api/client';
import { refreshBookings } from '../api';

export function attachFile(bookingId: number, file: File): Promise<{ id: number }> {
  const body = new FormData();
  body.append('file', file);
  return api.post(`/bookings/${bookingId}/attachments`, body);
}

export function useAttachFile(bookingId: number) {
  const queryClient = useQueryClient();
  return useMutation({ mutationFn: (file: File) => attachFile(bookingId, file), onSuccess: () => refreshBookings(queryClient) });
}

export function useDeleteAttachment(bookingId: number) {
  const queryClient = useQueryClient();
  return useMutation({
    mutationFn: (attachmentId: number) => api.delete<void>(`/bookings/${bookingId}/attachments/${attachmentId}`),
    onSuccess: () => refreshBookings(queryClient),
  });
}
