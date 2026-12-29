import { render } from '@testing-library/react';

import { BbText, plainText } from './BbText';

const html = (text: string) => render(<BbText text={text} />).container.innerHTML;

test.each([
  ['sans balise', 'sans balise'],
  ['a [b]gras [i]et[/i][/b] b', 'a <strong>gras <em>et</em></strong> b'],
  ['[b]jamais fermé', '<strong>jamais fermé</strong>'],
  ['[color=#ff0000]rouge[/color]', '<span style="color: rgb(255, 0, 0);">rouge</span>'],
  ['[url]https://a.fr[/url]', '<a href="https://a.fr" target="_blank" rel="noopener noreferrer">https://a.fr</a>'],
  ['[url=javascript:alert(1)]clic[/url]', 'clic'],
  ['[img]https://a.fr/x.png[/img]', '<img alt="" class="image" src="https://a.fr/x.png">'],
  ['tableau[0] <b>', 'tableau[0] &lt;b&gt;'],
])('écrit « %s »', (text, expected) => {
  expect(html(text)).toBe(expected);
});

test('enlève la mise en forme', () => {
  expect(plainText('[b]gras[/b] et [url=https://a.fr]lien[/url]')).toBe('gras et lien');
});
