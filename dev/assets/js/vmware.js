(() => {
  const wizard = document.querySelector('#migration .wizard');
  const sources = [...wizard.querySelectorAll('[data-move]')];
  const steps = wizard.querySelectorAll('.guide b');
  const inventory = wizard.querySelectorAll('[data-vm]');
  const migrate = wizard.querySelector('#migrate');
  const restart = wizard.querySelector('#restart');
  let selected;
  let timer;

  function display(phase) {
    wizard.dataset.phase = phase;
    const busy = phase === 'moving' || phase === 'creating';
    const step = phase === 'start' ? 0 : phase === 'done' ? 2 : 1;
    steps.forEach((label, index) => {
      if (index === step) label.setAttribute('aria-current', 'step');
      else label.removeAttribute('aria-current');
      label.classList.toggle('complete', index < step);
    });
    for (const source of sources) {
      source.disabled = busy || source.classList.contains('moved');
      source.setAttribute('aria-pressed', String(source === selected));
    }
    migrate.disabled = phase !== 'ready';
    for (const message of wizard.querySelectorAll('[data-message]')) {
      message.hidden = message.dataset.message !== phase;
      if (!message.hidden && selected) {
        message.querySelector('strong').textContent =
          selected.querySelector('b').textContent + ' · ' + selected.querySelector('span').textContent;
      }
    }
    wizard.querySelector('.next-source').hidden = phase !== 'done' || sources.every(source => source.disabled);
  }

  for (const source of sources) {
    source.addEventListener('click', () => {
      selected = source;
      display('ready');
    });
  }

  function finish() {
    selected.classList.add('moved');
    wizard.querySelector('.vacant').hidden = true;
    wizard.querySelector('[data-vm="' + selected.dataset.move + '"]').hidden = false;
    display('done');
  }

  migrate.addEventListener('click', () => {
    if (matchMedia('(prefers-reduced-motion: reduce)').matches) {
      finish();
      return;
    }
    display('moving');
    timer = setTimeout(() => {
      display('creating');
      timer = setTimeout(finish, 950);
    }, 1500);
  });

  restart.addEventListener('click', () => {
    clearTimeout(timer);
    selected = null;
    sources.forEach(source => source.classList.remove('moved'));
    inventory.forEach(vm => vm.hidden = true);
    wizard.querySelector('.vacant').hidden = false;
    display('start');
  });

  display('start');
  wizard.hidden = false;
})();
