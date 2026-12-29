import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { vi } from 'vitest';

import { videoPlayerUrl } from './commands';
import { HtmlEditor } from './HtmlEditor';

test('montre le texte mis en forme, et son code HTML modifiable', async () => {
  const onChange = vi.fn();
  render(<HtmlEditor id="texte" label="Texte" value="<b>Bonjour</b>" onChange={onChange} />);
  expect(screen.getByRole('textbox', { name: 'Texte' })).toContainHTML('<b>Bonjour</b>');

  await userEvent.click(screen.getByRole('button', { name: 'Voir le code HTML' }));
  await userEvent.type(screen.getByRole('textbox', { name: 'Texte (HTML)' }), '<i>!</i>');
  await userEvent.click(screen.getByRole('button', { name: 'Voir le code HTML' }));

  expect(onChange).toHaveBeenLastCalledWith('<b>Bonjour</b><i>!</i>');
  expect(screen.getByRole('textbox', { name: 'Texte' })).toContainHTML('<i>!</i>');
});

test.each([
  ['https://www.youtube.com/watch?t=3&v=abc-1', '//www.youtube.com/embed/abc-1'],
  ['https://youtu.be/abc?si=x', '//www.youtube.com/embed/abc'],
  ['https://vimeo.com/123', '//player.vimeo.com/video/123'],
  ['https://example.org/video', null],
])('trouve le lecteur de %s', (url, expected) => {
  expect(videoPlayerUrl(url)).toBe(expected);
});
