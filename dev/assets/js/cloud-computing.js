const mediaDialog = document.getElementById('cloud-media');
const mediaTitle = document.getElementById('cloud-media-title');
const image = mediaDialog.querySelector('img');
const video = mediaDialog.querySelector('video');

for (const link of document.querySelectorAll('.cloud-preview')) {
  link.addEventListener('click', event => {
    if (!mediaDialog.showModal || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
    event.preventDefault();
    const isVideo = link.pathname.endsWith('.mp4');
    mediaTitle.textContent = link.dataset.title || link.querySelector('span').lastChild.textContent;
    image.hidden = isVideo;
    if (video) video.hidden = !isVideo;
    releaseVideo();
    mediaDialog.showModal();
    if (isVideo) {
      video.poster = link.href.replace(/\.mp4$/, '.png');
      video.src = link.href;
      video.play().catch(() => { /* 仍可使用內建播放控制項。 */ });
    } else {
      image.alt = mediaTitle.textContent;
      image.src = link.href;
    }
  });
}

mediaDialog.addEventListener('click', event => {
  if (event.target !== mediaDialog) return;
  const box = mediaDialog.getBoundingClientRect();
  if (event.clientX < box.left || event.clientX > box.right ||
      event.clientY < box.top || event.clientY > box.bottom) mediaDialog.close();
});

function releaseVideo() {
  if (!video?.hasAttribute('src')) return;
  video.pause();
  video.removeAttribute('src');
  video.removeAttribute('poster');
  video.load();
}

mediaDialog.addEventListener('close', () => {
  // 快速切換時，上一個視窗的 close 事件可能延遲送達。
  if (!mediaDialog.open) releaseVideo();
});
