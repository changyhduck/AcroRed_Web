const navToggle = document.getElementById('nav-toggle');
const navigation = document.getElementById('site-nav');
const compactLayout = window.matchMedia('(width < 64rem)');
const disclosures = [...navigation.querySelectorAll('details')];
const chineseBrand = document.querySelector('.site-brand-zh');
const englishBrand = document.querySelector('.site-brand-en');

// Keep the current section when changing Chinese scripts, including after in-page navigation.
function syncLanguageLinks() {
  for (const link of navigation.querySelectorAll('.language-picker a')) {
    link.search = location.search;
    link.hash = location.hash;
  }
}
syncLanguageLinks();
window.addEventListener('hashchange', syncLanguageLinks);

function fitBrandWordmark() {
  const chineseWidth = chineseBrand.getBoundingClientRect().width;
  const englishWidth = englishBrand.getBoundingClientRect().width;
  if (chineseWidth > 0 && englishWidth > 0 && Math.abs(chineseWidth - englishWidth) > .1) {
    const fontSize = parseFloat(getComputedStyle(englishBrand).fontSize);
    englishBrand.style.fontSize = `${fontSize * chineseWidth / englishWidth}px`;
  }
}

fitBrandWordmark();
document.fonts.ready.then(fitBrandWordmark);
new ResizeObserver(fitBrandWordmark).observe(chineseBrand);

function setMobileNavigation(open) {
  navToggle.setAttribute('aria-expanded', String(open));
  if (!open) disclosures.forEach(disclosure => { disclosure.open = false; });
}

navToggle.hidden = false;
navToggle.addEventListener('click', () => {
  setMobileNavigation(navToggle.getAttribute('aria-expanded') === 'false');
});

document.addEventListener('click', event => {
  for (const disclosure of disclosures) {
    if (!disclosure.contains(event.target)) disclosure.open = false;
  }
  if (!navigation.contains(event.target) && !navToggle.contains(event.target)) {
    setMobileNavigation(false);
  } else if (compactLayout.matches && event.target.closest('a[href]')) {
    setMobileNavigation(false);
  }
});

navToggle.parentElement.addEventListener('keydown', event => {
  if (event.key !== 'Escape') return;
  const expanded = disclosures.find(disclosure => disclosure.open);
  if (expanded) {
    event.preventDefault();
    expanded.open = false;
    expanded.querySelector('summary').focus();
  } else if (compactLayout.matches && navToggle.getAttribute('aria-expanded') === 'true') {
    event.preventDefault();
    setMobileNavigation(false);
    navToggle.focus();
  }
});

compactLayout.addEventListener('change', () => {
  const restoreFocus = compactLayout.matches && navigation.contains(document.activeElement);
  setMobileNavigation(false);
  if (restoreFocus) navToggle.focus();
});
