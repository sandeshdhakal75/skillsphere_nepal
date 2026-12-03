document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('[data-admin-list]').forEach(root => {
    const list = root.querySelector('[data-admin-list-items]');
    if (!list) return;

    const search = root.querySelector('[data-admin-list-search]');
    const filters = [...root.querySelectorAll('[data-admin-list-filter]')];
    const items = [...list.querySelectorAll('[data-admin-list-item]')];
    const count = root.querySelector('[data-admin-list-count]');
    const empty = root.querySelector('[data-admin-list-empty]');

    const update = () => {
      const query = search ? search.value.trim().toLocaleLowerCase() : '';
      let visibleCount = 0;
      items.forEach(item => {
        const searchableText = (item.dataset.search || item.textContent).toLocaleLowerCase();
        const matchesSearch = !query || searchableText.includes(query);
        const matchesFilters = filters.every(filter => {
          const value = filter.value;
          return !value || item.dataset[filter.dataset.adminListFilter] === value;
        });
        const visible = matchesSearch && matchesFilters;
        item.hidden = !visible;
        if (visible) visibleCount++;
      });
      if (count) count.textContent = items.length ? `${visibleCount} ${visibleCount === 1 ? 'result' : 'results'}` : '';
      if (empty) empty.hidden = items.length === 0 || visibleCount > 0;
    };

    if (search) search.addEventListener('input', update);
    filters.forEach(filter => filter.addEventListener('change', update));
    update();
  });

  const openEditorForHash = () => {
    const targetId = window.location.hash.slice(1);
    if (!targetId) return;
    document.querySelectorAll('details[data-admin-editor]').forEach(editor => {
      if (editor.id === targetId) editor.open = true;
    });
  };
  openEditorForHash();
  window.addEventListener('hashchange', openEditorForHash);

  const roleEditors = [...document.querySelectorAll('.role-editor')];
  if (roleEditors.length) {
    const toolbar = document.createElement('div');
    toolbar.className = 'admin-list-toolbar role-search-toolbar';
    const label = document.createElement('label');
    label.textContent = 'Search roles';
    const input = document.createElement('input');
    input.type = 'search';
    input.placeholder = 'Role name, identifier or permission';
    label.appendChild(input);
    const count = document.createElement('span');
    count.setAttribute('aria-live', 'polite');
    toolbar.append(label, count);
    roleEditors[0].parentElement.insertBefore(toolbar, roleEditors[0]);

    input.addEventListener('input', () => {
      const query = input.value.trim().toLocaleLowerCase();
      let visibleCount = 0;
      roleEditors.forEach(role => {
        const visible = role.textContent.toLocaleLowerCase().includes(query);
        role.hidden = !visible;
        if (visible) visibleCount++;
      });
      count.textContent = `${visibleCount} ${visibleCount === 1 ? 'role' : 'roles'}`;
    });
    count.textContent = `${roleEditors.length} ${roleEditors.length === 1 ? 'role' : 'roles'}`;
  }
});
