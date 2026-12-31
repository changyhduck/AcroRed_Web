(() => {
  const groups = new Map();
  const all = document.querySelector('#geo-all');
  const status = document.querySelector('#geo-status');
  const queue = [];
  let active = 0;

  for (const button of document.querySelectorAll('[data-geo-ip]')) {
    const ip = button.dataset.geoIp;
    if (!groups.has(ip)) groups.set(ip, { ip, buttons: [], state: 'ready' });
    const group = groups.get(ip);
    group.buttons.push(button);
    button.addEventListener('click', () => enqueue(group));
  }
  if (!groups.size) return;
  all.parentElement.hidden = false;
  all.addEventListener('click', () => {
    for (const group of groups.values()) enqueue(group);
  });

  function summary() {
    const states = [...groups.values()].map(group => group.state);
    const done = states.filter(state => state === 'done').length;
    const failed = states.filter(state => state === 'failed').length;
    status.textContent = '已查詢 ' + done + ' / ' + groups.size + ' 個公開 IP' +
      (failed ? '，' + failed + ' 個查詢失敗' : '');
    all.disabled = active > 0 || queue.length > 0;
    all.hidden = done === groups.size;
    all.textContent = failed && done + failed === groups.size ? '重試失敗項目' : '查詢本頁位置';
  }

  function enqueue(group) {
    if (group.state !== 'ready' && group.state !== 'failed') return;
    group.state = 'pending';
    for (const button of group.buttons) {
      button.disabled = true;
      button.textContent = '查詢中…';
    }
    queue.push(group);
    pump();
  }

  function pump() {
    while (active < 2 && queue.length) {
      active++;
      lookup(queue.shift());
    }
    summary();
  }

  async function lookup(group) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 15000);
    try {
      const response = await fetch('ip_location.php?ip=' + encodeURIComponent(group.ip), {
        signal: controller.signal, credentials: 'omit', referrerPolicy: 'no-referrer', cache: 'no-store'
      });
      if (!response.ok) throw new Error();
      const data = await response.json();
      if (!data.success || data.ip !== group.ip ||
          !['country', 'region', 'city'].every(key => typeof data[key] === 'string')) throw new Error();
      for (const button of group.buttons) {
        const row = button.closest('tr');
        button.hidden = true;
        button.nextElementSibling.textContent = data.country;
        row.querySelector('.geo-region').textContent = data.region;
        row.querySelector('.geo-city').textContent = data.city;
      }
      group.state = 'done';
    } catch {
      group.state = 'failed';
      for (const button of group.buttons) {
        button.disabled = false;
        button.textContent = '重新查詢';
      }
    } finally {
      clearTimeout(timer);
      active--;
      pump();
    }
  }
  summary();
})();
