(() => {
  const list = document.getElementById('user-list');
  const createForm = document.getElementById('user-form');
  const editPanel = document.getElementById('edit-user-panel');
  const editForm = document.getElementById('edit-user-form');
  const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (c) => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));

  async function refresh() {
    try {
      const users = await apiGet('../api/users.php');
      list.innerHTML = `<div class="overflow-x-auto"><table class="data-table"><thead><tr><th>Username</th><th>Role</th><th>Active</th><th>Actions</th></tr></thead><tbody>${users.map((user) => `<tr><td>${escapeHtml(user.username)}</td><td>${escapeHtml(user.role)}</td><td>${user.is_active ? 'Yes' : 'No'}</td><td class="flex gap-2"><button class="button button-muted" data-edit-user="${Number(user.id)}">Edit</button><button class="button button-muted" data-user-status="${Number(user.id)}" data-active="${user.is_active ? 1 : 0}">${user.is_active ? 'Deactivate' : 'Activate'}</button></td></tr>`).join('')}</tbody></table></div>`;

      list.querySelectorAll('[data-edit-user]').forEach((button) => button.addEventListener('click', () => {
        const user = users.find((item) => Number(item.id) === Number(button.dataset.editUser));
        if (!user) return;
        editForm.elements.id.value = user.id;
        editForm.elements.username.value = user.username;
        editForm.elements.role.value = user.role;
        editForm.elements.password.value = '';
        editPanel.hidden = false;
        editForm.elements.username.focus();
      }));

      list.querySelectorAll('[data-user-status]').forEach((button) => button.addEventListener('click', async () => {
        try {
          await apiPost('../api/users.php', {
            action: 'set_active',
            id: Number(button.dataset.userStatus),
            is_active: button.dataset.active !== '1'
          });
          showToast('User status updated');
          await refresh();
        } catch (error) { showToast(error.message, true); }
      }));
    } catch (error) { showToast(error.message, true); }
  }

  createForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(createForm));
    try {
      await apiPost('../api/users.php', values);
      createForm.reset();
      showToast('User created');
      await refresh();
    } catch (error) { showToast(error.message, true); }
  });

  editForm.addEventListener('submit', async (event) => {
    event.preventDefault();
    const values = Object.fromEntries(new FormData(editForm));
    values.action = 'update';
    try {
      await apiPost('../api/users.php', values);
      editForm.reset();
      editPanel.hidden = true;
      showToast('User credentials updated');
      await refresh();
    } catch (error) { showToast(error.message, true); }
  });

  document.getElementById('cancel-edit').addEventListener('click', () => {
    editForm.reset();
    editPanel.hidden = true;
  });

  refresh();
})();
