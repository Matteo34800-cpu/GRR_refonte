import { act, fireEvent, render, screen } from '@testing-library/react';

import type { AppInstallation as Component } from './AppInstallation';

vi.mock('../../shared/i18n/i18n', () => ({ useI18n: () => ({ t: (key: string) => key }) }));

let AppInstallation: typeof Component;
const showModal = vi.fn();

function offer(outcome: string) {
  const event = Object.assign(new Event('beforeinstallprompt', { cancelable: true }), { prompt: () => Promise.resolve(), userChoice: Promise.resolve({ outcome }) });
  act(() => void window.dispatchEvent(event));
  return event;
}

const banner = () => screen.queryByText('pwa_install_title');
const click = (name: string) => act(async () => fireEvent.click(screen.getByRole('button', { name })));

beforeEach(async () => {
  vi.useFakeTimers();
  vi.stubGlobal('matchMedia', () => ({ matches: false }));
  HTMLDialogElement.prototype.showModal = showModal.mockClear();
  localStorage.clear();
  // L'état du navigateur est gardé par le module : un nouveau à chaque essai
  vi.resetModules();
  ({ AppInstallation } = await import('./AppInstallation'));
});
afterEach(() => vi.useRealTimers());

describe('AppInstallation', () => {
  it('propose l’installation du navigateur, même annoncée avant l’affichage', async () => {
    expect(offer('accepted').defaultPrevented).toBe(true);
    render(<AppInstallation />);
    await click('pwa_install_button');
    expect(banner()).not.toBeInTheDocument();
    expect(showModal).not.toHaveBeenCalled();
  });

  it('attend un instant, puis explique comment faire quand le navigateur ne propose rien', async () => {
    render(<AppInstallation />);
    expect(banner()).not.toBeInTheDocument();
    act(() => void vi.advanceTimersByTime(2500));
    await click('pwa_install_button');
    expect(showModal).toHaveBeenCalled();
    expect(banner()).toBeInTheDocument();
  });

  it('ne redemande pas pendant trente jours', async () => {
    const { unmount } = render(<AppInstallation />);
    offer('accepted');
    await click('pwa_install_later');
    expect(banner()).not.toBeInTheDocument();
    unmount();
    render(<AppInstallation />);
    act(() => void vi.advanceTimersByTime(3000));
    expect(banner()).not.toBeInTheDocument();
  });
});
