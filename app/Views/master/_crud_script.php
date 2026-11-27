<script>
(function () {
  const form   = document.getElementById('crudForm');
  
  // Pengaman: Jika form tidak ada (bukan halaman CRUD), hentikan script
  if (!form) return;

  const base   = form.dataset.base;
  const label  = form.dataset.label;
  const title  = document.getElementById('formTitle');
  const cancel = document.getElementById('btnCancel');
  const save   = document.getElementById('btnSave');
  const editId = form.elements['edit_id'];

  function reset() {
    Array.from(form.elements).forEach(el => {
      if (['text', 'number', 'select-one', 'tel', 'email'].includes(el.type)) {
        el.value = '';
      }
    });
    form.action = base;
    if (editId) editId.value = '';
    if (title) title.textContent = 'Tambah ' + label;
    if (save) {
      save.textContent = 'Tambah';
      save.classList.add('w-100');
      save.classList.remove('w-50');
    }
    if (cancel) cancel.classList.add('d-none');
  }

  function scrollToTop() {
    window.scrollTo({ top: 0, behavior: 'smooth' });
    document.documentElement.scrollTop = 0;
    document.body.scrollTop = 0;
    const wrapper = document.querySelector('.main-content') || document.querySelector('.content-wrapper') || document.querySelector('#app');
    if (wrapper) {
      wrapper.scrollTo({ top: 0, behavior: 'smooth' });
    }
  }

  document.querySelectorAll('.btn-edit').forEach(btn => {
    btn.addEventListener('click', () => {
      try {
        const row = JSON.parse(btn.dataset.row);
        reset();
        
        Object.entries(row).forEach(([k, v]) => {
          if (form.elements[k]) form.elements[k].value = v ?? '';
        });
        
        form.action = base + '/' + row.id + '/update';
        if (editId) editId.value = row.id;
        if (title) title.textContent = 'Edit ' + label;
        
        if (save) {
          save.textContent = 'Simpan';
          save.classList.remove('w-100');
          save.classList.add('w-50');
        }
        
        if (cancel) cancel.classList.remove('d-none');
        
        scrollToTop();
      } catch (error) {
        console.error("Gagal memproses data edit:", error);
      }
    });
  });

  if (cancel) {
    cancel.addEventListener('click', function(e) {
        e.preventDefault();
        reset();
    });
  }

  const fresh = document.querySelector('.row-new');
  if (fresh) {
    fresh.scrollIntoView({ block: 'center', behavior: 'smooth' });
  }
})();
</script>

<!-- Validasi No HP Khusus Halaman Supplier/Customer -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const phoneInput = document.getElementById('inputPhone');
    const phoneError = document.getElementById('phoneError');

    if (phoneInput && phoneError) { // Cek dulu elemennya ada atau tidak
      phoneInput.addEventListener('input', function() {
        if (this.value.length > 0 && this.value.length < 10) {
          phoneError.style.display = 'block';
          this.classList.add('is-invalid');
        } else {
          phoneError.style.display = 'none';
          this.classList.remove('is-invalid');
        }
      });
    }
});
</script>

