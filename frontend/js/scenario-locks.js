// scenario-locks.js — Βήμα 4 (escape room): λουκέτα, προσθήκη/αφαίρεση & προεπισκόπηση πόρτας
(() => {
   const list = document.getElementById('locks-list');
   const stage = document.getElementById('door-locks-stage');
   const addBtn = document.getElementById('add-lock-btn');
   const durationInput = document.getElementById('scenario-duration');
   const timerEl = document.getElementById('preview-timer');
   const lockTpl = document.getElementById('padlock-tpl');
   if (!list || !stage) return;

   const MAX_LOCKS = 6;
   const MIN_LOCKS = 1;

   const syncLocks = () => {
     const rows = Array.from(list.querySelectorAll('.lock-row'));
     stage.innerHTML = '';

     rows.forEach((row, idx) => {
       row.dataset.lockIndex = String(idx);
       const badge = row.querySelector('.lock-row__badge');
       if (badge) badge.textContent = String(idx + 1);
       const numEl = row.querySelector('.lock-row__num');
       if (numEl) numEl.textContent = String(idx + 1);

       row.querySelectorAll('label').forEach((lbl) => {
         if (lbl.htmlFor) lbl.htmlFor = lbl.htmlFor.replace(/-\d+$/, '-' + idx);
       });
       row.querySelectorAll('input, select').forEach((el) => {
         if (el.id) el.id = el.id.replace(/-\d+$/, '-' + idx);
         if (el.name) el.name = el.name.replace(/locks\[\d+\]/, 'locks[' + idx + ']');
       });

       const code = row.querySelector('.lock-code-input')?.value.trim() || '—';
       const chip = document.createElement('div');
       chip.className = 'door-lock-chip';
       if (lockTpl?.content) {
         chip.appendChild(lockTpl.content.cloneNode(true));
       } else {
         const fallback = document.createElement('span');
         fallback.textContent = `#${idx + 1}`;
         chip.appendChild(fallback);
       }
       const numChip = document.createElement('span');
       numChip.className = 'door-lock-chip__num';
       numChip.textContent = `#${idx + 1}`;
       const strong = document.createElement('strong');
       strong.textContent = code;
       chip.append(numChip, strong);
       stage.appendChild(chip);
     });

     if (addBtn) {
       addBtn.disabled = rows.length >= MAX_LOCKS;
     }

     if (timerEl && durationInput) {
       const mins = parseInt(durationInput.value, 10);
       timerEl.textContent = (Number.isFinite(mins) && mins > 0 ? mins : 30) + ':00';
     }
    };

   list.addEventListener('input', syncLocks);
   list.addEventListener('change', syncLocks);
   durationInput?.addEventListener('input', syncLocks);

   list.addEventListener('click', (e) => {
     const btn = e.target.closest('.lock-row__remove');
     if (!btn) return;
     const rows = list.querySelectorAll('.lock-row');
     if (rows.length <= MIN_LOCKS) return;
     btn.closest('.lock-row')?.remove();
     syncLocks();
   });

   addBtn?.addEventListener('click', () => {
     const rows = list.querySelectorAll('.lock-row');
     if (!rows.length || rows.length >= MAX_LOCKS) return;
     const idx = rows.length;
     const clone = rows[0].cloneNode(true);
     clone.querySelectorAll('input').forEach((inp) => { inp.value = ''; });
     clone.querySelectorAll('select').forEach((sel) => { sel.selectedIndex = 0; });
     clone.querySelectorAll('label').forEach((lbl) => {
       if (lbl.htmlFor) lbl.htmlFor = lbl.htmlFor.replace(/-\d+$/, '-' + idx);
     });
     clone.querySelectorAll('input, select').forEach((el) => {
       if (el.id) el.id = el.id.replace(/-\d+$/, '-' + idx);
       if (el.name) el.name = el.name.replace(/locks\[\d+\]/, 'locks[' + idx + ']');
     });
     list.appendChild(clone);
     syncLocks();
   });

   syncLocks();
})();