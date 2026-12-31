const sources = document.querySelectorAll('[data-move]');
const feedback = document.getElementById('move-state');
const initialMessage = feedback.textContent;

sources.forEach((button, index) => {
  button.addEventListener('click', () => {
    if (button.getAttribute('aria-pressed') === 'true') return;
    button.setAttribute('aria-pressed', 'true');
    button.querySelector('span').textContent = '已移入 ✓';
    button.closest('.lane').classList.add('active');
    const count = document.querySelectorAll('.lane.active').length;
    const origin = button.dataset.move === '實體機' ? '實體機（P2V）' : button.dataset.move + ' VM';
    feedback.textContent = origin + ' → AcroFlex VM 0' + (index + 1) + '。已示範 ' + count + ' 種來源。';
  });
});

document.getElementById('restart').addEventListener('click', () => {
  sources.forEach(button => {
    button.setAttribute('aria-pressed', 'false');
    button.querySelector('span').textContent = '遷移 ↓';
    button.closest('.lane').classList.remove('active');
  });
  feedback.textContent = initialMessage;
});
