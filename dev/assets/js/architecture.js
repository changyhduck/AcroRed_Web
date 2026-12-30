const architecture = document.querySelector('[data-architecture]');
const architectureStatus = architecture.querySelector('[data-architecture-status]');
const architectureCounts = architecture.querySelector('[data-architecture-counts]');
const architectureControls = architecture.querySelector('[data-architecture-controls]');
const addCompute = architectureControls.querySelector('[data-architecture-action="compute"]');
const addStorage = architectureControls.querySelector('[data-architecture-action="storage"]');
const computeLimit = 2;
const storagePair = 2;
let computeHosts = 0;
let storageHosts = 0;

function showArchitecture(compute, storage) {
  computeHosts = compute;
  storageHosts = storage;
  architecture.dataset.computeHosts = String(compute);
  architecture.dataset.storageHosts = String(storage);
  addCompute.setAttribute('aria-disabled', String(compute === computeLimit));
  addStorage.setAttribute('aria-disabled', String(storage === storagePair));
  architectureCounts.textContent = architecture.dataset.counts
    .replace('{compute}', String(compute))
    .replace('{storage}', String(storage));
  const state = compute && storage ? 'both' : compute ? 'computeState' : storage ? 'storageState' : 'initial';
  architectureStatus.textContent = architecture.dataset[state];
}

architectureControls.hidden = false;
architectureControls.addEventListener('click', event => {
  const button = event.target.closest('[data-architecture-action]');
  if (!button || button.getAttribute('aria-disabled') === 'true') return;

  switch (button.dataset.architectureAction) {
    case 'reset':
      showArchitecture(0, 0);
      break;
    case 'compute':
      showArchitecture(computeHosts + 1, storageHosts);
      break;
    case 'storage':
      showArchitecture(computeHosts, storagePair);
      break;
  }
});
