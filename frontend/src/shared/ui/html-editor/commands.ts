/** Commandes du navigateur pour mettre en forme la sélection. Anciennes, mais sans remplaçant et disponibles partout. */
export function format(command: string, value?: string): void {
  document.execCommand('styleWithCSS', false, 'true');
  document.execCommand(command, false, value);
}

const insertHtml = (html: string) => format('insertHTML', html);
const escapeAttribute = (text: string) => text.replaceAll('&', '&amp;').replaceAll('"', '&quot;').replaceAll('<', '&lt;');

/** Le navigateur ne connaît que sept tailles : on marque la sélection avec la septième, puis on écrit la vraie. */
export function setFontSize(editor: HTMLElement, size: number): void {
  document.execCommand('styleWithCSS', false, 'false');
  document.execCommand('fontSize', false, '7');
  for (const font of editor.querySelectorAll('font[size="7"]')) {
    const span = document.createElement('span');
    span.style.fontSize = `${size}px`;
    span.append(...font.childNodes);
    font.replaceWith(span);
  }
}

export function setLineHeight(editor: HTMLElement, height: string): void {
  const selection = window.getSelection();
  if (!selection || !editor.contains(selection.anchorNode)) {
    return;
  }
  for (const block of editor.querySelectorAll<HTMLElement>('p, div, li, h1, h2, h3, h4, h5, h6, blockquote, pre')) {
    if (selection.containsNode(block, true)) {
      block.style.lineHeight = height;
    }
  }
}

export function insertTable(columns: number, rows: number): void {
  const row = `<tr>${'<td><br></td>'.repeat(columns)}</tr>`;
  insertHtml(`<table class="table table-bordered"><tbody>${row.repeat(rows)}</tbody></table><p><br></p>`);
}

export function insertLink(url: string): void {
  if (window.getSelection()?.isCollapsed) {
    insertHtml(`<a href="${escapeAttribute(url)}">${escapeAttribute(url)}</a>`);
  } else {
    format('createLink', url);
  }
}

export const insertPicture = (url: string) => insertHtml(`<img src="${escapeAttribute(url)}" alt="">`);

const PLAYERS: [RegExp, string][] = [
  [/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/)|youtu\.be\/)([\w-]+)/, '//www.youtube.com/embed/'],
  [/vimeo\.com\/(?:video\/)?(\d+)/, '//player.vimeo.com/video/'],
  [/(?:dailymotion\.com\/(?:embed\/)?video|dai\.ly)\/(\w+)/, '//www.dailymotion.com/embed/video/'],
];

/** Adresse du lecteur à partir de celle de la page de la vidéo. */
export function videoPlayerUrl(url: string): string | null {
  for (const [pattern, player] of PLAYERS) {
    const id = pattern.exec(url)?.[1];
    if (id) {
      return player + id;
    }
  }
  return null;
}

export function insertVideo(url: string): void {
  const player = videoPlayerUrl(url);
  if (player) {
    insertHtml(`<iframe src="${player}" width="640" height="360" allowfullscreen></iframe>`);
  }
}
