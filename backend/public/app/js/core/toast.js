/* Toast global do app. */

import { $ } from './dom.js';

function toast(message, type = 'info') {
  const element = $('#toast');
  element.textContent = message;
  element.className = `toast ${type === 'error' ? 'error' : type === 'success' ? 'success' : ''}`;
  element.hidden = false;
  clearTimeout(toast.timer);
  toast.timer = setTimeout(() => { element.hidden = true; }, type === 'error' ? 4800 : 3200);
}

export { toast };
