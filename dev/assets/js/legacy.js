(() => {
  const demo = document.getElementById('demo');
  const controls = demo.querySelector('.stages');
  controls.addEventListener('click', event => {
    const button = event.target.closest('[data-step]');
    if (!button) return;
    demo.dataset.stage = button.dataset.step;
    for (const item of controls.querySelectorAll('button')) {
      item.setAttribute('aria-pressed', String(item === button));
    }
    for (const copy of demo.querySelectorAll('[data-copy]')) {
      copy.hidden = copy.dataset.copy !== demo.dataset.stage;
    }
  });
  controls.hidden = false;
})();
