import { useEffect, useRef, useState } from 'react';

const ACE = '/legacy/jslib/ace-editor';

/** Ce que l'on utilise de l'éditeur Ace, fourni avec GRR. */
interface Ace {
  config: { set: (name: string, value: string) => void };
  edit: (element: HTMLElement) => AceEditor;
}
interface AceEditor {
  setTheme: (name: string) => void;
  session: { setMode: (name: string) => void };
  setValue: (value: string, cursor: number) => void;
  getValue: () => string;
  on: (event: 'change', listener: () => void) => void;
  destroy: () => void;
}

let ace: Promise<Ace> | undefined;

/** Chargé seulement quand on en a besoin : il pèse un demi-mégaoctet. */
const loadAce = () =>
  (ace ??= new Promise((resolve, reject) => {
    const script = document.createElement('script');
    script.src = `${ACE}/ace.js`;
    script.onload = () => resolve((window as unknown as { ace: Ace }).ace);
    script.onerror = reject;
    document.head.append(script);
  }));

interface Props {
  label: string;
  value: string;
  onChange: (css: string) => void;
}

/** Éditeur de code. Une zone de texte simple le remplace tant qu'il n'est pas chargé. */
export function CssEditor({ label, value, onChange }: Props) {
  const container = useRef<HTMLDivElement>(null);
  const [editor, setEditor] = useState<AceEditor | null>(null);

  useEffect(() => {
    let isGone = false;
    let created: AceEditor | undefined;
    loadAce().then(
      (loaded) => {
        if (isGone || !container.current) {
          return;
        }
        loaded.config.set('basePath', ACE);
        created = loaded.edit(container.current);
        created.setTheme('ace/theme/monokai');
        created.session.setMode('ace/mode/css');
        setEditor(created);
      },
      () => undefined,
    );
    return () => {
      isGone = true;
      created?.destroy();
    };
  }, []);

  useEffect(() => {
    // Ne pas déplacer le curseur pendant la frappe
    if (editor && editor.getValue() !== value) {
      editor.setValue(value, -1);
    }
  }, [editor, value]);

  useEffect(() => editor?.on('change', () => onChange(editor.getValue())), [editor, onChange]);

  return (
    <>
      <div ref={container} style={{ height: 400 }} hidden={!editor} />
      {!editor && <textarea aria-label={label} className="form-control text-monospace" style={{ height: 400 }} value={value} onChange={(event) => onChange(event.target.value)} />}
    </>
  );
}
