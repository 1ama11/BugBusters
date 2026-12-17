/**
 * bug-details.js — UX for the bug details page, ported from Phase I js/bug-details.js.
 * The page already works without it (plain forms); every rule is checked again in PHP.
 *   - status buttons open a confirmation dialog with old/new status and a note (FR-6.2, FR-6.3)
 *   - files: drag & drop, paste a screenshot with Ctrl + V, "browse" (FR-4.3); screenshots over
 *     1600 px are scaled down (FR-4.6); too-large files are skipped with a warning (FR-4.5)
 *   - image preview with a Download button (FR-4.7)
 *   - Ctrl + Enter posts a comment (FR-7.4); "Copy link"
 */
import { openModal, showToast } from './ui.js';

const IMAGE_MAX_SIDE = 1600;
const RESIZABLE_IMAGES = ['image/png', 'image/jpeg', 'image/webp', 'image/bmp'];

/* ===================== Status dialog ===================== */

const statusButtons = document.getElementById('status-buttons');
const statusModal = document.getElementById('status-modal');
if (statusButtons && statusModal) {
  const form = document.getElementById('status-form');
  const note = document.getElementById('status-note');
  const noteLabel = document.getElementById('status-note-label');
  const noteError = document.getElementById('status-note-error');
  const badges = document.getElementById('status-badges').content;

  statusButtons.addEventListener('click', (event) => {
    const button = event.target.closest('[data-status]');
    if (!button) return;
    event.preventDefault();
    const required = button.dataset.noteRequired === '1';
    form.elements.status.value = button.dataset.status;
    form.dataset.noteRequired = required ? '1' : '0';
    document.getElementById('status-modal-title').textContent = button.dataset.label;
    document.getElementById('status-submit').textContent = button.dataset.label;
    document.getElementById('status-preview-new').innerHTML =
      badges.querySelector(`[data-for="${CSS.escape(button.dataset.status)}"]`)?.innerHTML || '';
    noteLabel.textContent = required ? 'Reason (required)' : 'Note (optional)';
    note.placeholder = button.dataset.placeholder;
    note.required = required;
    note.removeAttribute('aria-invalid');
    noteError.textContent = '';
    openModal(statusModal);
    note.focus();
  });

  form.addEventListener('submit', (event) => {
    if (form.dataset.noteRequired === '1' && !note.value.trim()) {
      event.preventDefault();
      noteError.textContent = 'Please explain why the bug is being reopened.';
      note.setAttribute('aria-invalid', 'true');
      note.focus();
    }
  });
}

/* ===================== Attachments ===================== */

const attachForm = document.getElementById('attach-form');
if (attachForm) {
  const input = document.getElementById('attach-input');
  const dropzone = document.getElementById('dropzone');
  const card = document.getElementById('attachments');
  const maxMb = Number(input.dataset.maxMb) || 5;

  /** Scale a big screenshot down (longest side 1600 px). Keeps the original if that is smaller. */
  const shrinkImage = (file) => new Promise((resolve) => {
    if (!RESIZABLE_IMAGES.includes(file.type)) return resolve(file);
    const img = new Image();
    const url = URL.createObjectURL(file);
    img.onload = () => {
      URL.revokeObjectURL(url);
      const scale = Math.min(1, IMAGE_MAX_SIDE / Math.max(img.width, img.height));
      if (scale === 1) return resolve(file);
      const canvas = document.createElement('canvas');
      canvas.width = Math.round(img.width * scale);
      canvas.height = Math.round(img.height * scale);
      canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
      canvas.toBlob((blob) => {
        if (!blob || blob.size >= file.size) return resolve(file);
        resolve(new File([blob], file.name.replace(/\.[^.]+$/, '') + '.webp', { type: 'image/webp' }));
      }, 'image/webp', 0.85);
    };
    img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
    img.src = url;
  });

  /** Put the files into the form's input and submit it (a normal multipart POST). */
  async function upload(fileList) {
    const files = await Promise.all([...fileList].map(shrinkImage));
    const accepted = files.filter((file) => {
      if (file.size <= maxMb * 1024 * 1024) return true;
      showToast(`${file.name} is larger than ${maxMb} MB and was skipped.`, 'warning');
      return false;
    });
    if (!accepted.length) { input.value = ''; return; }
    const transfer = new DataTransfer();
    accepted.forEach((file) => transfer.items.add(file));
    input.files = transfer.files;
    dropzone.classList.add('is-busy');
    attachForm.submit();
  }

  input.addEventListener('change', () => { if (input.files.length) upload(input.files); });

  const draggingFiles = (event) => event.dataTransfer?.types.includes('Files');
  ['dragenter', 'dragover'].forEach((type) => card.addEventListener(type, (event) => {
    if (!draggingFiles(event)) return;
    event.preventDefault();
    card.classList.add('is-dragover');
  }));
  card.addEventListener('dragleave', (event) => {
    if (!card.contains(event.relatedTarget)) card.classList.remove('is-dragover');
  });
  card.addEventListener('drop', (event) => {
    card.classList.remove('is-dragover');
    if (!draggingFiles(event)) return;
    event.preventDefault();
    upload(event.dataTransfer.files);
  });
  // A file dropped next to the card would otherwise make the browser leave the page
  ['dragover', 'drop'].forEach((type) => window.addEventListener(type, (event) => {
    if (draggingFiles(event)) event.preventDefault();
  }));

  // Paste a screenshot (e.g. after Win + Shift + S) straight onto the page
  document.addEventListener('paste', (event) => {
    const files = [...(event.clipboardData?.files || [])];
    if (!files.length || event.target.closest?.('textarea, input')) return;
    event.preventDefault();
    const stamp = new Date().toISOString().slice(0, 19).replace(/[-:]/g, '').replace('T', '-');
    upload(files.map((file) => (file.name && file.name !== 'image.png'
      ? file
      : new File([file], `screenshot-${stamp}.${file.type.split('/')[1] || 'png'}`, { type: file.type }))));
  });
}

/* ===================== Image preview ===================== */

const previewModal = document.getElementById('preview-modal');
document.addEventListener('click', (event) => {
  const thumb = event.target.closest('[data-preview]');
  if (!thumb || !previewModal) return;
  document.getElementById('preview-title').textContent = thumb.dataset.previewName;
  document.getElementById('preview-meta').textContent = thumb.dataset.previewMeta;
  const img = document.getElementById('preview-img');
  img.src = thumb.dataset.preview;
  img.alt = thumb.dataset.previewName;
  document.getElementById('preview-download').href = `${thumb.dataset.preview}?download=1`;
  openModal(previewModal);
});

/* ===================== Comments and header ===================== */

document.getElementById('comment-text')?.addEventListener('keydown', (event) => {
  if (event.key === 'Enter' && (event.ctrlKey || event.metaKey)) {
    event.preventDefault();
    event.target.form.requestSubmit();
  }
});

document.querySelector('[data-copy-link]')?.addEventListener('click', async () => {
  try {
    await navigator.clipboard.writeText(window.location.href.split('#')[0]);
    showToast('Link copied to the clipboard.', 'success');
  } catch {
    showToast('Could not copy the link. Copy it from the address bar instead.', 'warning');
  }
});
