import { useEffect, useRef, useState, type MouseEvent, type ReactNode } from 'react';

import { format, insertLink, insertPicture, insertTable, insertVideo, setFontSize, setLineHeight } from './commands';
import './html-editor.css';

const STYLES = [
  ['p', 'Normal'],
  ['blockquote', 'Citation'],
  ['pre', 'Code source'],
  ...[1, 2, 3, 4, 5, 6].map((level) => [`h${level}`, `Titre ${level}`] as const),
] as const;
const SIZES = [8, 10, 12, 14, 16, 18, 20, 24, 28, 32, 36, 48];
const FONTS = ['Arial', 'Courier', 'Georgia', 'Helvetica', 'Times New Roman', 'Trebuchet MS', 'Verdana'];
const LINE_HEIGHTS = ['1.0', '1.2', '1.4', '1.5', '1.6', '1.8', '2.0', '3.0'];
const COLORS = [
  ['#000000', '#424242', '#636363', '#9C27B0', '#3F51B5'],
  ['#2196F3', '#03A9F4', '#00BCD4', '#009688', '#4CAF50'],
  ['#8BC34A', '#CDDC39', '#FFEB3B', '#FFC107', '#FF9800'],
  ['#FF5722', '#F44336', '#E91E63', '#795548', '#FFFFFF'],
];
const TABLE_SIZE = [1, 2, 3, 4, 5, 6, 7, 8];

interface Props {
  id: string;
  label: string;
  /** HTML. Seule la valeur de départ compte : ensuite, l'éditeur fait foi. */
  value: string;
  onChange: (html: string) => void;
  height?: number;
}

type Menu = 'style' | 'size' | 'font' | 'color' | 'paragraph' | 'height' | 'table';
type Question = 'link' | 'picture' | 'video';

const QUESTIONS: Record<Question, { label: string; insert: (url: string) => void }> = {
  link: { label: 'Adresse du lien', insert: insertLink },
  picture: { label: 'Adresse de l’image', insert: insertPicture },
  video: { label: 'Adresse de la vidéo (YouTube, Vimeo ou Dailymotion)', insert: insertVideo },
};

