import '@testing-library/jest-dom/vitest';

// jsdom ne sait pas ouvrir les <dialog>
HTMLDialogElement.prototype.showModal ??= function showModal() {
  this.open = true;
};
