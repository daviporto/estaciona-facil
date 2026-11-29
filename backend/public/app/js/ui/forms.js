/* Erros inline de formulários. */

function showFormError(form, message) {
  const existing = form.querySelector('.form-error');
  if (existing) existing.remove();
  const element = document.createElement('div');
  element.className = 'form-error';
  element.textContent = message;
  const actions = form.querySelector('.auth-actions, .modal-actions, button[type="submit"]');
  if (actions) actions.before(element);
  else form.append(element);
  element.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}

export { showFormError };
