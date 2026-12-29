import { createContext, useContext } from 'react';

import type { Translate } from '../../shared/i18n/i18n';

/** Textes de l'assistant : ils ont leur propre catalogue, lu avant que GRR ait une langue. */
export const TextsContext = createContext<Translate>((key) => key);

export const useTexts = () => useContext(TextsContext);
