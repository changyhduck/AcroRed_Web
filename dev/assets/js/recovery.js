const demo = document.querySelector('#demo');
const controls = demo.querySelector('.steps');
const versions = demo.querySelector('fieldset');
const restored = demo.querySelector('.recovered');

function updateVersion() {
  restored.querySelector('output').textContent = versions.querySelector(':checked').value;
}

const packet = demo.querySelector('.transfer u');
let transfer;

function selectStage(step) {
  transfer?.cancel();
  transfer = null;
  if (step !== 'restore' || !packet.animate || matchMedia('(prefers-reduced-motion: reduce)').matches) {
    showStage(step);
    return;
  }
  showStage('transfer');
  transfer = packet.animate([
    { left: '100%', opacity: 0 },
    { left: '90%', opacity: 1 },
    { left: '10%', opacity: 1 },
    { left: '0%', opacity: 0 }
  ], { duration: 950, iterations: 3 });
  const current = transfer;
  current.onfinish = () => {
    if (transfer !== current) return;
    transfer = null;
    showStage('restore');
  };
}

function showStage(stage) {
  demo.dataset.stage = stage;
  for (const button of controls.querySelectorAll('[aria-pressed]')) {
    button.setAttribute('aria-pressed', String(button.dataset.step === (stage === 'transfer' ? 'restore' : stage)));
  }
  for (const message of demo.querySelectorAll('[data-copy]')) {
    message.hidden = message.dataset.copy !== stage;
  }
  versions.hidden = stage === 'initial' || stage === 'backup';
  demo.querySelector('.empty').hidden = !versions.hidden;
  restored.hidden = stage !== 'restore';
  if (versions.hidden) versions.querySelector('[checked]').checked = true;
  updateVersion();
}

controls.addEventListener('click', event => {
  const button = event.target.closest('[data-step]');
  if (button) selectStage(button.dataset.step);
});
versions.addEventListener('change', () => {
  if (['transfer', 'restore'].includes(demo.dataset.stage)) selectStage('restore');
  else updateVersion();
});
showStage('initial');
controls.hidden = false;
