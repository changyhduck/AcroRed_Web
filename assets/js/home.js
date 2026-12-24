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

videoTrigger.addEventListener('click', () => {
  videoDialog.showModal();
  if (!architectureVideo.hasAttribute('src')) architectureVideo.src = architectureVideo.dataset.src;
  architectureVideo.play().catch(() => {
    // 瀏覽器限制自動播放時，可使用影片控制列啟動播放。
  });
});

videoDialog.addEventListener('click', event => {
  if (event.target !== videoDialog) return;
  const bounds = videoDialog.getBoundingClientRect();
  if (event.clientX < bounds.left || event.clientX >= bounds.right ||
      event.clientY < bounds.top || event.clientY >= bounds.bottom) videoDialog.close();
});

videoDialog.addEventListener('close', () => {
  architectureVideo.pause();
  videoTrigger.focus();
});
