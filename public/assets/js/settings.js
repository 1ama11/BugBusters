/**
 * settings.js — Settings page UX (FR-10.1, FR-10.3). Saving happens in SettingsController.
 *   - live preview of the chosen date format
 *   - highlights the section you are looking at in the side menu
 */

function initDatePreview() {
  const select = document.getElementById('pref-date-format');
  const preview = document.getElementById('date-preview');
  if (!select || !preview) return;
  const pad = (n) => String(n).padStart(2, '0');
  const update = () => {
    const d = new Date();
    preview.textContent = {
      dmy: `${pad(d.getDate())}/${pad(d.getMonth() + 1)}/${d.getFullYear()}`,
      iso: `${d.getFullYear()}-${pad(d.getMonth() + 1)}-${pad(d.getDate())}`,
    }[select.value] || d.toLocaleDateString('en-US', { month: 'short', day: 'numeric', year: 'numeric' });
  };
  select.addEventListener('change', update);
  update();
}

/** Ported from Phase I: the side menu follows the scroll position. */
function highlightNavOnScroll() {
  const links = [...document.querySelectorAll('.settings-nav__link')];
  const sections = links.map((link) => document.querySelector(link.getAttribute('href'))).filter(Boolean);

  const setActive = (id) => links.forEach((link) => {
    const active = link.getAttribute('href') === `#${id}`;
    link.classList.toggle('is-active', active);
    if (active) link.setAttribute('aria-current', 'true');
    else link.removeAttribute('aria-current');
  });

  const observer = new IntersectionObserver((entries) => {
    const visible = entries.filter((e) => e.isIntersecting).sort((a, b) => a.boundingClientRect.top - b.boundingClientRect.top);
    if (visible[0]) setActive(visible[0].target.id);
  }, { rootMargin: '-80px 0px -60% 0px' });
  sections.forEach((section) => observer.observe(section));

  const target = document.getElementById(decodeURIComponent(location.hash.slice(1)));
  setActive(target ? target.id : 'profile');
  target?.scrollIntoView();
}

initDatePreview();
highlightNavOnScroll();
