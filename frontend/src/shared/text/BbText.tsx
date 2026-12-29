import type { CSSProperties, ReactNode } from 'react';

const TAG = /\[(\/?)(b|i|u|center|right|justify|color|size|url|email|img|hr)?(?: ?= ?([^\]]*))?\]/i;
const VOID_TAGS = ['hr', ''];

type Node = string | { tag: string; value: string | undefined; children: Node[] };

/**
 * Texte où l'on peut mettre en forme avec des balises entre crochets : [b]gras[/b], [url=https://…]lien[/url]…
 * Dans un lien, « withoutLinks » ne garde que le texte des liens : le HTML interdit de les imbriquer.
 */
export function BbText({ text, withoutLinks = false }: { text: string; withoutLinks?: boolean }) {
  return text.includes('[') ? <>{parse(text).map((node, key) => render(node, key, withoutLinks))}</> : text;
}

/** Le même texte sans mise en forme, pour les info-bulles et les textes abrégés. */
export function plainText(text: string): string {
  const flatten = (nodes: Node[]): string => nodes.map((node) => (typeof node === 'string' ? node : node.tag === 'img' ? '' : flatten(node.children))).join('');
  return text.includes('[') ? flatten(parse(text)) : text;
}

function parse(text: string): Node[] {
  const root: Node[] = [];
  const open: { tag: string; siblings: Node[] }[] = [];
  let siblings = root;
  let rest = text;
  for (let match = TAG.exec(rest); match; match = TAG.exec(rest)) {
    const [source, slash, name = '', value] = match;
    const tag = name.toLowerCase();
    if (match.index > 0) {
      siblings.push(rest.slice(0, match.index));
    }
    rest = rest.slice(match.index + source.length);
    if (!slash && !tag) {
      siblings.push(source);
    } else if (VOID_TAGS.includes(tag) || (tag === 'img' && value !== undefined)) {
      siblings.push({ tag: tag || 'hr', value, children: [] });
    } else if (!slash) {
      const node = { tag, value, children: [] };
      siblings.push(node);
      open.push({ tag, siblings });
      siblings = node.children;
    } else if (open.some((parent) => parent.tag === tag)) {
      // Ferme aussi les balises oubliées à l'intérieur de celle-ci
      while (open.length > 0) {
        const parent = open.pop()!;
        siblings = parent.siblings;
        if (parent.tag === tag) {
          break;
        }
      }
    }
  }
  if (rest) {
    siblings.push(rest);
  }
  return root;
}

const styles: Record<string, (value: string) => CSSProperties> = {
  center: () => ({ textAlign: 'center' }),
  right: () => ({ textAlign: 'right' }),
  justify: () => ({ textAlign: 'justify' }),
  color: (color) => (/^([a-z]+|#[0-9a-f]{6})$/i.test(color) ? { color } : {}),
  size: (size) => (/^\d+$/.test(size) ? { fontSize: `${size}px` } : {}),
};

function render(node: Node, key: number, withoutLinks: boolean): ReactNode {
  if (typeof node === 'string') {
    return node;
  }
  const { tag, value, children } = node;
  const content = children.map((child, index) => render(child, index, withoutLinks));
  const target = (value ?? children.filter((child) => typeof child === 'string').join('')).trim();
  switch (tag) {
    case 'b':
      return <strong key={key}>{content}</strong>;
    case 'i':
      return <em key={key}>{content}</em>;
    case 'u':
      return <u key={key}>{content}</u>;
    case 'hr':
      return <hr key={key} />;
    case 'center':
    case 'right':
    case 'justify':
      return (
        <div key={key} style={styles[tag]!('')}>
          {content}
        </div>
      );
    case 'color':
    case 'size':
      return (
        <span key={key} style={styles[tag]!(target)}>
          {content}
        </span>
      );
    case 'img':
      return isWebAddress(target) ? <img key={key} src={target} alt="" className="image" /> : null;
    case 'email':
      return withoutLinks ? (
        content
      ) : (
        <a key={key} href={`mailto:${target}`}>
          {content}
        </a>
      );
    default:
      return isWebAddress(target) && !withoutLinks ? (
        <a key={key} href={target} target="_blank" rel="noopener noreferrer">
          {content}
        </a>
      ) : (
        content
      );
  }
}

/** Refuse les adresses « javascript: » et autres, qui exécuteraient du code. */
function isWebAddress(address: string): boolean {
  return /^(https?:\/\/|\/(?!\/))/i.test(address);
}
