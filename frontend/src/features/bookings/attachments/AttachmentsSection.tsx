import { useState, type SubmitEvent } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { ErrorMessage } from '../../../shared/ui/ErrorMessage';
import type { BookingDetails } from '../api';
import { useAttachFile, useDeleteAttachment } from './api';
import { FilePicker } from './FilePicker';

/** Envoi et liste des fichiers joints, dans la fiche. */
export function AttachmentsSection({ booking }: { booking: BookingDetails }) {
  const { t } = useI18n();
  const [file, setFile] = useState<File | null>(null);
  const upload = useAttachFile(booking.id);
  const deletion = useDeleteAttachment(booking.id);
  const error = upload.error ?? deletion.error;

  function submit(event: SubmitEvent) {
    event.preventDefault();
    if (file) {
      upload.mutate(file, { onSuccess: () => setFile(null) });
    }
  }

  return (
    <>
      {error && <ErrorMessage error={error} />}
      {booking.can.attach && (
        <div className="upload">
          <h4>Choisissez le fichier que vous allez insérer dans cette réservation :</h4>
          <form className="attachment-form" onSubmit={submit}>
            <FilePicker file={file} onChange={setFile} />
            <button type="submit" disabled={!file || upload.isPending}>
              Envoyer
            </button>
          </form>
        </div>
      )}
      {booking.attachments.length > 0 && (
        <fieldset className="attachment-list">
          <h4>Fichiers joints :</h4>
          <div className="col-sm-6 col-xs-12">
            <table>
              <tbody>
                {booking.attachments.map(({ id, name }) => (
                  <tr key={id}>
                    <td className="center">
                      <a href={`/api/bookings/${booking.id}/attachments/${id}`} download={name}>
                        {name}
                      </a>
                    </td>
                    <td className="center">
                      {booking.can.deleteAttachments && (
                        <button
                          type="button"
                          className="btn btn-link p-0"
                          aria-label={`${t('delete')} ${name}`}
                          disabled={deletion.isPending}
                          onClick={() => window.confirm(`${t('confirmdel')}\n${name}`) && deletion.mutate(id)}
                        >
                          <i className="fa fa-trash" aria-hidden="true" />
                        </button>
                      )}
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </fieldset>
      )}
    </>
  );
}
