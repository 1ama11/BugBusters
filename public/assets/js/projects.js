/**
 * projects.js — project form UX (Table 8, FR-3.6). Rules are checked again in ProjectController.
 *   - key is upper-cased and limited to letters/digits
 *   - for a new project, the key is suggested from the name (Customer Portal -> CP)
 *   - marking a project Completed while bugs are open asks for confirmation
 */
import { confirmDialog } from './ui.js';

const form = document.getElementById('project-form');
if (form) {
  const name = form.elements.name;
  const key = form.elements.project_key;
  let keyTouched = form.dataset.new !== '1' || key.value !== '';

  key.addEventListener('input', () => { key.value = key.value.toUpperCase().replace(/[^A-Z0-9]/g, ''); });
  key.addEventListener('keydown', () => { keyTouched = true; });
  name.addEventListener('input', () => {
    if (keyTouched) return;
    key.value = name.value.split(/\s+/).filter(Boolean).map((w) => w[0]).join('').toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, 5);
  });

  // FR-3.6: the checkbox is the no-JavaScript fallback; with JS we ask in a dialog instead
  const confirmBox = document.getElementById('confirm-complete');
  const confirmLabel = document.getElementById('confirm-complete-label');
  if (confirmBox && confirmLabel) confirmLabel.hidden = true;

  form.addEventListener('submit', async (event) => {
    const openBugs = Number(form.dataset.openBugs);
    const completing = form.elements.status.value === 'Completed' && form.dataset.originalStatus !== 'Completed';
    if (!confirmBox || !completing || openBugs === 0 || confirmBox.checked) return;
    event.preventDefault();
    const ok = await confirmDialog({
      title: 'Mark project as completed?',
      message: `This project still has ${openBugs} open ${openBugs === 1 ? 'bug' : 'bugs'}. You can still change the status later.`,
      confirmText: 'Mark completed',
    });
    if (ok) { confirmBox.checked = true; form.requestSubmit(); }
  });
}
