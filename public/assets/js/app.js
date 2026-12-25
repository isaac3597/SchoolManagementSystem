document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.getElementById('menuToggle');
    const sidebar = document.getElementById('sidebar');
    const overlay = document.getElementById('sidebarOverlay');
    const closeMenu = () => {
        sidebar?.classList.remove('open');
        overlay?.classList.remove('show');
    };
    toggle?.addEventListener('click', () => {
        const isOpen = sidebar?.classList.toggle('open') || false;
        overlay?.classList.toggle('show', isOpen);
        toggle?.setAttribute('aria-expanded', String(isOpen));
    });
    const closeWithState = () => {
        closeMenu();
        toggle?.setAttribute('aria-expanded', 'false');
    };
    overlay?.addEventListener('click', closeWithState);
    sidebar?.querySelectorAll('nav a').forEach(link => link.addEventListener('click', closeWithState));

    // Keep long pages easy to navigate without changing their content.
    const backToTop = document.createElement('button');
    backToTop.type = 'button';
    backToTop.className = 'back-to-top';
    backToTop.setAttribute('aria-label', 'Back to top');
    backToTop.title = 'Back to top';
    backToTop.textContent = '↑';
    document.body.appendChild(backToTop);
    const updateBackToTop = () => backToTop.classList.toggle('visible', window.scrollY > 420);
    window.addEventListener('scroll', updateBackToTop, { passive: true });
    updateBackToTop();
    backToTop.addEventListener('click', () => window.scrollTo({ top: 0, behavior: 'smooth' }));
});


// Persist the user's preferred interface theme on this device.
(() => {
  const key = 'edumanage-theme';
  const apply = theme => document.documentElement.setAttribute('data-theme', theme);
  let saved = 'light';
  try { saved = localStorage.getItem(key) || 'light'; } catch (e) {}
  apply(saved);
  document.addEventListener('DOMContentLoaded', () => {
    const button = document.getElementById('themeToggle');
    if (!button) return;
    button.addEventListener('click', () => {
      const next = document.documentElement.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
      apply(next);
      try { localStorage.setItem(key, next); } catch (e) {}
    });
  });
})();
