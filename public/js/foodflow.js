document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-confirm]').forEach((el) => {
    el.addEventListener('submit', (event) => {
      const message = el.getAttribute('data-confirm') || 'Are you sure?';
      if (!window.confirm(message)) {
        event.preventDefault();
      }
    });
  });

  const flash = document.querySelector('.flash');
  if (flash) {
    window.setTimeout(() => {
      flash.style.transition = 'opacity 300ms ease';
      flash.style.opacity = '0';
      window.setTimeout(() => flash.remove(), 320);
    }, 4200);
  }

  const panel = document.querySelector('[data-auth-panel]');
  if (!panel) {
    return;
  }

  const setTab = (tab) => {
    panel.querySelectorAll('[data-auth-tab]').forEach((button) => {
      const active = button.getAttribute('data-auth-tab') === tab;
      button.classList.toggle('is-active', active);
      button.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    panel.querySelectorAll('[data-auth-pane]').forEach((pane) => {
      pane.classList.toggle('is-active', pane.getAttribute('data-auth-pane') === tab);
    });

    document.querySelectorAll('[data-auth-nav]').forEach((link) => {
      link.classList.toggle('is-active', link.getAttribute('data-auth-nav') === tab);
    });

    const url = new URL(window.location.href);
    url.searchParams.set('tab', tab);
    window.history.replaceState({}, '', url);
  };

  panel.querySelectorAll('[data-auth-tab]').forEach((button) => {
    button.addEventListener('click', () => setTab(button.getAttribute('data-auth-tab')));
  });

  document.querySelectorAll('[data-auth-nav]').forEach((link) => {
    link.addEventListener('click', (event) => {
      if (!panel) {
        return;
      }
      event.preventDefault();
      setTab(link.getAttribute('data-auth-nav'));
    });
  });
});
