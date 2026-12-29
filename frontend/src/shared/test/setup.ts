import '@testing-library/jest-dom/vitest';
import { configure } from '@testing-library/react';

// Une seconde ne suffit pas toujours aux grandes pages sur une machine chargée
configure({ asyncUtilTimeout: 4000 });

// jsdom ne sait pas ouvrir les <dialog>
HTMLDialogElement.prototype.showModal ??= function showModal() {
  this.open = true;
};
