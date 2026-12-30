const comparisonToggle = document.getElementById('comparison-toggle');
const comparisonDetails = document.getElementById('comparison-details');
const comparisonExpandLabel = comparisonToggle.textContent;
comparisonDetails.setAttribute('data-collapsed', '');
comparisonToggle.hidden = false;
comparisonToggle.addEventListener('click', () => {
  const expanded = !comparisonDetails.toggleAttribute('data-collapsed');
  comparisonToggle.setAttribute('aria-expanded', String(expanded));
  comparisonToggle.textContent = expanded ? comparisonToggle.dataset.collapseLabel : comparisonExpandLabel;
});

const videoDialog = document.getElementById('videoModal');
const videoTrigger = document.getElementById('open-video');
const architectureVideo = document.getElementById('modalVideo');

videoTrigger.addEventListener('click', event => {
  if (typeof videoDialog.showModal !== 'function') return;
  event.preventDefault();
  videoDialog.showModal();
  if (!architectureVideo.hasAttribute('src')) architectureVideo.src = architectureVideo.dataset.src;
  architectureVideo.play().catch(() => {
    // 瀏覽器限制自動播放時，可使用影片控制列啟動播放。
  });
});

function closeOnBackdrop(event) {
  const dialog = event.currentTarget;
  if (event.target !== dialog) return;
  const bounds = dialog.getBoundingClientRect();
  if (event.clientX < bounds.left || event.clientX >= bounds.right ||
      event.clientY < bounds.top || event.clientY >= bounds.bottom) dialog.close();
}

videoDialog.addEventListener('click', closeOnBackdrop);

const migrationDialog = document.getElementById('migration-dialog');
if (typeof migrationDialog?.showModal === 'function') {
  const trigger = document.getElementById('migration-info');
  const fallback = document.getElementById('migration-fallback');
  migrationDialog.append(fallback.querySelector('.migration-copy'));
  fallback.remove();
  trigger.hidden = false;
  trigger.addEventListener('click', () => {
    migrationDialog.showModal();
    migrationDialog.scrollTop = 0;
  });
  migrationDialog.addEventListener('click', closeOnBackdrop);
}

videoDialog.addEventListener('close', () => {
  architectureVideo.pause();
  videoTrigger.focus();
});
