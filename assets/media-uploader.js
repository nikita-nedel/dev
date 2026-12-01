/* ============================================================
   Media uploader: single image + product gallery
   ============================================================ */

const MAX_BYTES = 10 * 1024 * 1024;
const ALLOWED_TYPES = ['image/jpeg', 'image/png', 'image/webp'];

const toast = (message, type = 'info') => {
  if (typeof window.showToast === 'function') {
    window.showToast(message, type);
    return;
  }

  window.alert(message);
};

const validateFile = (file) => {
  if (!file) {
    return 'Выберите файл.';
  }

  if (!ALLOWED_TYPES.includes(file.type)) {
    return 'Можно загрузить только JPEG, PNG или WebP.';
  }

  if (file.size > MAX_BYTES) {
    return 'Файл больше 10 МБ.';
  }

  return null;
};

const uploadFile = (url, csrf, file, onProgress) => new Promise((resolve, reject) => {
  const xhr = new XMLHttpRequest();
  xhr.open('POST', url);
  xhr.responseType = 'json';
  xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

  if (typeof onProgress === 'function') {
    xhr.upload.addEventListener('progress', (event) => {
      if (event.lengthComputable) {
        onProgress(Math.round((event.loaded / event.total) * 100));
      }
    });
  }

  xhr.addEventListener('load', () => {
    const data = xhr.response || {};

    if (xhr.status >= 200 && xhr.status < 300) {
      resolve(data);
      return;
    }

    reject(new Error(data.error || `Не удалось загрузить файл (HTTP ${xhr.status}).`));
  });

  xhr.addEventListener('error', () => reject(new Error('Сеть недоступна. Попробуйте ещё раз.')));
  xhr.addEventListener('abort', () => reject(new Error('Загрузка отменена.')));

  const body = new FormData();
  body.append('image', file);
  body.append('_token', csrf);

  xhr.send(body);
});

const postAction = async (url, csrf) => {
  const response = await fetch(url, {
    method: 'POST',
    headers: {
      'X-Requested-With': 'XMLHttpRequest',
      'Content-Type': 'application/x-www-form-urlencoded',
    },
    body: new URLSearchParams({ _token: csrf }),
  });

  let data = {};

  try {
    data = await response.json();
  } catch (error) {
    data = {};
  }

  if (!response.ok) {
    throw new Error(data.error || `Не удалось выполнить действие (HTTP ${response.status}).`);
  }

  return data;
};

const setProgress = (element, percent) => {
  if (!element) return;

  const bar = element.querySelector('span');
  if (bar) bar.style.width = `${percent}%`;
};

const setSinglePreview = (root, url) => {
  const preview = root.querySelector('[data-media-preview]');
  if (!preview) return;

  const progress = preview.querySelector('[data-media-progress]');
  preview.querySelectorAll('img, .media-single__fallback').forEach((node) => node.remove());
  preview.querySelectorAll(':scope > span:not(.media-single__progress)').forEach((node) => node.remove());

  if (url) {
    const image = document.createElement('img');
    image.src = url;
    image.alt = root.dataset.alt || '';
    image.loading = 'lazy';
    preview.insertBefore(image, progress || null);
  } else {
    const fallback = document.createElement('span');
    fallback.className = 'media-single__fallback';
    fallback.textContent = root.dataset.fallback || '?';
    preview.insertBefore(fallback, progress || null);
  }
};

