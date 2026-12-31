const choices = document.querySelectorAll('.switches button');
for (const choice of choices) {
  choice.addEventListener('click', () => {
    for (const option of choices) {
      const selected = option === choice;
      option.setAttribute('aria-pressed', String(selected));
      document.getElementById(option.getAttribute('aria-controls')).hidden = !selected;
    }
  });
}
