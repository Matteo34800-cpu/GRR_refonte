import { useState, useSyncExternalStore, type ReactNode } from 'react';

import type { CalendarDate } from '../../shared/date';
import { useI18n } from '../../shared/i18n/i18n';
import { ModuleContent } from '../modules/ModuleContent';
import { usePlanningAddress } from './address';
import { useNavigation, type Navigation } from './api';
import { DateField } from './menu/DateField';
import { IconLegend, TypeLegend } from './menu/Legends';
import { MiniCalendars } from './menu/MiniCalendar';
import { ResourceSelector } from './menu/ResourceSelector';
import { MovingProvider } from './moving/MovingProvider';
import './planning.css';
import type { PlanningControls } from './PlanningCaption';
import { PlanningColors } from './PlanningColors';
import { canMoveIn, type PlanningView } from './views';

interface Props {
  view: PlanningView;
  date: CalendarDate;
  room: number | null;
  children: (controls: PlanningControls) => ReactNode;
}

/** Cadre commun aux plannings : menu à gauche ou en haut, que chacun peut cacher, puis le planning. */
export function PlanningLayout({ children, ...view }: Props) {
  const { t } = useI18n();
  const { selection, isPrinted } = usePlanningAddress();
  const navigation = useNavigation(selection);
  const [isMenuHidden, setMenuHidden] = useState(navigation.menuStartsHidden);
  const { printOpensNewWindow, menuPosition, colors } = navigation;

  if (isPrinted) {
    return (
      <div id="print_planning">
        <PlanningColors colors={colors} />
        {children({ menuButton: null, printOpensNewWindow })}
      </div>
    );
  }

  const menuButton = (
    <button
      type="button"
      className="btn btn-default btn-sm"
      title={t(isMenuHidden ? 'show_left_menu' : 'hide_left_menu')}
      aria-expanded={!isMenuHidden}
      onClick={() => setMenuHidden(!isMenuHidden)}
    >
      <i className="fas fa-bars" aria-hidden="true" />
    </button>
  );
  const planning = children({ menuButton, printOpensNewWindow });
  const Menu = menuPosition === 'top' ? TopMenu : LeftMenu;
  return (
    <div className={`planning-page ${menuPosition === 'left' && !isMenuHidden ? 'has-left-menu' : ''}`}>
      <PlanningColors colors={colors} />
      {!isMenuHidden && <Menu {...view} navigation={navigation} />}
      <div id="planning2">
        <ModuleContent place="planning" />
        {navigation.canMoveBookings && canMoveIn(view.view) ? <MovingProvider canSwap={navigation.canSwapBookings}>{planning}</MovingProvider> : planning}
        <BackToTop />
      </div>
    </div>
  );
}

type MenuProps = Omit<Props, 'children'> & { navigation: Navigation };

function LeftMenu(props: MenuProps) {
  const { view, date, room, navigation } = props;
  const { showsDateField, area, typeLegend, iconLegend } = navigation;
  return (
    <div id="menuGauche2">
      {showsDateField && <DateField date={date} area={area} room={room} />}
      <div id="calendriersG">
        <MiniCalendars view={view} date={date} room={room} navigation={navigation} />
      </div>
      <div className="col-lg-12 col-md-12 col-xs-12">
        <div id="resource_selectorG">
          <ResourceSelector {...props} />
        </div>
        {typeLegend && (
          <div id="legendeG">
            <TypeLegend types={typeLegend} />
          </div>
        )}
        {iconLegend && (
          <div id="legendeIconesG">
            <IconLegend icons={iconLegend} />
          </div>
        )}
      </div>
    </div>
  );
}

function TopMenu(props: MenuProps) {
  const { view, date, room, navigation } = props;
  const { showsDateField, area, typeLegend, iconLegend } = navigation;
  return (
    <div id="menuHaut" className="row">
      <div id="resource_selectorH" className="col-lg-2 col-md-3 col-xs-12">
        <ResourceSelector {...props} />
      </div>
      {showsDateField && <DateField date={date} area={area} room={room} />}
      <div id="calendriersH" className="col-lg-8 col-md-6 col-xs-12">
        <MiniCalendars view={view} date={date} room={room} navigation={navigation} />
      </div>
      {typeLegend && (
        <div id="legendeH" className="col-lg-2 col-md-3 col-xs-12">
          <TypeLegend types={typeLegend} />
        </div>
      )}
      {iconLegend && (
        <div id="legendeIconesH" className="col-lg-2 col-md-3 col-xs-12">
          <IconLegend icons={iconLegend} />
        </div>
      )}
    </div>
  );
}

function subscribeToScroll(onChange: () => void) {
  window.addEventListener('scroll', onChange, { passive: true });
  return () => window.removeEventListener('scroll', onChange);
}

export function BackToTop() {
  const { t } = useI18n();
  const isScrolled = useSyncExternalStore(subscribeToScroll, () => window.scrollY > 0);

  return (
    isScrolled && (
      <button type="button" id="toTop" onClick={() => window.scrollTo({ top: 0, behavior: 'smooth' })}>
        <b>{t('top_of_page')}</b>
      </button>
    )
  );
}