/** Éditeur de texte mis en forme, avec les boutons et l'aspect de celui de l'ancienne version. */
export function HtmlEditor({ id, label, value, onChange, height = 350 }: Props) {
  const editor = useRef<HTMLDivElement>(null);
  const initialHtml = useRef(value);
  const [source, setSource] = useState<string | null>(null);
  const [isFullscreen, setIsFullscreen] = useState(false);
  const [menu, setMenu] = useState<Menu | null>(null);
  const [question, setQuestion] = useState<Question | null>(null);
  const savedSelection = useRef<Range | null>(null);
  const isSource = source !== null;

  useEffect(() => {
    if (editor.current) {
      editor.current.innerHTML = initialHtml.current;
    }
  }, []);

  const publish = () => onChange(editor.current?.innerHTML ?? '');

  /** Applique une commande à la sélection, que les boutons ne font pas perdre. */
  function run(command: (editor: HTMLElement) => void) {
    if (editor.current) {
      editor.current.focus();
      command(editor.current);
      publish();
    }
    setMenu(null);
  }

  function ask(next: Question) {
    const selection = window.getSelection();
    savedSelection.current = selection && selection.rangeCount > 0 && editor.current?.contains(selection.anchorNode) ? selection.getRangeAt(0) : null;
    setMenu(null);
    setQuestion(next);
  }

  function answer(url: string) {
    setQuestion(null);
    editor.current?.focus();
    if (savedSelection.current) {
      const selection = window.getSelection();
      selection?.removeAllRanges();
      selection?.addRange(savedSelection.current);
    }
    if (question) {
      run(() => QUESTIONS[question].insert(url));
    }
  }

  function toggleSource() {
    if (isSource && editor.current) {
      editor.current.innerHTML = source;
      publish();
    }
    setSource(isSource ? null : (editor.current?.innerHTML ?? ''));
  }

  const command = (icon: string, title: string, name: string, argument?: string) => (
    <ToolButton icon={icon} title={title} isDisabled={isSource} onClick={() => run(() => format(name, argument))} />
  );
  const dropdown = (name: Menu, title: string, content: ReactNode, children: ReactNode) => (
    <div className={`note-btn-group ${menu === name ? 'open' : ''}`}>
      <button type="button" className="note-btn dropdown-toggle" title={title} aria-label={title} aria-expanded={menu === name} disabled={isSource} onMouseDown={keepSelection} onClick={() => setMenu(menu === name ? null : name)}>
        {content}
      </button>
      {menu === name && (
        <div className="note-dropdown-menu" onMouseDown={keepSelection}>
          {children}
        </div>
      )}
    </div>
  );

  return (
    <div
      className={`note-editor note-frame ${isSource ? 'codeview' : ''} ${isFullscreen ? 'fullscreen' : ''}`}
      onBlur={(event) => {
        if (!event.currentTarget.contains(event.relatedTarget)) {
          setMenu(null);
        }
      }}
    >
      <div className="note-toolbar" role="toolbar" aria-label={label}>
        {dropdown('style', 'Style', <i className="note-icon-magic" />, STYLES.map(([tag, name]) => <MenuItem key={tag} label={name} onClick={() => run(() => format('formatBlock', tag))} />))}
        {dropdown('size', 'Taille de police', '12', SIZES.map((size) => <MenuItem key={size} label={String(size)} onClick={() => run((element) => setFontSize(element, size))} />))}
        {dropdown('font', 'Police', 'Police', FONTS.map((font) => <MenuItem key={font} label={<span style={{ fontFamily: font }}>{font}</span>} onClick={() => run(() => format('fontName', font))} />))}
        {dropdown(
          'color',
          'Couleur',
          <i className="note-icon-font" style={{ backgroundColor: '#ffff00' }} />,
          <div className="grr-editor-palettes">
            <Palette title="Couleur de fond" onChoose={(color) => run(() => format('hiliteColor', color))} />
            <Palette title="Couleur du texte" onChoose={(color) => run(() => format('foreColor', color))} />
          </div>,
        )}
        <div className="note-btn-group">
          {command('bold', 'Gras', 'bold')}
          {command('italic', 'Italique', 'italic')}
          {command('underline', 'Souligné', 'underline')}
          {command('strikethrough', 'Barré', 'strikeThrough')}
          {command('eraser', 'Effacer la mise en forme', 'removeFormat')}
          {command('superscript', 'Exposant', 'superscript')}
          {command('subscript', 'Indice', 'subscript')}
        </div>
        <div className="note-btn-group">
          {command('unorderedlist', 'Liste à puces', 'insertUnorderedList')}
          {command('orderedlist', 'Liste numérotée', 'insertOrderedList')}
          {dropdown(
            'paragraph',
            'Paragraphe',
            <i className="note-icon-align-left" />,
            <div className="grr-editor-buttons">
              {command('align-left', 'Aligner à gauche', 'justifyLeft')}
              {command('align-center', 'Centrer', 'justifyCenter')}
              {command('align-right', 'Aligner à droite', 'justifyRight')}
              {command('align-justify', 'Justifier', 'justifyFull')}
              {command('align-outdent', 'Diminuer le retrait', 'outdent')}
              {command('align-indent', 'Augmenter le retrait', 'indent')}
            </div>,
          )}
        </div>
        {dropdown('height', 'Interligne', <i className="note-icon-text-height" />, LINE_HEIGHTS.map((lineHeight) => <MenuItem key={lineHeight} label={lineHeight} onClick={() => run((element) => setLineHeight(element, lineHeight))} />))}
        {dropdown(
          'table',
          'Tableau',
          <i className="note-icon-table" />,
          <div className="grr-editor-table">
            {TABLE_SIZE.map((rows) => (
              <div key={rows}>
                {TABLE_SIZE.map((columns) => (
                  <button key={columns} type="button" title={`${columns} x ${rows}`} aria-label={`${columns} x ${rows}`} onClick={() => run(() => insertTable(columns, rows))} />
                ))}
              </div>
            ))}
          </div>,
        )}
        <div className="note-btn-group">
          <ToolButton icon="link" title="Lien" isDisabled={isSource} onClick={() => ask('link')} />
          <ToolButton icon="picture" title="Image" isDisabled={isSource} onClick={() => ask('picture')} />
          <ToolButton icon="video" title="Vidéo" isDisabled={isSource} onClick={() => ask('video')} />
        </div>
        <div className="note-btn-group">
          <ToolButton icon="arrows-alt" title="Plein écran" isActive={isFullscreen} onClick={() => setIsFullscreen(!isFullscreen)} />
          <ToolButton icon="code" title="Voir le code HTML" isActive={isSource} onClick={toggleSource} />
        </div>
        <div className="note-btn-group">
          {command('undo', 'Annuler', 'undo')}
          {command('redo', 'Refaire', 'redo')}
        </div>
      </div>
      {question && <UrlQuestion kind={question} onAnswer={answer} onCancel={() => setQuestion(null)} />}
      <div className="note-editing-area">
        {isSource && (
          <textarea
            className="note-codable"
            aria-label={`${label} (HTML)`}
            style={{ height }}
            value={source}
            onChange={(event) => {
              setSource(event.target.value);
              onChange(event.target.value);
            }}
          />
        )}
        <div ref={editor} id={id} className="note-editable" contentEditable role="textbox" aria-multiline="true" aria-label={label} style={{ height: isFullscreen ? '90vh' : height }} onInput={publish} />
      </div>
    </div>
  );
}

