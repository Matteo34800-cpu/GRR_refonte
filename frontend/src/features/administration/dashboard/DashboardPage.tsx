import { useState, type DragEvent, type ReactNode } from 'react';

import { useI18n } from '../../../shared/i18n/i18n';
import { ErrorMessage } from '../../../shared/ui/ErrorMessage';
import { useToasts } from '../toast';
import { useDashboard, useSaveDashboard, useSaveDefaultDashboard, type Dashboard, type Placement } from './api';
import './dashboard.css';
import { WarningCount, WIDGETS } from './widgets';

const WIDTHS = { 3: '1/4', 6: '2/4', 9: '3/4', 12: '4/4' };

export function DashboardPage() {
  const { data: dashboard, error, dataUpdatedAt } = useDashboard();
  if (!dashboard) {
    return error && <ErrorMessage error={error} />;
  }
  return <DashboardGrid key={dataUpdatedAt} dashboard={dashboard} />;
}

/** Tableau de bord que chacun arrange à sa façon : ordre, largeur et blocs masqués. */
function DashboardGrid({ dashboard }: { dashboard: Dashboard }) {
  const { t } = useI18n();
  const toasts = useToasts();
  const [widgets, setWidgets] = useState(dashboard.widgets);
  const [hidden, setHidden] = useState(dashboard.hidden);
  const [isEditing, setIsEditing] = useState(false);
  const [dragged, setDragged] = useState<string | null>(null);
  const saving = useSaveDashboard();
  const savingDefault = useSaveDefaultDashboard();
  const report = { onError: toasts.failed };

  function cancel() {
    setWidgets(dashboard.widgets);
    setHidden(dashboard.hidden);
    setIsEditing(false);
  }

  function resize(id: string, width: number) {
    setWidgets(widgets.map((widget) => (widget.id === id ? { id, width } : widget)));
  }

  function hide(widget: Placement) {
    setWidgets(widgets.filter(({ id }) => id !== widget.id));
    setHidden([...hidden, widget]);
  }

  function add(widget: Placement) {
    setHidden(hidden.filter(({ id }) => id !== widget.id));
    setWidgets([...widgets, widget]);
  }

  /** Prend la place du bloc survolé. */
  function moveOver(event: DragEvent, targetId: string) {
    event.preventDefault();
    if (!dragged || dragged === targetId) {
      return;
    }
    const target = widgets.findIndex(({ id }) => id === targetId);
    const moved = widgets.filter(({ id }) => id === dragged);
    const others = widgets.filter(({ id }) => id !== dragged);
    setWidgets([...others.slice(0, target), ...moved, ...others.slice(target)]);
  }

  return (
    <div id="tdb" className={isEditing ? 'tdb-edition' : ''}>
      <div className="tdb-toolbar">
        {isEditing ? (
          <>
            <AddMenu widgets={hidden} onAdd={add} />
            <span className="small text-muted">{t('tdb_aide_ajout')}</span>
            <div className="ml-auto d-flex gap-2">
              <ToolbarButton
                icon="rotate-left"
                title={t('tdb_reinitialiser_aide')}
                onClick={() => {
                  if (window.confirm(t('tdb_reinitialiser_confirm'))) {
                    saving.mutate(null, report);
                  }
                }}
              >
                {t('tdb_reinitialiser')}
              </ToolbarButton>
              {dashboard.canSetDefault && (
                <ToolbarButton
                  icon="users-gear"
                  title={t('tdb_defaut_aide')}
                  onClick={() => {
                    if (window.confirm(t('tdb_defaut_confirm'))) {
                      savingDefault.mutate(widgets, { ...report, onSuccess: () => toasts.show('success', t('tdb_enregistre')) });
                    }
                  }}
                >
                  {t('tdb_defaut')}
                </ToolbarButton>
              )}
              <button type="button" className="btn btn-secondary btn-sm" onClick={cancel}>
                {t('cancel')}
              </button>
              <button type="button" className="btn btn-primary btn-sm" disabled={saving.isPending} onClick={() => saving.mutate(widgets, report)}>
                <i className="fa-solid fa-check mr-1" />
                {t('save')}
              </button>
            </div>
          </>
        ) : (
          <ToolbarButton icon="gear" onClick={() => setIsEditing(true)}>
            {t('tdb_personnaliser')}
          </ToolbarButton>
        )}
      </div>

      <div className="row">
        {widgets.length === 0 && (
          <div className="col-12">
            <div className="alert alert-info">{t('tdb_aucun_widget')}</div>
          </div>
        )}
        {widgets.map((placement) => {
          const { id, width } = placement;
          const { title, icon, content: Content } = WIDGETS[id]!;
          return (
            <div
              key={id}
              className={`tdb-widget col-12 col-lg-${width} ${dragged === id ? 'tdb-dragged' : ''}`}
              draggable={isEditing}
              onDragStart={() => setDragged(id)}
              onDragOver={(event) => moveOver(event, id)}
              onDragEnd={() => setDragged(null)}
            >
              <div className="card" role="region" aria-label={t(title)}>
                <div className="card-header d-flex align-items-center gap-2">
                  {isEditing && <i className="fa-solid fa-grip-vertical text-muted" title={t('tdb_deplacer')} />}
                  <h3 className="card-title mb-0 flex-grow-1">
                    <i className={`fa-solid fa-${icon} mr-1`} /> {t(title)}
                  </h3>
                  {id === 'anomalies' && <WarningCount />}
                  {isEditing && (
                    <div className="tdb-outils">
                      <select className="custom-select custom-select-sm" title={t('tdb_largeur')} aria-label={t('tdb_largeur')} value={width} onChange={(event) => resize(id, Number(event.target.value))}>
                        {Object.entries(WIDTHS).map(([value, label]) => (
                          <option key={value} value={value}>
                            {label}
                          </option>
                        ))}
                      </select>
                      <button type="button" className="btn btn-sm btn-outline-danger" title={t('tdb_masquer')} aria-label={t('tdb_masquer')} onClick={() => hide(placement)}>
                        <i className="fa-solid fa-eye-slash" />
                      </button>
                    </div>
                  )}
                </div>
                <Content />
              </div>
            </div>
          );
        })}
      </div>
    </div>
  );
}

function ToolbarButton({ icon, title, onClick, children }: { icon: string; title?: string; onClick: () => void; children: ReactNode }) {
  return (
    <button type="button" className="btn btn-outline-secondary btn-sm" title={title} onClick={onClick}>
      <i className={`fa-solid fa-${icon} mr-1`} />
      {children}
    </button>
  );
}

function AddMenu({ widgets, onAdd }: { widgets: Placement[]; onAdd: (widget: Placement) => void }) {
  const { t } = useI18n();
  const [isOpen, setIsOpen] = useState(false);
  return (
    <div className="dropdown">
      <button type="button" className="btn btn-outline-primary btn-sm dropdown-toggle" aria-expanded={isOpen} disabled={widgets.length === 0} onClick={() => setIsOpen(!isOpen)}>
        <i className="fa-solid fa-plus mr-1" />
        {t('tdb_ajouter_widget')}
      </button>
      <ul className={`dropdown-menu ${isOpen ? 'show' : ''}`}>
        {widgets.map((widget) => (
          <li key={widget.id}>
            <button
              type="button"
              className="dropdown-item"
              onClick={() => {
                setIsOpen(false);
                onAdd(widget);
              }}
            >
              <i className={`fa-solid fa-${WIDGETS[widget.id]!.icon}`} /> {t(WIDGETS[widget.id]!.title)}
            </button>
          </li>
        ))}
      </ul>
    </div>
  );
}
