import { useSearchParams } from 'react-router';

import { Icon } from '../../shared/ui/Dropdown';

const fields = [
  { name: 'name', icon: 'user', label: 'Nom et Prénom du bénéficiaire' },
  { name: 'address', icon: 'house', label: 'Adresse du bénéficiaire' },
  { name: 'address2', icon: 'house', label: 'Adresse du bénéficiaire ligne 2' },
  { name: 'city', icon: 'house', label: 'Ville du bénéficiaire' },
  { name: 'postcode', icon: 'house', label: 'Code postal' },
];

/** Adresse à écrire sur la lettre de confirmation. Le PDF remplace ensuite la page. */
export function ConfirmationLetterPage() {
  const [query] = useSearchParams();
  return (
    <div id="FrmPDF">
      <form method="post" className="contact-us" action={`/api/bookings/${Number(query.get('id'))}/confirmation-letter`}>
        {fields.map(({ name, icon, label }) => (
          <div key={name} className="input-group">
            <span className="input-group-addon">
              <Icon name={icon} />
            </span>
            <input className="form-control" type="text" name={name} placeholder={label} aria-label={label} />
          </div>
        ))}
        <button type="submit" className="btn btn-primary">
          Envoyer
        </button>
      </form>
    </div>
  );
}
