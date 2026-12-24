export function buildMailto(form) {
  const fields = new FormData(form);
  const subject = form.dataset.subjectTemplate.replace('{company}', () => fields.get('company'));
  const lines = ['company', 'contact', 'phone', 'mobile', 'email']
    .filter(name => fields.get(name)?.trim())
    .map(name => `${form.elements.namedItem(name).labels[0].textContent.trim()}: ${fields.get(name)}`);
  const choices = fields.getAll(form.dataset.choiceName || 'requirements');
  if (choices.length) lines.push('', `${form.dataset.requirementsLabel}:`, ...choices.map(item => `- ${item}`));
  const message = fields.get('message').trim();
  if (message) lines.push('', `${form.dataset.messageLabel}: ${message}`);
  return `mailto:sales@acrored.com?subject=${encodeURIComponent(subject)}&body=${encodeURIComponent(lines.join('\n'))}`;
}

for (const form of document.querySelectorAll('form[data-subject-template]')) {
  const error = form.querySelector('[data-choice-error]');
  if (error) {
    form.addEventListener('change', event => {
      if (event.target.name === form.dataset.choiceName && event.target.checked) error.hidden = true;
    });
  }

  form.addEventListener('submit', event => {
    event.preventDefault();
    if (error && !new FormData(form).getAll(form.dataset.choiceName).length) {
      error.hidden = false;
      form.querySelector(`input[name="${form.dataset.choiceName}"]`).focus();
      return;
    }
    window.location.href = buildMailto(form);
  });
}
