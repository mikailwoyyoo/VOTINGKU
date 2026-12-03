(function () {
  var storageKey = 'votingku-theme';
  var currentTheme = localStorage.getItem(storageKey) === 'dark' ? 'dark' : 'light';
  document.documentElement.setAttribute('data-theme', currentTheme);

  function applyTheme(theme) {
    currentTheme = theme;
    document.documentElement.setAttribute('data-theme', theme);
    localStorage.setItem(storageKey, theme);
    window.dispatchEvent(new CustomEvent('votingku-theme-change', { detail: { theme: theme } }));

    var button = document.querySelector('.theme-toggle');
    if (!button) return;
    var isDark = theme === 'dark';
    button.setAttribute('aria-pressed', isDark ? 'true' : 'false');
    button.setAttribute('aria-label', isDark ? 'Ganti ke tema terang' : 'Ganti ke tema gelap');
    button.innerHTML = isDark
      ? '<i class="fa-solid fa-sun" aria-hidden="true"></i><span>Mode terang</span>'
      : '<i class="fa-solid fa-moon" aria-hidden="true"></i><span>Mode gelap</span>';
  }

  document.addEventListener('DOMContentLoaded', function () {
    var button = document.createElement('button');
    button.className = 'theme-toggle';
    button.type = 'button';
    button.setAttribute('aria-pressed', currentTheme === 'dark' ? 'true' : 'false');
    var container = document.querySelector('.topbar-actions');
    if (container) button.classList.add('admin-theme-toggle');
    button.addEventListener('click', function () {
      applyTheme(currentTheme === 'dark' ? 'light' : 'dark');
    });
    (container || document.body).appendChild(button);
    applyTheme(currentTheme);
  });
})();
