/* ============================================================
   Локальный предпросмотр фото до создания сущности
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

const validate = (file) => {
  if (!ALLOWED_TYPES.includes(file.type)) {
    return 'Можно загрузить только JPEG, PNG или WebP.';
  }

  if (file.size > MAX_BYTES) {
    return 'Файл больше 10 МБ.';
  }

  return null;
};

const initCreateMedia = (root) => {
  if (root.dataset.mediaCreateBound === '1') return;
  root.dataset.mediaCreateBound = '1';

  const input = root.querySelector('input[type="file"]');
  const drop = root.querySelector('[data-media-create-drop]');
  const preview = root.querySelector('[data-media-create-preview]');
  const max = Number(root.dataset.max || 10);

  if (!input || !drop || !preview) return;

  const multiple = input.multiple;
  const urls = [];

  const revokeUrls = () => {
    urls.forEach((url) => URL.revokeObjectURL(url));
    urls.length = 0;
  };

  const getFiles = () => Array.from(input.files || []);

  const setFiles = (files) => {
    const selected = files
      .filter((file) => {
        const error = validate(file);

        if (error) {
          toast(`${file.name}: ${error}`, 'error');
          return false;
        }

        return true;
      })
      .slice(0, multiple ? max : 1);

    if (!multiple && files.length > 1) {
      toast('Для этого поля можно выбрать только одно изображение.', 'error');
    }

    const transfer = new DataTransfer();
    selected.forEach((file) => transfer.items.add(file));
    input.files = transfer.files;

    render();
  };

  const render = () => {
    revokeUrls();
    preview.innerHTML = '';

    getFiles().forEach((file, index) => {
      const card = document.createElement('div');
      card.className = 'media-create-card';

      const image = document.createElement('img');
      const url = URL.createObjectURL(file);
      urls.push(url);
      image.src = url;
      image.alt = file.name;
      card.appendChild(image);

      const remove = document.createElement('button');
      remove.type = 'button';
      remove.innerHTML = '<i class="bi bi-x-lg"></i>';
      remove.title = 'Убрать файл';
      remove.addEventListener('click', () => {
        const remaining = getFiles();
        remaining.splice(index, 1);
        setFiles(remaining);
      });
      card.appendChild(remove);

      preview.appendChild(card);
    });
  };

  input.addEventListener('change', () => {
    setFiles(getFiles());
  });

  ['dragenter', 'dragover'].forEach((eventName) => {
    drop.addEventListener(eventName, (event) => {
      event.preventDefault();
      drop.classList.add('is-dragover');
    });
  });

  ['dragleave', 'drop'].forEach((eventName) => {
    drop.addEventListener(eventName, (event) => {
      event.preventDefault();
      drop.classList.remove('is-dragover');
    });
  });

  drop.addEventListener('drop', (event) => {
    if (event.dataTransfer?.files) {
      setFiles(Array.from(event.dataTransfer.files));
    }
  });
};

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-media-create]').forEach(initCreateMedia);
});
