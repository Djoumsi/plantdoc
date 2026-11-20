// --- Mode icônes seules (accessibilité illettrisme), mémorisé ---
(function () {
  const KEY = 'plantdoc_icons_only';
  const apply = on => {
    document.body.classList.toggle('icons-only', on);
    const btn = document.getElementById('iconsOnlyToggle');
    if (btn) btn.classList.toggle('active', on);
  };
  apply(localStorage.getItem(KEY) === '1');
  const btn = document.getElementById('iconsOnlyToggle');
  if (btn) btn.addEventListener('click', () => {
    const on = !(localStorage.getItem(KEY) === '1');
    localStorage.setItem(KEY, on ? '1' : '0');
    apply(on);
  });
})();