const initSingle = (root) => {
  if (root.dataset.mediaBound === '1') return;
  root.dataset.mediaBound = '1';

  const input = root.querySelector('[data-media-input]');
  const pick = root.querySelector('[data-media-pick]');
  const remove = root.querySelector('[data-media-remove]');
  const progress = root.querySelector('[data-media-progress]');
  const error = root.querySelector('[data-media-error]');
  const uploadUrl = root.dataset.uploadUrl;
  const deleteUrl = root.dataset.deleteUrl;
  const csrf = root.dataset.csrf;

  if (!input || !uploadUrl) return;

  const showError = (message) => {
    if (error) error.textContent = message;
    toast(message, 'error');
  };

  const upload = async (file) => {
    const validation = validateFile(file);

    if (validation) {
      showError(validation);
      return;
    }

    if (error) error.textContent = '';
    root.classList.add('is-uploading');
    if (progress) progress.hidden = false;
    setProgress(progress, 0);

    try {
      const data = await uploadFile(uploadUrl, csrf, file, (percent) => setProgress(progress, percent));

      if (!data.url) {
        throw new Error('Сервер не вернул URL изображения.');
      }

      setSinglePreview(root, data.url);

      if (remove) remove.hidden = false;

      toast('Изображение обновлено.', 'success');
    } catch (exception) {
      showError(exception.message);
    } finally {
      root.classList.remove('is-uploading');
      if (progress) progress.hidden = true;
      input.value = '';
    }
  };

  if (pick) {
    pick.addEventListener('click', () => input.click());
  }

  input.addEventListener('change', () => {
    if (input.files && input.files[0]) upload(input.files[0]);
  });

  ['dragenter', 'dragover'].forEach((eventName) => {
    root.addEventListener(eventName, (event) => {
      event.preventDefault();
      root.classList.add('is-dragover');
    });
  });

  ['dragleave', 'drop'].forEach((eventName) => {
    root.addEventListener(eventName, (event) => {
      event.preventDefault();
      root.classList.remove('is-dragover');
    });
  });

  root.addEventListener('drop', (event) => {
    const file = event.dataTransfer?.files?.[0];

    if (file) upload(file);
  });

  if (remove && deleteUrl) {
    remove.addEventListener('click', async () => {
      if (!window.confirm('Удалить изображение?')) return;

      remove.disabled = true;

      try {
        await postAction(deleteUrl, csrf);
        setSinglePreview(root, null);
        remove.hidden = true;
        if (error) error.textContent = '';
        toast('Изображение удалено.', 'success');
      } catch (exception) {
        showError(exception.message);
      } finally {
        remove.disabled = false;
      }
    });
  }
};

const updateGalleryCount = (root) => {
  const cards = Array.from(root.querySelectorAll('[data-media-card]'));
  const counter = root.querySelector('[data-media-count]');
  const add = root.querySelector('[data-media-drop]');
  const max = Number(root.dataset.maxImages || 10);

  if (counter) counter.textContent = String(cards.length);

  if (add) {
    add.classList.toggle('is-disabled', cards.length >= max || root.dataset.orderDirty === '1');
  }

  const grid = root.querySelector('[data-media-grid]');
  if (grid) grid.classList.toggle('media-gallery__grid--empty', cards.length === 0);

  cards.forEach((card, index) => {
    const badge = card.querySelector('[data-media-index]');

    if (badge) badge.textContent = String(index + 1);

    card.querySelector('.media-card__cover')?.remove();
  });

  if (cards[0]) {
    const cover = document.createElement('span');
    cover.className = 'media-card__cover';
    cover.textContent = 'Обложка';
    cards[0].appendChild(cover);
  }
};

const bindGalleryCard = (root, card, onChange) => {
  const remove = card.querySelector('[data-media-remove]');

  if (!remove) return;

  remove.addEventListener('click', async () => {
    if (root.dataset.orderDirty === '1') {
      toast('Сначала сохраните порядок фото или отмените изменения.', 'error');
      return;
    }

    if (!window.confirm('Удалить фотографию?')) return;

    remove.disabled = true;

    try {
      await postAction(remove.dataset.deleteUrl, root.dataset.csrfUpload);
      card.remove();
      onChange();
      toast('Фотография удалена.', 'success');
    } catch (exception) {
      toast(exception.message, 'error');
    } finally {
      remove.disabled = false;
    }
  });
};

const createGalleryCard = (root, data, onChange) => {
  const card = document.createElement('article');
  card.className = 'media-card';
  card.setAttribute('data-media-card', '');
  card.setAttribute('data-image-id', String(data.id || ''));
  card.setAttribute('draggable', 'false');

  const image = document.createElement('img');
  image.src = data.thumb || data.url;
  image.alt = root.dataset.productName || '';
  image.loading = 'lazy';
  image.draggable = false;
  card.appendChild(image);

  const handle = document.createElement('span');
  handle.className = 'media-card__handle';
  handle.setAttribute('data-media-drag', '');
  handle.title = 'Перетащить фото';
  handle.innerHTML = '<i class="bi bi-grip-vertical"></i>';
  card.appendChild(handle);

  const badge = document.createElement('span');
  badge.className = 'media-card__badge';
  badge.setAttribute('data-media-index', '');
  card.appendChild(badge);

  const remove = document.createElement('button');
  remove.type = 'button';
  remove.className = 'media-card__remove';
  remove.setAttribute('data-media-remove', '');
  remove.title = 'Удалить фотографию';
  remove.setAttribute('data-delete-url', data.deleteUrl || '');
  remove.innerHTML = '<i class="bi bi-trash3"></i>';
  card.appendChild(remove);

  const grid = root.querySelector('[data-media-grid]');
  const add = root.querySelector('[data-media-drop]');

  if (grid) {
    grid.insertBefore(card, add || null);
  }

  bindGalleryCard(root, card, onChange);
  bindGalleryDrag(root, card);
  onChange();
};

