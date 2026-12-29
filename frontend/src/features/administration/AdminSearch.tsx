import { useState, type KeyboardEvent } from 'react';
import { useNavigate } from 'react-router';

import { useI18n, type Translate } from '../../shared/i18n/i18n';
import { adminUrl, TOP_ENTRIES, useAdminMenu, visibleSections, type MenuEntry } from './menu';
import { ADMIN_PAGES } from './pages';

const MAX_RESULTS = 20;

interface Result {
  label: string;
  /** Où il se trouve. */
  place: string;
  url: string;
  searchable: string;
}

const normalize = (text: string) =>
  text
    .normalize('NFD')
    .replace(/\p{Diacritic}/gu, '')
    .toLowerCase();

/** Pages du menu et réglages qu'elles contiennent. */
function buildIndex(pages: string[], t: Translate): Result[] {
  const describe = ({ page, label }: MenuEntry, section: string): Result[] => {
    const name = t(label);
    const fields = Object.entries(ADMIN_PAGES[page]?.fields ?? {});
    return [
      { label: name, place: section, url: adminUrl(page), searchable: normalize(`${name} ${section}`) },
      ...fields.map(([id, key]) => ({
        label: t(key),
        place: section ? `${section} › ${name}` : name,
        url: `${adminUrl(page)}#${id}`,
        searchable: normalize(`${t(key)} ${name}`),
      })),
    ];
  };
  return [
    ...TOP_ENTRIES.filter(({ page }) => pages.includes(page)).flatMap((entry) => describe(entry, '')),
    ...visibleSections(pages).flatMap(({ label, groups }) => groups.flat().flatMap((entry) => describe(entry, t(label)))),
  ];
}

/** Recherche d'une page ou d'un réglage, au clavier comme à la souris. */
export function AdminSearch() {
  const { t } = useI18n();
  const { pages } = useAdminMenu();
  const navigate = useNavigate();
  const [text, setText] = useState('');
  const [selected, setSelected] = useState(0);
  const words = normalize(text).split(/\s+/).filter(Boolean);
  const results = words.length === 0 ? [] : buildIndex(pages, t).filter(({ searchable }) => words.every((word) => searchable.includes(word))).slice(0, MAX_RESULTS);

  function open({ url }: Result) {
    setText('');
    void navigate(url);
  }

  function onKeyDown(event: KeyboardEvent) {
    const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
    const result = results[selected];
    if (step && results.length > 0) {
      event.preventDefault();
      setSelected((selected + step + results.length) % results.length);
    } else if (event.key === 'Enter') {
      event.preventDefault();
      if (result) {
        open(result);
      }
    } else if (event.key === 'Escape') {
      setText('');
    }
  }

  return (
    <form
      className="form-inline ml-3 position-relative"
      role="search"
      autoComplete="off"
      onSubmit={(event) => event.preventDefault()}
      onBlur={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget)) {
          setText('');
        }
      }}
    >
      <div className="input-group input-group-sm">
        <input
          className="form-control form-control-navbar"
          type="search"
          placeholder={t('admin_recherche_placeholder')}
          aria-label={t('admin_recherche_placeholder')}
          value={text}
          onChange={(event) => {
            setText(event.target.value);
            setSelected(0);
          }}
          onKeyDown={onKeyDown}
        />
        <div className="input-group-append">
          <span className="btn btn-navbar">
            <i className="fas fa-search" />
          </span>
        </div>
      </div>
      <div className={`dropdown-menu shadow grr-admin-search-results ${words.length > 0 ? 'show' : ''}`}>
        {results.map((result, index) => (
          <button key={result.url} type="button" className={`dropdown-item text-wrap ${index === selected ? 'active' : ''}`} onClick={() => open(result)}>
            {result.label}
            {result.place && (
              <>
                <br />
                <small className="text-muted">{result.place}</small>
              </>
            )}
          </button>
        ))}
        {results.length === 0 && <span className="dropdown-item-text text-muted">{t('admin_recherche_aucun')}</span>}
      </div>
    </form>
  );
}
