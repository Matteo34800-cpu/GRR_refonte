import { useState } from 'react';

import './tag-select.css';

interface Option {
  value: string;
  label: string;
}

interface Props {
  id: string;
  label: string;
  options: Option[];
  value: string[];
  onChange: (value: string[]) => void;
}

/** Choix de plusieurs valeurs, montrées comme des étiquettes. Un clic à côté des étiquettes ouvre la liste. */
export function TagSelect({ id, label, options, value, onChange }: Props) {
  const [isOpen, setIsOpen] = useState(false);
  const toggle = (option: string) => onChange(value.includes(option) ? value.filter((other) => other !== option) : [...value, option]);
  return (
    <div
      className="tag-select"
      onBlur={(event) => !event.currentTarget.contains(event.relatedTarget) && setIsOpen(false)}
      onKeyDown={(event) => event.key === 'Escape' && setIsOpen(false)}
    >
      <div className="tag-select-tags">
        {options
          .filter((option) => value.includes(option.value))
          .map((option) => (
            <span key={option.value} className="tag-select-tag">
              <button type="button" aria-label={`Retirer ${option.label}`} onClick={() => toggle(option.value)}>
                <i className="fas fa-xmark" />
              </button>{' '}
              {option.label}
            </span>
          ))}
        <button id={id} type="button" className="tag-select-open" aria-label={label} aria-haspopup="true" aria-expanded={isOpen} onClick={() => setIsOpen(!isOpen)} />
      </div>
      {isOpen && (
        <div className="dropdown-menu show w-100 mt-0">
          {options.map((option) => (
            <button
              key={option.value}
              type="button"
              role="checkbox"
              aria-checked={value.includes(option.value)}
              className={`dropdown-item ${value.includes(option.value) ? 'bg-light' : ''}`}
              onClick={() => toggle(option.value)}
            >
              {option.label}
            </button>
          ))}
        </div>
      )}
    </div>
  );
}
