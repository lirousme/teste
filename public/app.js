const schemaState = {
  labels: [],
  relationships: [],
  propertyKeys: [],
};

const labels = {
  labels: 'Labels',
  relationships: 'Relationships',
  propertyKeys: 'Property keys',
};

const page = document.querySelector('[data-schema-page]');
const alertBox = document.querySelector('[data-alert]');
const modal = document.querySelector('[data-modal]');
const editForm = document.querySelector('[data-edit-form]');
const deleteButton = document.querySelector('[data-delete-button]');

if (page) {
  document.querySelectorAll('[data-schema-column]').forEach((column) => {
    const type = column.dataset.schemaColumn;
    const form = column.querySelector('[data-create-form]');

    form.addEventListener('submit', async (event) => {
      event.preventDefault();
      const input = form.elements.name;
      await submitSchemaAction(
        { action: 'create', type, name: input.value },
        form.querySelector('button[type="submit"]'),
      );
      input.value = '';
      input.focus();
    });
  });

  document.querySelector('[data-modal-close]').addEventListener('click', closeModal);
  modal.addEventListener('click', (event) => {
    if (event.target === modal) {
      closeModal();
    }
  });

  editForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    await submitSchemaAction(
      {
        action: 'rename',
        type: editForm.elements.type.value,
        oldName: editForm.elements.oldName.value,
        newName: editForm.elements.newName.value,
      },
      editForm.querySelector('button[type="submit"]'),
    );
    closeModal();
  });

  deleteButton.addEventListener('click', async () => {
    const name = editForm.elements.oldName.value;
    const type = editForm.elements.type.value;

    if (!window.confirm(`Excluir "${name}" de ${labels[type]}?`)) {
      return;
    }

    await submitSchemaAction({ action: 'delete', type, name }, deleteButton);
    closeModal();
  });

  loadSchema();
}

async function loadSchema() {
  setAlert('Carregando estrutura atual do banco...', 'info');

  try {
    const response = await fetch('/api/schema');
    const result = await response.json();

    if (!response.ok || !result.ok) {
      throw new Error(result.message || 'Não foi possível carregar a estrutura do banco.');
    }

    updateState(result.data);
    renderSchema();
    hideAlert();
  } catch (error) {
    setAlert(error.message, 'error');
  }
}

async function submitSchemaAction(payload, button) {
  const originalText = button.textContent;
  button.disabled = true;
  button.textContent = 'Aguarde...';
  setAlert('Enviando alteração ao banco...', 'info');

  try {
    const response = await fetch('/api/schema', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload),
    });
    const result = await response.json();

    if (!response.ok || !result.ok) {
      throw new Error(result.message || 'Não foi possível concluir a alteração.');
    }

    updateState(result.data);
    renderSchema();
    setAlert('Alteração confirmada no banco e tela atualizada.', 'success');
  } catch (error) {
    setAlert(error.message, 'error');
    throw error;
  } finally {
    button.disabled = false;
    button.textContent = originalText;
  }
}

function updateState(data) {
  schemaState.labels = data.labels || [];
  schemaState.relationships = data.relationships || [];
  schemaState.propertyKeys = data.propertyKeys || [];
}

function renderSchema() {
  Object.entries(schemaState).forEach(([type, items]) => {
    const column = document.querySelector(`[data-schema-column="${type}"]`);
    const list = column.querySelector('[data-list]');
    const empty = column.querySelector('[data-empty]');
    const count = column.querySelector('[data-count]');

    list.innerHTML = '';
    count.textContent = items.length;
    empty.classList.toggle('hidden', items.length > 0);

    items.forEach((item) => {
      const li = document.createElement('li');
      li.className = 'flex items-center justify-between gap-3 rounded-2xl border border-slate-800 bg-slate-950/80 px-4 py-3 text-sm text-slate-100';

      const name = document.createElement('span');
      name.className = 'min-w-0 truncate';
      name.textContent = item;

      const button = document.createElement('button');
      button.className = 'rounded-xl border border-slate-700 px-2.5 py-1.5 text-slate-400 transition hover:border-cyan-400 hover:text-cyan-200';
      button.type = 'button';
      button.title = `Configurar ${item}`;
      button.setAttribute('aria-label', `Configurar ${item}`);
      button.textContent = '⚙';
      button.addEventListener('click', () => openModal(type, item));

      li.append(name, button);
      list.appendChild(li);
    });
  });
}

function openModal(type, name) {
  editForm.elements.type.value = type;
  editForm.elements.oldName.value = name;
  editForm.elements.newName.value = name;
  document.querySelector('[data-modal-type]').textContent = labels[type];
  modal.classList.remove('hidden');
  modal.classList.add('flex');
  editForm.elements.newName.focus();
  editForm.elements.newName.select();
}

function closeModal() {
  modal.classList.add('hidden');
  modal.classList.remove('flex');
}

function setAlert(message, variant) {
  alertBox.textContent = message;
  alertBox.className = 'rounded-2xl border px-4 py-3 text-sm';

  const variants = {
    info: 'border-cyan-400/30 bg-cyan-400/10 text-cyan-100',
    success: 'border-emerald-400/30 bg-emerald-400/10 text-emerald-100',
    error: 'border-red-400/30 bg-red-400/10 text-red-100',
  };

  alertBox.classList.add(...variants[variant].split(' '));
}

function hideAlert() {
  alertBox.classList.add('hidden');
}
