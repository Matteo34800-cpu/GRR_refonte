import { useMutation, useQuery } from '@tanstack/react-query';
import { useState, type SubmitEvent } from 'react';
import { useSearchParams } from 'react-router';

import { api } from '../../shared/api/client';
import { useConfig } from '../../shared/api/config';
import { useI18n } from '../../shared/i18n/i18n';
import { Icon } from '../../shared/ui/Dropdown';

interface Contact {
  webmasterName: string;
  sender: { name: string; email: string } | null;
}

/** Formulaire ouvert dans une petite fenêtre, sans le bandeau. Il ne montre pas l'adresse du destinataire. */
export function ContactPage() {
  const { t } = useI18n();
  const { data } = useQuery({ queryKey: ['contact'], queryFn: () => api.get<Contact>('/contact') });
  return (
    <div id="container">
      <h1>{t('Envoi_d_un_courriel')}</h1>
      {data && <ContactForm contact={data} />}
    </div>
  );
}

function ContactForm({ contact: { webmasterName, sender } }: { contact: Contact }) {
  const { t } = useI18n();
  const { company } = useConfig();
  const [query] = useSearchParams();
  const [replyTo, setReplyTo] = useState(sender?.email ?? '');
  const [subject, setSubject] = useState('');
  const [message, setMessage] = useState('');
  const sending = useMutation({
    mutationFn: () =>
      api.post<void>('/contact', { target: query.get('cible') ?? '', isAccount: query.get('type_cible') !== 'identifiant:non', replyTo, subject, message }),
  });

  if (sending.isSuccess) {
    return (
      <p style={{ textAlign: 'center' }} role="status">
        Votre message a été envoyé !
      </p>
    );
  }

  function submit(event: SubmitEvent) {
    event.preventDefault();
    sending.mutate();
  }

  return (
    <form className="contact-us" onSubmit={submit}>
      {sending.error && (
        <p style={{ textAlign: 'center' }} role="alert">
          {t(sending.error.message)}
        </p>
      )}
      {sender && (
        <p>
          {t('Message_poste_par')}
          {t('deux_points')}
          <b>{sender.name}</b>
        </p>
      )}
      <p>
        {t('webmaster_name')}
        {t('deux_points')}
        <b>{webmasterName}</b>
      </p>
      <p>
        {t('company')}
        {t('deux_points')}
        <b>{company}</b>
      </p>
      <div className="input-group">
        <label className="input-group-addon" htmlFor="email_reponse">
          <Icon name="at" /> {t('Email_pour_la_reponse')}
        </label>
        <input className="form-control" type="email" id="email_reponse" value={replyTo} onChange={(event) => setReplyTo(event.target.value)} required />
      </div>
      <br />
      <div className="input-group">
        <label className="input-group-addon" htmlFor="objet_message">
          <Icon name="heading" /> {t('Objet_du_message')}
        </label>
        <input className="form-control" type="text" id="objet_message" value={subject} onChange={(event) => setSubject(event.target.value)} required />
      </div>
      <br />
      <div className="input-group">
        <span className="input-group-addon">
          <Icon name="align-left" />
        </span>
        <textarea
          className="form-control"
          placeholder="Votre message"
          aria-label="Votre message"
          cols={50}
          rows={5}
          value={message}
          onChange={(event) => setMessage(event.target.value)}
          required
        />
      </div>
      <br />
      <p style={{ textAlign: 'center' }}>
        <button type="submit" className="btn btn-primary" disabled={sending.isPending}>
          {t('submit')}
        </button>
      </p>
    </form>
  );
}
