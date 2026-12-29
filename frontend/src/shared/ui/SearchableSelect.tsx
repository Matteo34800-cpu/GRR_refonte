import { useId, useRef, useState, type KeyboardEvent } from 'react';

import './searchable-select.css';

interface Option {
  value: string;
  label: string;
}

interface Props {
  id: string;
  label: string;
  options: Option[];
  value: string;
  onChange: (value: string) => void;
}

/** Liste déroulante avec recherche, pour les longues listes. Garde l'apparence de Select2, utilisé par l'ancienne version. */
export function SearchableSelect({ id, label, options, value, onChange }: Props) {
  const listId = useId();
  const button = useRef<HTMLButtonElement>(null);
  const [search, setSearch] = useState<string | null>(null);
  const [active, setActive] = useState(0);
  const isOpen = search !== null;
  const found = isOpen ? options.filter((option) => normalize(option.label).includes(normalize(search))) : [];

  function open() {
    setSearch('');
    setActive(Math.max(0, options.findIndex((option) => option.value === value)));
  }

  function close() {
    setSearch(null);
  }

  function choose(option: Option | undefined) {
    if (option) {
      onChange(option.value);
      close();
      button.current?.focus();
    }
  }

  function onKeyDown(event: KeyboardEvent) {
    const moves: Record<string, number> = { ArrowDown: active + 1, ArrowUp: active - 1 };
    const target = moves[event.key];
    if (target !== undefined) {
      event.preventDefault();
      setActive(Math.min(Math.max(target, 0), found.length - 1));
    } else if (event.key === 'Enter') {
      event.preventDefault();
      choose(found[active]);
    } else if (event.key === 'Escape') {
      close();
      button.current?.focus();
    }
  }

  return (
    <span
      className="select2 select2-container select2-container--default searchable-select"
      onBlur={(event) => !event.currentTarget.contains(event.relatedTarget) && close()}
    >
      <button
        ref={button}
        id={id}
        type="button"
        className="select2-selection select2-selection--single"
        aria-haspopup="listbox"
        aria-expanded={isOpen}
        onClick={() => (isOpen ? close() : open())}
      >
        <span className="select2-selection__rendered">{options.find((option) => option.value === value)?.label}</span>
        <span className="select2-selection__arrow">
          <b />
        </span>
      </button>
      {isOpen && (
        <span className="select2-dropdown select2-dropdown--below">
          <span className="select2-search select2-search--dropdown">
            <input
              className="select2-search__field"
              type="search"
              role="combobox"
              aria-label={label}
              aria-expanded
              aria-controls={listId}
              aria-activedescendant={found[active] && `${listId}-${active}`}
              autoComplete="off"
              autoFocus
              value={search}
              onChange={(event) => {
                setSearch(event.target.value);
                setActive(0);
              }}
              onKeyDown={onKeyDown}
            />
          </span>
          <span className="select2-results">
            <ul className="select2-results__options" role="listbox" id={listId} aria-label={label}>
              {found.map((option, index) => (
                <li
                  key={option.value}
                  id={`${listId}-${index}`}
                  role="option"
                  aria-selected={option.value === value}
                  ref={index === active ? (item) => item?.scrollIntoView?.({ block: 'nearest' }) : undefined}
                  className={`select2-results__option select2-results__option--selectable ${index === active ? 'select2-results__option--highlighted' : ''}`}
                  onMouseMove={() => setActive(index)}
                  // Avant la perte du focus, qui fermerait la liste
                  onMouseDown={(event) => {
                    event.preventDefault();
                    choose(option);
                  }}
                >
                  {option.label}
                </li>
              ))}
            </ul>
          </span>
        </span>
      )}
    </span>
  );
}

/** Recherche sans tenir compte des accents ni des majuscules. */
function normalize(text: string): string {
  return text.normalize('NFD').replace(/\p{Diacritic}/gu, '').toLowerCase();
}