const bindGalleryDrag = (root, card) => {
  const handle = card.querySelector('[data-media-drag]');

  if (!handle) return;

  handle.addEventListener('mousedown', () => {
    card.draggable = true;
  });

  document.addEventListener('mouseup', () => {
    card.draggable = false;
  });

  card.addEventListener('dragstart', (event) => {
    if (!card.draggable) {
      event.preventDefault();
      return;
    }

    event.dataTransfer.effectAllowed = 'move';
    event.dataTransfer.setData('text/plain', card.dataset.imageId || '');
    card.classList.add('is-dragging');
    root.dataset.draggingId = card.dataset.imageId || '';
  });

  card.addEventListener('dragend', () => {
    card.draggable = false;
    card.classList.remove('is-dragging');
    delete root.dataset.draggingId;
    syncGalleryDirty(root);
  });
};

const syncGalleryDirty = (root) => {
  const baseline = (root.dataset.baseline || '').split(',').filter(Boolean);
  const current = Array.from(root.querySelectorAll('[data-media-card]'))
    .map((card) => card.dataset.imageId || '')
    .filter(Boolean);

  const dirty = baseline.length !== current.length || baseline.some((id, index) => id !== current[index]);

  root.dataset.orderDirty = dirty ? '1' : '0';

  const bar = root.querySelector('[data-media-order-bar]');
  if (bar) bar.hidden = !dirty;

  updateGalleryCount(root);
};

const resetGalleryBaseline = (root) => {
  const ids = Array.from(root.querySelectorAll('[data-media-card]'))
    .map((card) => card.dataset.imageId || '')
    .filter(Boolean);

  root.dataset.baseline = ids.join(',');
  root.dataset.orderDirty = '0';

  const bar = root.querySelector('[data-media-order-bar]');
  if (bar) bar.hidden = true;

  updateGalleryCount(root);
};

