// ============================================================
// assets/js/student.js — Student View JavaScript
// ============================================================

'use strict';

// ── Media Modal ───────────────────────────────────────────────
const MediaModal = (() => {
  let overlay, titleEl, bodyEl;

  const init = () => {
    overlay = document.getElementById('media-modal');
    if (!overlay) return;
    titleEl = overlay.querySelector('#media-modal-title');
    bodyEl  = overlay.querySelector('#media-modal-body');

    overlay.addEventListener('click', e => {
      if (e.target === overlay) close();
    });
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') close();
    });
  };

  const open = (title, contentHtml) => {
    if (!overlay) return;
    titleEl.textContent = title;
    bodyEl.innerHTML = contentHtml;
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  };

  const close = () => {
    if (!overlay) return;
    overlay.classList.remove('open');
    bodyEl.innerHTML = '';
    document.body.style.overflow = '';
  };

  return { init, open, close };
})();

// ── Open file in modal ────────────────────────────────────────
const openFile = (type, url, title, mimeType) => {
  let content = '';
  if (type === 'video') {
    content = `<video controls autoplay style="width:100%;max-height:70vh;background:#000;border-radius:8px">
      <source src="${url}" type="${mimeType}">
      Your browser does not support video.
    </video>`;
  } else if (type === 'image') {
    content = `<img src="${url}" alt="${title}" style="max-width:100%;max-height:80vh;object-fit:contain;margin:auto;display:block;border-radius:8px">`;
  } else if (type === 'pdf') {
    content = `<iframe src="${url}" class="pdf-embed" title="${title}"></iframe>`;
  } else {
    // For documents, trigger download
    window.location.href = url + '&download=1';
    return;
  }
  MediaModal.open(title, content);
};

// ── Search ────────────────────────────────────────────────────
const initSearch = () => {
  const form = document.getElementById('search-form');
  if (!form) return;

  form.addEventListener('submit', e => {
    const input = form.querySelector('input[name="q"]');
    if (!input.value.trim()) e.preventDefault();
  });
};

// ── Loading Skeletons ─────────────────────────────────────────
const showSkeletons = (container, count = 6, type = 'folder') => {
  if (!container) return;
  const html = Array(count).fill(0).map(() => {
    if (type === 'folder') {
      return `<div class="folder-card" style="pointer-events:none">
        <div class="skeleton" style="width:52px;height:52px;border-radius:14px;margin-bottom:16px"></div>
        <div class="skeleton" style="height:18px;width:80%;margin-bottom:8px"></div>
        <div class="skeleton" style="height:14px;width:50%"></div>
      </div>`;
    }
    return `<div class="file-card" style="pointer-events:none">
      <div class="file-card-preview skeleton"></div>
      <div class="file-card-body">
        <div class="skeleton" style="height:16px;margin-bottom:8px"></div>
        <div class="skeleton" style="height:14px;width:60%"></div>
      </div>
    </div>`;
  }).join('');
  container.innerHTML = html;
};

// ── Init ──────────────────────────────────────────────────────
document.addEventListener('DOMContentLoaded', () => {
  MediaModal.init();
  initSearch();
});

window.openFile = openFile;
window.MediaModal = MediaModal;
