const aboutTabs = Array.from(document.querySelectorAll('.about [role="tab"]'));

function activateTab(selected) {
  for (const tab of aboutTabs) {
    const active = tab === selected;
    tab.setAttribute('aria-selected', String(active));
    tab.tabIndex = active ? 0 : -1;
    document.getElementById(tab.getAttribute('aria-controls')).hidden = !active;
  }
}

aboutTabs.forEach((tab, index) => {
  tab.addEventListener('click', () => activateTab(tab));
  tab.addEventListener('keydown', event => {
    const count = aboutTabs.length;
    const next = {
      ArrowRight: (index + 1) % count,
      ArrowLeft: (index + count - 1) % count,
      Home: 0,
      End: count - 1
    }[event.key];
    if (next === undefined) return;
    event.preventDefault();
    activateTab(aboutTabs[next]);
    aboutTabs[next].focus();
  });
});
