// ============================================================
// assets/js/admin.js — Admin Panel JavaScript
// ============================================================

'use strict';

const App = (() => {

  // ── CSRF token from meta tag ──────────────────────────────
  const getCsrf = () => document.querySelector('meta[name="csrf-token"]')?.content || '';

  // ── Ajax Helper ───────────────────────────────────────────
  const ajax = async (url, method = 'GET', data = null) => {
    const opts = {
      method,
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
    };
    if (data) {
      if (data instanceof FormData) {
        opts.body = data;
      } else {
        opts.headers['Content-Type'] = 'application/json';
        opts.body = JSON.stringify({ ...data, csrf_token: getCsrf() });
      }
    }
    const resp = await fetch(url, opts);
    if (!resp.ok) throw new Error('HTTP ' + resp.status);
    return resp.json();
  };

  // ── Toast Notifications ───────────────────────────────────
  const toast = (() => {
    let container;
    const init = () => {
      container = document.createElement('div');
      container.id = 'toast-container';
      Object.assign(container.style, {
        position: 'fixed', bottom: '24px', right: '24px',
        display: 'flex', flexDirection: 'column', gap: '10px',
        zIndex: '9999', maxWidth: '360px',
      });
      document.body.appendChild(container);
    };
    const show = (msg, type = 'info', duration = 4000) => {
      if (!container) init();
      const colors = {
        success: { bg: 'rgba(34,197,94,0.12)', border: 'rgba(34,197,94,0.3)', color: '#22c55e' },
        error:   { bg: 'rgba(239,68,68,0.12)', border: 'rgba(239,68,68,0.3)', color: '#ef4444' },
        info:    { bg: 'rgba(56,189,248,0.12)', border: 'rgba(56,189,248,0.3)', color: '#38bdf8' },
        warning: { bg: 'rgba(245,158,11,0.12)', border: 'rgba(245,158,11,0.3)', color: '#f59e0b' },
      };
      const icons = { success: '✓', error: '✕', info: 'ℹ', warning: '⚠' };
      const c = colors[type] || colors.info;
      const el = document.createElement('div');
      Object.assign(el.style, {
        background: c.bg, border: `1px solid ${c.border}`, color: c.color,
        borderRadius: '10px', padding: '12px 16px', fontSize: '0.875rem',
        display: 'flex', alignItems: 'center', gap: '10px',
        boxShadow: '0 4px 20px rgba(0,0,0,0.5)', backdropFilter: 'blur(8px)',
        transform: 'translateX(110%)', transition: 'transform 0.3s ease',
        fontFamily: 'DM Sans, sans-serif', fontWeight: '500',
      });
      el.innerHTML = `<span style="font-size:1.1rem">${icons[type]}</span><span style="flex:1;color:#f0f2f8">${msg}</span>`;
      container.appendChild(el);
      requestAnimationFrame(() => el.style.transform = 'translateX(0)');
      setTimeout(() => {
        el.style.transform = 'translateX(110%)';
        setTimeout(() => el.remove(), 300);
      }, duration);
    };
    return { show };
  })();

  // ── Modal Manager ─────────────────────────────────────────
  const modal = (() => {
    const open = (id) => {
      const el = document.getElementById(id);
      if (el) { el.classList.add('open'); el.querySelector('input, textarea')?.focus(); }
    };
    const close = (id) => {
      const el = document.getElementById(id);
      if (el) el.classList.remove('open');
    };
    const closeAll = () => document.querySelectorAll('.modal-overlay.open').forEach(el => el.classList.remove('open'));

    // Click outside to close
    document.addEventListener('click', e => {
      if (e.target.classList.contains('modal-overlay')) closeAll();
    });
    // Escape key
    document.addEventListener('keydown', e => {
      if (e.key === 'Escape') closeAll();
    });

    return { open, close, closeAll };
  })();

  // ── Confirm Dialog ────────────────────────────────────────
  const confirm = (message, onConfirm) => {
    const overlay = document.getElementById('confirm-modal');
    if (!overlay) return;
    overlay.querySelector('#confirm-message').textContent = message;
    const btn = overlay.querySelector('#confirm-ok-btn');
    btn.onclick = () => { modal.close('confirm-modal'); onConfirm(); };
    modal.open('confirm-modal');
  };

  // ── Folder Actions ────────────────────────────────────────
  const folders = {
    create: async (name, parentId, description) => {
      const fd = new FormData();
      fd.append('action', 'create_folder');
      fd.append('name', name);
      fd.append('parent_id', parentId || '');
      fd.append('description', description || '');
      fd.append('csrf_token', getCsrf());
      const res = await ajax(APP_URL + '/admin/api.php', 'POST', fd);
      return res;
    },
    rename: async (id, name) => {
      const fd = new FormData();
      fd.append('action', 'rename_folder');
      fd.append('id', id);
      fd.append('name', name);
      fd.append('csrf_token', getCsrf());
      return ajax(APP_URL + '/admin/api.php', 'POST', fd);
    },
    delete: async (id) => {
      const fd = new FormData();
      fd.append('action', 'delete_folder');
      fd.append('id', id);
      fd.append('csrf_token', getCsrf());
      return ajax(APP_URL + '/admin/api.php', 'POST', fd);
    },
  };

  // ── File Actions ──────────────────────────────────────────
  const files = {
    delete: async (id) => {
      const fd = new FormData();
      fd.append('action', 'delete_file');
      fd.append('id', id);
      fd.append('csrf_token', getCsrf());
      return ajax(APP_URL + '/admin/api.php', 'POST', fd);
    },
  };

  // ── File Upload Handler ───────────────────────────────────
  const uploader = (() => {
    let queue = [];
    let folderId = null;

    const init = (folderIdVal) => {
      folderId = folderIdVal;
      const zone = document.getElementById('upload-zone');
      const input = document.getElementById('file-input');
      if (!zone || !input) return;

      zone.addEventListener('click', () => input.click());
      input.addEventListener('change', e => addFiles(e.target.files));

      zone.addEventListener('dragover', e => { e.preventDefault(); zone.classList.add('dragover'); });
      zone.addEventListener('dragleave', () => zone.classList.remove('dragover'));
      zone.addEventListener('drop', e => {
        e.preventDefault();
        zone.classList.remove('dragover');
        addFiles(e.dataTransfer.files);
      });
    };

    const addFiles = (fileList) => {
      Array.from(fileList).forEach(f => {
        const item = { file: f, id: Date.now() + Math.random(), status: 'pending' };
        queue.push(item);
        renderItem(item);
      });
      processQueue();
    };

    const renderItem = (item) => {
      const wrap = document.getElementById('upload-queue');
      if (!wrap) return;
      const el = document.createElement('div');
      el.className = 'upload-item';
      el.id = 'upload-item-' + item.id;
      el.innerHTML = `
        <div class="upload-item-name" title="${item.file.name}">${item.file.name}</div>
        <div class="upload-item-size">${formatBytes(item.file.size)}</div>
        <div class="progress-bar-wrap"><div class="progress-bar" id="pb-${item.id}" style="width:0%"></div></div>
        <div class="upload-status pending" id="us-${item.id}">Waiting…</div>
      `;
      wrap.prepend(el);
    };

    const processQueue = async () => {
      const pending = queue.filter(i => i.status === 'pending');
      for (const item of pending) {
        item.status = 'uploading';
        await uploadItem(item);
      }
    };

    const uploadItem = (item) => new Promise(resolve => {
      const fd = new FormData();
      fd.append('action', 'upload_file');
      fd.append('folder_id', folderId);
      fd.append('csrf_token', getCsrf());
      fd.append('files[]', item.file);

      const xhr = new XMLHttpRequest();
      xhr.upload.addEventListener('progress', e => {
        if (e.lengthComputable) {
          const pct = Math.round(e.loaded / e.total * 100);
          const pb = document.getElementById('pb-' + item.id);
          const us = document.getElementById('us-' + item.id);
          if (pb) pb.style.width = pct + '%';
          if (us) us.textContent = pct + '%';
        }
      });

      xhr.addEventListener('load', () => {
        const us = document.getElementById('us-' + item.id);
        try {
          const res = JSON.parse(xhr.responseText);
          if (res.success) {
            if (us) { us.textContent = 'Done ✓'; us.className = 'upload-status success'; }
            item.status = 'done';
            toast.show('Uploaded: ' + item.file.name, 'success');
            setTimeout(() => refreshFileList(), 500);
          } else {
            if (us) { us.textContent = 'Failed'; us.className = 'upload-status error'; }
            item.status = 'error';
            toast.show(res.message || 'Upload failed', 'error');
          }
        } catch {
          if (us) { us.textContent = 'Error'; us.className = 'upload-status error'; }
          item.status = 'error';
        }
        resolve();
      });

      xhr.addEventListener('error', () => {
        const us = document.getElementById('us-' + item.id);
        if (us) { us.textContent = 'Error'; us.className = 'upload-status error'; }
        item.status = 'error';
        resolve();
      });

      xhr.open('POST', APP_URL + '/admin/api.php');
      xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
      xhr.send(fd);
    });

    return { init };
  })();

  // ── Refresh File List ─────────────────────────────────────
  const refreshFileList = async () => {
    const wrap = document.getElementById('files-list-wrap');
    if (!wrap) return;
    const folderId = wrap.dataset.folderId;
    const res = await ajax(APP_URL + `/admin/api.php?action=get_files&folder_id=${folderId}`);
    if (res.success) {
      wrap.innerHTML = res.html;
    }
  };

  // ── Search ────────────────────────────────────────────────
  const initSearch = () => {
    const input = document.getElementById('search-input');
    const dropdown = document.getElementById('search-dropdown');
    if (!input || !dropdown) return;

    let timer;
    input.addEventListener('input', () => {
      clearTimeout(timer);
      const q = input.value.trim();
      if (q.length < 2) { dropdown.classList.remove('open'); return; }
      timer = setTimeout(async () => {
        try {
          const res = await ajax(APP_URL + `/admin/api.php?action=search&q=${encodeURIComponent(q)}`);
          if (res.success) renderSearchResults(res.data, dropdown);
        } catch {}
      }, 300);
    });

    document.addEventListener('click', e => {
      if (!input.contains(e.target) && !dropdown.contains(e.target)) dropdown.classList.remove('open');
    });
  };

  const renderSearchResults = (data, dropdown) => {
    const { folders: foldersArr, files: filesArr } = data;
    if (!foldersArr.length && !filesArr.length) {
      dropdown.innerHTML = '<div style="padding:16px;text-align:center;color:#8892a4;font-size:0.85rem">No results found</div>';
      dropdown.classList.add('open');
      return;
    }
    let html = '';
    foldersArr.forEach(f => {
      html += `<div class="search-result-item" onclick="location.href='${APP_URL}/admin/folder.php?id=${f.id}'">
        <span class="sr-icon">📁</span>
        <div><div class="sr-name">${f.name}</div><div class="sr-sub">Folder</div></div>
      </div>`;
    });
    filesArr.forEach(f => {
      html += `<div class="search-result-item" onclick="location.href='${APP_URL}/admin/folder.php?id=${f.folder_id}'">
        <span class="sr-icon">${fileIconMap[f.file_type] || '📎'}</span>
        <div><div class="sr-name">${f.original_name}</div><div class="sr-sub">in ${f.folder_name}</div></div>
      </div>`;
    });
    dropdown.innerHTML = html;
    dropdown.classList.add('open');
  };

  const fileIconMap = { video: '🎬', image: '🖼️', pdf: '📄', document: '📝', other: '📎' };

  const formatBytes = (bytes) => {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024**2) return (bytes/1024).toFixed(1) + ' KB';
    if (bytes < 1024**3) return (bytes/1024**2).toFixed(1) + ' MB';
    return (bytes/1024**3).toFixed(1) + ' GB';
  };

  // ── Sidebar toggle (mobile) ───────────────────────────────
  const initMobile = () => {
    const toggle = document.getElementById('sidebar-toggle');
    const sidebar = document.querySelector('.sidebar');
    if (toggle && sidebar) {
      toggle.addEventListener('click', () => sidebar.classList.toggle('open'));
      document.addEventListener('click', e => {
        if (sidebar.classList.contains('open') && !sidebar.contains(e.target) && !toggle.contains(e.target)) {
          sidebar.classList.remove('open');
        }
      });
    }
  };

  // ── Public API ────────────────────────────────────────────
  return {
    init: () => {
      initSearch();
      initMobile();
    },
    toast,
    modal,
    confirm,
    folders,
    files,
    uploader,
    refreshFileList,
    formatBytes,
  };

})();

// Make APP_URL available globally (set in each PHP page)
window.APP_URL = window.APP_URL || '';

document.addEventListener('DOMContentLoaded', () => App.init());
