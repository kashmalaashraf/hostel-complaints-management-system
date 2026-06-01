/* ============================================================
   HCMS - Form Validation & Enhancement JS
   ============================================================ */

document.addEventListener('DOMContentLoaded', () => {

  // ── Category grid selector ────────────────────────────────
  document.querySelectorAll('.category-option').forEach(opt => {
    opt.addEventListener('click', () => {
      const groupName = opt.querySelector('input').name;
      document.querySelectorAll(`.category-option input[name="${groupName}"]`).forEach(r => {
        r.closest('.category-option').classList.remove('selected');
      });
      opt.classList.add('selected');
      opt.querySelector('input').checked = true;
    });
  });

  // ── Priority selector ─────────────────────────────────────
  document.querySelectorAll('.priority-option').forEach(opt => {
    opt.addEventListener('click', () => {
      document.querySelectorAll('.priority-option').forEach(p => p.classList.remove('selected'));
      opt.classList.add('selected');
      opt.querySelector('input').checked = true;
    });
  });

  // ── Image upload preview ──────────────────────────────────
  const imageInput = document.getElementById('complaint-image');
  const previewEl = document.getElementById('image-preview');
  const uploadArea = document.querySelector('.upload-area');

  if (imageInput && previewEl) {
    imageInput.addEventListener('change', () => {
      const file = imageInput.files[0];
      if (file && file.type.startsWith('image/')) {
        const reader = new FileReader();
        reader.onload = (e) => {
          previewEl.src = e.target.result;
          previewEl.classList.add('show');
          if (uploadArea) {
            uploadArea.querySelector('.upload-icon').innerHTML = '<i class="fas fa-check-circle" style="color:var(--success)"></i>';
            uploadArea.querySelector('p').textContent = file.name;
          }
        };
        reader.readAsDataURL(file);
      }
    });
  }

  // Drag & Drop
  if (uploadArea) {
    uploadArea.addEventListener('dragover', e => { e.preventDefault(); uploadArea.classList.add('dragover'); });
    uploadArea.addEventListener('dragleave', () => uploadArea.classList.remove('dragover'));
    uploadArea.addEventListener('drop', e => {
      e.preventDefault();
      uploadArea.classList.remove('dragover');
      const dt = e.dataTransfer;
      if (dt.files.length && imageInput) {
        imageInput.files = dt.files;
        imageInput.dispatchEvent(new Event('change'));
      }
    });
  }

  // ── Complaint form validation ─────────────────────────────
  const complaintForm = document.getElementById('complaint-form');
  if (complaintForm) {
    complaintForm.addEventListener('submit', (e) => {
      let valid = true;
      const errors = [];

      const title = document.getElementById('complaint-title');
      const desc = document.getElementById('complaint-description');
      const categoryChecked = complaintForm.querySelector('input[name="category_id"]:checked');
      const priorityChecked = complaintForm.querySelector('input[name="priority"]:checked');

      if (!title || title.value.trim().length < 5) {
        valid = false; errors.push('Title must be at least 5 characters');
        if (title) title.classList.add('error');
      } else if (title) title.classList.remove('error');

     if (desc) {
    desc.classList.remove('error');
         }
      if (!categoryChecked) {
        valid = false; errors.push('Please select a complaint category');
      }

      if (!priorityChecked) {
        valid = false; errors.push('Please select a priority level');
      }

      if (!valid) {
        e.preventDefault();
        const errDiv = document.getElementById('form-errors');
        if (errDiv) {
          errDiv.innerHTML = errors.map(err => `<div class="alert alert-error"><i class="fas fa-exclamation-circle"></i>${err}</div>`).join('');
        }
        window.scrollTo({ top: 0, behavior: 'smooth' });
      }
    });
  }

  // ── Auth form enhancement ─────────────────────────────────
  const loginForm = document.getElementById('login-form');

  // Password visibility toggle
  document.querySelectorAll('.toggle-password').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.target || 'password');
      if (!input) return;
      const isText = input.type === 'text';
      input.type = isText ? 'password' : 'text';
      btn.classList.toggle('fa-eye', isText);
      btn.classList.toggle('fa-eye-slash', !isText);
    });
  });

  // ── Character counter for textarea ───────────────────────
  document.querySelectorAll('textarea[data-max-chars]').forEach(ta => {
    const max = parseInt(ta.dataset.maxChars);
    const counter = document.createElement('small');
    counter.className = 'form-hint char-counter';
    ta.parentNode.insertBefore(counter, ta.nextSibling);
    const update = () => {
      const remaining = max - ta.value.length;
      counter.textContent = `${ta.value.length} / ${max} characters`;
      counter.style.color = remaining < 20 ? 'var(--warning)' : 'var(--text-dim)';
    };
    ta.addEventListener('input', update);
    update();
  });

});
