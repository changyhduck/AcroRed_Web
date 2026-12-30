const isLocalDevelopment = ['localhost', '127.0.0.1', '[::1]'].includes(window.location.hostname);
if (window.location.protocol === 'http:' && !isLocalDevelopment) {
  const { pathname, search, hash } = window.location;
  window.location.replace(`https://www.acrored.com${pathname}${search}${hash}`);
}
