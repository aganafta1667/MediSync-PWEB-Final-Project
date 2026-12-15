(() => {
  'use strict';

  const NAMA_HARI = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
  const SKIP_TRIM_TYPES = new Set(['password', 'hidden', 'checkbox', 'radio', 'file', 'date', 'time', 'number']);

  const init = () => {
    document.querySelectorAll('form').forEach(form => {
      const isNeedsValidation = form.classList.contains('needs-validation');
      const requiredTextFields = isNeedsValidation
        ? Array.from(form.querySelectorAll('input[required], textarea[required]')).filter(el => {
            if (el.tagName === 'TEXTAREA') return true;
            return !SKIP_TRIM_TYPES.has((el.type || 'text').toLowerCase());
          })
        : [];

      const validateNoWhitespaceOnly = el => {
        if (el.value !== '' && el.value.trim() === '') {
          el.setCustomValidity('Field ini tidak boleh hanya berisi spasi.');
        } else {
          el.setCustomValidity('');
        }
      };

      requiredTextFields.forEach(el => {
        el.addEventListener('input', () => {
          el.setCustomValidity('');
          if (el.value !== '' && el.value.trim() === '') {
            el.setCustomValidity('Field ini tidak boleh hanya berisi spasi.');
          }
        });
      });

      const passwordPairs = [];
      [
        ['password', 'konfirmasi'],
        ['new_password', 'confirm_password'],
      ].forEach(([mainName, confirmName]) => {
        const pw = form.querySelector(`[name="${mainName}"]`);
        const pc = form.querySelector(`[name="${confirmName}"]`);
        if (pw && pc) {
          const fb = pc.parentElement ? pc.parentElement.querySelector('.invalid-feedback') : null;
          const defaultFb = fb ? fb.textContent : '';
          const syncMatch = () => {
            if (pc.value !== '' && pw.value !== pc.value) {
              pc.setCustomValidity('Konfirmasi password tidak cocok.');
              if (fb) fb.textContent = 'Konfirmasi password tidak cocok.';
            } else {
              pc.setCustomValidity('');
              if (fb && defaultFb) fb.textContent = defaultFb;
            }
          };
          pw.addEventListener('input', syncMatch);
          pc.addEventListener('input', syncMatch);
          passwordPairs.push(syncMatch);
        }
      });

      const jamMulai = form.querySelector('[name="jam_mulai"]');
      const jamSelesai = form.querySelector('[name="jam_selesai"]');
      const syncJam = () => {
        if (!jamMulai || !jamSelesai) return;
        if (jamMulai.value && jamSelesai.value && jamSelesai.value <= jamMulai.value) {
          jamSelesai.setCustomValidity('Jam selesai harus lebih akhir dari jam mulai.');
        } else {
          jamSelesai.setCustomValidity('');
        }
      };
      if (jamMulai && jamSelesai) {
        jamMulai.addEventListener('input', syncJam);
        jamMulai.addEventListener('change', syncJam);
        jamSelesai.addEventListener('input', syncJam);
        jamSelesai.addEventListener('change', syncJam);
      }

      const jadwalSelect = form.querySelector('select[name="jadwal_id"]');
      const tanggalInput = form.querySelector('input[name="tanggal"]');
      const syncVisitDate = () => {
        if (!jadwalSelect || !tanggalInput) return;
        let msg = '';
        if (jadwalSelect.value && tanggalInput.value) {
          const opt = jadwalSelect.selectedOptions && jadwalSelect.selectedOptions[0];
          const hari = opt && opt.dataset ? opt.dataset.hari : '';
          const dipilih = NAMA_HARI[new Date(tanggalInput.value + 'T00:00:00').getDay()];
          if (hari && dipilih && hari !== dipilih) {
            msg = 'Tanggal harus jatuh pada hari ' + hari + '.';
          }
        }
        tanggalInput.setCustomValidity(msg);
        const fb = tanggalInput.parentElement ? tanggalInput.parentElement.querySelector('.invalid-feedback') : null;
        if (fb) fb.textContent = msg || 'Tanggal wajib diisi.';
      };
      if (jadwalSelect && tanggalInput) {
        jadwalSelect.addEventListener('change', syncVisitDate);
        tanggalInput.addEventListener('input', syncVisitDate);
        tanggalInput.addEventListener('change', syncVisitDate);
      }

      form.addEventListener('submit', e => {
        if (form.dataset.submitting === '1') {
          e.preventDefault();
          e.stopPropagation();
          return;
        }

        if (isNeedsValidation) {
          requiredTextFields.forEach(validateNoWhitespaceOnly);
          passwordPairs.forEach(fn => fn());
          syncJam();
          syncVisitDate();

          if (!form.checkValidity()) {
            e.preventDefault();
            e.stopPropagation();
            form.classList.add('was-validated');
            return;
          }
          form.classList.add('was-validated');
        }

        if (form.hasAttribute('data-confirm')) {
          const confirmMsg = form.dataset.confirm || 'Lanjutkan aksi ini?';
          if (!window.confirm(confirmMsg)) {
            e.preventDefault();
            e.stopPropagation();
            return;
          }
        }

        if ((form.getAttribute('method') || 'get').toUpperCase() === 'POST') {
          form.dataset.submitting = '1';
        }
      });
    });

    document.querySelectorAll('select[data-autosubmit]').forEach(select => {
      select.addEventListener('change', () => {
        const targetForm = select.form;
        if (!targetForm) return;
        if ((targetForm.getAttribute('method') || 'get').toUpperCase() === 'POST') {
          if (targetForm.dataset.submitting === '1') return;
          targetForm.dataset.submitting = '1';
        }
        targetForm.submit();
      });
    });
  };

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', init);
  } else {
    init();
  }

  window.addEventListener('pageshow', () => {
    document.querySelectorAll('form[data-submitting]').forEach(form => {
      delete form.dataset.submitting;
    });
  });
})();
