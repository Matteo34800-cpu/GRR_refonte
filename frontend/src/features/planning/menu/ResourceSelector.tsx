import { Fragment } from 'react';
import { Link, useNavigate } from 'react-router';

import type { CalendarDate } from '../../../shared/date';
import { useI18n } from '../../../shared/i18n/i18n';
import { dayUrl } from '../address';
import type { Navigation } from '../api';

interface Choice {
  key: string;
  label: string;
  /** Texte plus complet pour les listes déroulantes. */
  longLabel?: string;
  to: string;
  isSelected: boolean;
}

interface Group {
  title: string;
  choices: Choice[];
}

interface Props {
  /** Planning ouvert quand on choisit une ressource. */
  view: string;
  /** Planning ouvert quand on choisit un domaine ou toutes ses ressources. */
  areaView: string;
  date: CalendarDate;
  room: number | null;
  navigation: Navigation;
}

const formats = { item: ButtonGroup, select: SelectGroup, list: LinkGroup };

/** Choix du site, du domaine et de la ressource, dans la présentation retenue par la personne ou l'administrateur. */
export function ResourceSelector({ view, areaView, date, room, navigation }: Props) {
  const { t } = useI18n();
  const { site, sites, area, areas, rooms, listFormat } = navigation;
  const Format = formats[listFormat];
  const allRooms: Choice = {
    key: 'all_room',
    label: t('all_rooms'),
    to: dayUrl(areaView, date, { area }),
    isSelected: room === null,
  };
  const groups: Group[] = [
    {
      title: t('sites') + t('deux_points'),
      choices: sites.length < 2 ? [] : sites.map(({ id, name }) => ({ key: String(id), label: name, to: dayUrl(areaView, date, { id_site: id }), isSelected: id === site })),
    },
    {
      title: t('areas'),
      choices: areas.map(({ id, name }) => ({ key: String(id), label: name, to: dayUrl(areaView, date, { area: id }), isSelected: id === area })),
    },
    {
      title: t('rooms') + t('deux_points'),
      choices: [
        ...(rooms.length > 0 && listFormat !== 'list' ? [allRooms] : []),
        ...rooms.map(({ id, name, description }) => ({
          key: String(id),
          label: name,
          longLabel: description ? `${name} (${description})` : name,
          to: dayUrl(view, date, { room: id }),
          isSelected: id === room,
        })),
      ],
    },
  ];
  return groups.filter(({ choices }) => choices.length > 0).map((group) => <Format key={group.title} {...group} />);
}

function ButtonGroup({ title, choices }: Group) {
  const navigate = useNavigate();
  return (
    <>
      <br />
      <div className="panel panel-default">
        <div className="panel-heading">{title}</div>
        <div className="panel-body">
          <div className="ressource">
            {choices.map(({ key, label, to, isSelected }) => (
              <input
                key={key}
                type="button"
                className={`btn btn-lg btn-block ${isSelected ? 'btn-primary item_select' : 'btn-default item'}`}
                aria-current={isSelected || undefined}
                value={label}
                onClick={() => void navigate(to)}
              />
            ))}
          </div>
        </div>
      </div>
    </>
  );
}

function SelectGroup({ title, choices }: Group) {
  const navigate = useNavigate();
  return (
    <>
      <b>
        <i>{title}</i>
      </b>
      <div>
        <select
          className="form-control"
          aria-label={title}
          value={choices.find(({ isSelected }) => isSelected)?.to}
          onChange={(event) => void navigate(event.target.value)}
        >
          {choices.map(({ key, label, longLabel = label, to }) => (
            <option key={key} value={to}>
              {longLabel}
            </option>
          ))}
        </select>
      </div>
    </>
  );
}

function LinkGroup({ title, choices }: Group) {
  return (
    <>
      <b>
        <i>
          <span className="bground">{title}</span>
        </i>
      </b>
      <br />
      {choices.map(({ key, label, to, isSelected }) => (
        <Fragment key={key}>
          <Link to={to} aria-current={isSelected || undefined}>
            {isSelected ? <b>&gt; {label}</b> : label}
          </Link>
          <br />
        </Fragment>
      ))}
    </>
  );
}
