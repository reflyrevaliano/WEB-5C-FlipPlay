export function escapeHtml(value) {
  return String(value ?? '')
    .replace(/&/g, '&amp;')
    .replace(/</g, '&lt;')
    .replace(/>/g, '&gt;')
    .replace(/"/g, '&quot;')
    .replace(/'/g, '&#039;');
}

export function clearFieldErrors(formElement) {
  if (!formElement) return;
  const errorNodes = formElement.querySelectorAll('[data-error-for]');
  errorNodes.forEach((node) => {
    node.textContent = '';
    node.classList.add('hidden');
  });
}

export function renderFieldErrors(formElement, errors) {
  if (!formElement || !errors || typeof errors !== 'object') return;
  clearFieldErrors(formElement);

  Object.entries(errors).forEach(([field, messages]) => {
    const errorNode = formElement.querySelector(`[data-error-for="${field}"]`);
    if (errorNode) {
      errorNode.textContent = Array.isArray(messages) ? messages[0] : String(messages);
      errorNode.classList.remove('hidden');
    }
  });
}
