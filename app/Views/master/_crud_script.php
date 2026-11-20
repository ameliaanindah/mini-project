<script>
(function () {
  const form   = document.getElementById('crudForm');
  const base   = form.dataset.base;
  const label  = form.dataset.label;
  const title  = document.getElementById('formTitle');
  const cancel = document.getElementById('btnCancel');
  const save   = document.getElementById('btnSave');
  const editId = form.elements['edit_id'];

  function reset() {
    Array.from(form.elements).forEach(el => {
      if (['text', 'number', 'select-one'].includes(el.type)) el.value = '';
    });
    form.action = base;
    editId.value = '';
    title.textContent = 'Tambah ' + label;
    save.textContent = 'Tambah';
    cancel.classList.add('d-none');
  }

  document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
      const row = JSON.parse(btn.dataset.row);
      reset();
      Object.entries(row).forEach(([k, v]) => {
        if (form.elements[k]) form.elements[k].value = v ?? '';
      });
      form.action = base + '/' + row.id + '/update';
      editId.value = row.id;
      title.textContent = 'Edit ' + label;
      save.textContent = 'Simpan perubahan';
      cancel.classList.remove('d-none');
      window.scrollTo({ top: 0, behavior: 'smooth' });
    });
  });

  cancel.addEventListener('click', reset);

  const fresh = document.querySelector('.row-new');
  if (fresh) fresh.scrollIntoView({ block: 'center', behavior: 'smooth' });
})();
</script>