const keepSelection = (event: MouseEvent) => event.preventDefault();

function ToolButton({ icon, title, isActive = false, isDisabled = false, onClick }: { icon: string; title: string; isActive?: boolean; isDisabled?: boolean; onClick: () => void }) {
  return (
    <button type="button" className={`note-btn ${isActive ? 'active' : ''}`} title={title} aria-label={title} disabled={isDisabled} onMouseDown={keepSelection} onClick={onClick}>
      <i className={`note-icon-${icon}`} />
    </button>
  );
}

function MenuItem({ label, onClick }: { label: ReactNode; onClick: () => void }) {
  return (
    <button type="button" className="note-dropdown-item grr-editor-item" onClick={onClick}>
      {label}
    </button>
  );
}

function Palette({ title, onChoose }: { title: string; onChoose: (color: string) => void }) {
  return (
    <div>
      {title}
      {COLORS.map((row, index) => (
        <div key={index}>
          {row.map((color) => (
            <button key={color} type="button" title={color} aria-label={`${title} ${color}`} style={{ backgroundColor: color }} onClick={() => onChoose(color)} />
          ))}
        </div>
      ))}
    </div>
  );
}

/** Demande une adresse, ou un fichier pour une image : elle est alors enregistrée dans le texte lui-même. */
function UrlQuestion({ kind, onAnswer, onCancel }: { kind: Question; onAnswer: (url: string) => void; onCancel: () => void }) {
  const [url, setUrl] = useState('');
  const submit = () => url.trim() && onAnswer(url.trim());

  function readFile(file: File | undefined) {
    if (file) {
      const reader = new FileReader();
      reader.onload = () => onAnswer(String(reader.result));
      reader.readAsDataURL(file);
    }
  }

  return (
    <div className="grr-editor-question">
      <input
        autoFocus
        type="text"
        className="form-control form-control-sm"
        placeholder={QUESTIONS[kind].label}
        aria-label={QUESTIONS[kind].label}
        value={url}
        onChange={(event) => setUrl(event.target.value)}
        onKeyDown={(event) => {
          if (event.key === 'Enter') {
            // Ne pas envoyer le formulaire qui contient l'éditeur
            event.preventDefault();
            submit();
          } else if (event.key === 'Escape') {
            onCancel();
          }
        }}
      />
      {kind === 'picture' && <input type="file" accept="image/*" aria-label="Fichier de l’image" onChange={(event) => readFile(event.target.files?.[0])} />}
      <button type="button" className="note-btn" onClick={submit}>
        Insérer
      </button>
      <button type="button" className="note-btn" onClick={onCancel}>
        Annuler
      </button>
    </div>
  );
}