const initGallery = (root) => {
  if (root.dataset.mediaBound === '1') return;
  root.dataset.mediaBound = '1';

  const input = root.querySelector('[data-media-input]');
  const add = root.querySelector('[data-media-drop]');
  const grid = root.querySelector('[data-media-grid]');
  const csrf = root.dataset.csrfUpload;
  const csrfReorder = root.dataset.csrfReorder;
  const reorderUrl = root.dataset.reorderUrl;
  const uploadUrl = root.dataset.uploadUrl;
  const max = Number(root.dataset.maxImages || 10);
  const batch = root.querySelector('[data-media-batch-progress]');
  const batchText = root.querySelector('[data-media-batch-text]');
  const batchBar = root.querySelector('[data-media-batch-bar]');
  const saveOrder = root.querySelector('[data-media-order-save]');
  const cancelOrder = root.querySelector('[data-media-order-cancel]');

  if (!input || !add || !grid || !uploadUrl) return;

  const onChange = () => {
    if (root.dataset.orderDirty !== '1') {
      resetGalleryBaseline(root);
    } else {
      updateGalleryCount(root);
    }
  };

  root.querySelectorAll('[data-media-card]').forEach((card) => {
    card.setAttribute('draggable', 'false');
    card.querySelector('img')?.setAttribute('draggable', 'false');
    bindGalleryCard(root, card, onChange);
    bindGalleryDrag(root, card);
  });

  resetGalleryBaseline(root);

  if (saveOrder && reorderUrl) {
    saveOrder.addEventListener('click', async () => {
      if (root.dataset.orderDirty !== '1') return;

      const ids = Array.from(root.querySelectorAll('[data-media-card]'))
        .map((card) => Number(card.dataset.imageId))
        .filter((id) => Number.isInteger(id) && id > 0);

      saveOrder.disabled = true;

      try {
        const response = await fetch(reorderUrl, {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
          },
          body: JSON.stringify({ _token: csrfReorder, ids }),
        });

        const data = await response.json().catch(() => ({}));

        if (!response.ok) {
          throw new Error(data.error || 'Не удалось сохранить порядок.');
        }

        resetGalleryBaseline(root);
        toast('Порядок фотографий сохранён.', 'success');
      } catch (exception) {
        toast(exception.message, 'error');
      } finally {
        saveOrder.disabled = false;
      }
    });
  }

  if (cancelOrder) {
    cancelOrder.addEventListener('click', () => {
      const baseline = (root.dataset.baseline || '').split(',').filter(Boolean);
      const byId = new Map(
        Array.from(root.querySelectorAll('[data-media-card]')).map((card) => [card.dataset.imageId, card]),
      );

      baseline.forEach((id) => {
        const card = byId.get(id);

        if (card) grid.insertBefore(card, add);
      });

      resetGalleryBaseline(root);
      toast('Порядок восстановлен.', 'info');
    });
  }

  grid.addEventListener('dragover', (event) => {
    if (!root.dataset.draggingId) return;

    event.preventDefault();

    const dragging = Array.from(root.querySelectorAll('[data-media-card]'))
      .find((card) => card.dataset.imageId === root.dataset.draggingId);

    if (!dragging) return;

    const target = event.target.closest('[data-media-card]');

    if (!target || target === dragging) {
      const addTile = event.target.closest('[data-media-drop]');

      if (addTile) grid.insertBefore(dragging, addTile);

      return;
    }

    const rect = target.getBoundingClientRect();
    const after = event.clientX > rect.left + rect.width / 2;

    if (after) {
      target.after(dragging);
    } else {
      target.before(dragging);
    }
  });

  grid.addEventListener('drop', (event) => {
    if (!root.dataset.draggingId) return;
    event.preventDefault();
  });

  const uploadFiles = async (files) => {
    if (root.dataset.orderDirty === '1') {
      toast('Сначала сохраните порядок фото или отмените изменения.', 'error');
      return;
    }

    const free = max - root.querySelectorAll('[data-media-card]').length;
    const list = Array.from(files).filter((file) => file instanceof File).slice(0, Math.max(0, free));

    if (free <= 0) {
      toast(`Можно добавить не больше ${max} фотографий.`, 'error');
      return;
    }

    if (list.length === 0) {
      return;
    }

    add.classList.add('is-uploading');
    if (batch) batch.hidden = false;

    let done = 0;

    for (const file of list) {
      const validation = validateFile(file);

      if (validation) {
        toast(validation, 'error');
        continue;
      }

      if (batchText) batchText.textContent = `Загрузка ${done + 1} из ${list.length}: ${file.name}`;
      if (batchBar) batchBar.style.width = '0%';

      try {
        const data = await uploadFile(uploadUrl, csrf, file, (percent) => {
          if (batchBar) batchBar.style.width = `${percent}%`;
        });

        createGalleryCard(root, data, onChange);
        done += 1;
      } catch (exception) {
        toast(`${file.name}: ${exception.message}`, 'error');
      }
    }

    if (batchText) batchText.textContent = done > 0 ? `Готово: ${done} фото` : 'Не удалось загрузить фото';
    if (batchBar) batchBar.style.width = '100%';
    add.classList.remove('is-uploading');
    input.value = '';
    resetGalleryBaseline(root);

    window.setTimeout(() => {
      if (batch) batch.hidden = true;
    }, 1500);
  };

  const openFileDialog = () => {
    if (root.dataset.orderDirty === '1') {
      toast('Сначала сохраните порядок фото или отмените изменения.', 'error');
      return;
    }

    if (root.querySelectorAll('[data-media-card]').length >= max) {
      toast(`Можно добавить не больше ${max} фотографий.`, 'error');
      return;
    }

    input.click();
  };

  add.addEventListener('click', (event) => {
    if (event.target.closest('[data-media-input]')) return;
    openFileDialog();
  });

  add.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') return;
    event.preventDefault();
    openFileDialog();
  });

  input.addEventListener('change', () => {
    if (input.files) uploadFiles(input.files);
  });

  ['dragenter', 'dragover'].forEach((eventName) => {
    add.addEventListener(eventName, (event) => {
      event.preventDefault();
      add.classList.add('is-dragover');
    });
  });

  ['dragleave', 'drop'].forEach((eventName) => {
    add.addEventListener(eventName, (event) => {
      event.preventDefault();
      add.classList.remove('is-dragover');
    });
  });

  add.addEventListener('drop', (event) => {
    if (event.dataTransfer?.files) {
      uploadFiles(event.dataTransfer.files);
    }
  });
};

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-media-single]').forEach(initSingle);
  document.querySelectorAll('[data-media-gallery]').forEach(initGallery);
});
