(() => {
  const endpoint = new URL('../../data_collection.php', document.currentScript.src);
  document.addEventListener('DOMContentLoaded', () => {
    endpoint.searchParams.set('title', document.title);
    const request = new XMLHttpRequest();
    request.open('GET', endpoint.href, true);
    request.send();
  }, { once: true });
})();
