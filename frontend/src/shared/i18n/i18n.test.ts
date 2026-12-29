import { createTranslate } from './i18n';

test('traduit une clé et remplace ses paramètres', () => {
  const t = createTranslate({ bloque: 'Bloqué pendant %duree% minutes' });

  expect(t('bloque', { '%duree%': 15 })).toBe('Bloqué pendant 15 minutes');
});

test('montre la clé quand la traduction manque', () => {
  expect(createTranslate({})('inconnue')).toBe('inconnue');
});
