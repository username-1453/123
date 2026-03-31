document.addEventListener('DOMContentLoaded', function() {

    // === SCROLL ANIMATIONS ===
    const observer = new IntersectionObserver((entries) => {
        entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('visible'); observer.unobserve(e.target); }});
    }, { threshold: 0.1 });
    document.querySelectorAll('.animate-in').forEach(el => observer.observe(el));

    // === TABS ===
    document.querySelectorAll('.tab').forEach(tab => {
        tab.addEventListener('click', function() {
            const group = this.closest('.tabs-container');
            if (!group) return;
            group.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
            group.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
            this.classList.add('active');
            const target = document.getElementById(this.dataset.tab);
            if (target) target.classList.add('active');
        });
    });

    // === POLL VOTING ===
    document.querySelectorAll('.poll-option').forEach(option => {
        option.addEventListener('click', function() {
            const input = this.querySelector('input');
            if (!input) return;
            if (input.type === 'radio') {
                this.closest('.poll-options').querySelectorAll('.poll-option').forEach(o => o.classList.remove('selected'));
                this.classList.add('selected');
                input.checked = true;
            } else {
                this.classList.toggle('selected');
                input.checked = !input.checked;
            }
        });
    });

    // === FORM VALIDATION ===
    document.querySelectorAll('form[data-validate]').forEach(form => {
        form.addEventListener('submit', function(e) {
            let valid = true;
            form.querySelectorAll('.form-error').forEach(el => el.remove());
            form.querySelectorAll('.form-input,.form-textarea,.form-select').forEach(el => { el.style.borderColor = ''; el.removeAttribute('aria-invalid'); });

            form.querySelectorAll('[required]').forEach(field => {
                if (!field.value.trim()) {
                    valid = false;
                    field.style.borderColor = 'var(--rose)';
                    field.setAttribute('aria-invalid', 'true');
                    const err = document.createElement('div');
                    err.className = 'form-error'; err.setAttribute('role', 'alert');
                    err.textContent = 'Ce champ est obligatoire.';
                    field.parentNode.appendChild(err);
                }
            });

            form.querySelectorAll('input[type="email"]').forEach(field => {
                if (field.value && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(field.value)) {
                    valid = false; field.style.borderColor = 'var(--rose)';
                    const err = document.createElement('div');
                    err.className = 'form-error'; err.setAttribute('role', 'alert');
                    err.textContent = 'Veuillez entrer un email valide.';
                    field.parentNode.appendChild(err);
                }
            });

            form.querySelectorAll('input[data-minlength]').forEach(field => {
                const min = parseInt(field.dataset.minlength);
                if (field.value && field.value.length < min) {
                    valid = false; field.style.borderColor = 'var(--rose)';
                    const err = document.createElement('div');
                    err.className = 'form-error'; err.setAttribute('role', 'alert');
                    err.textContent = `Minimum ${min} caractères requis.`;
                    field.parentNode.appendChild(err);
                }
            });

            const pass = form.querySelector('input[name="password"]');
            const confirm = form.querySelector('input[name="password_confirm"]');
            if (pass && confirm && pass.value !== confirm.value) {
                valid = false; confirm.style.borderColor = 'var(--rose)';
                const err = document.createElement('div');
                err.className = 'form-error'; err.setAttribute('role', 'alert');
                err.textContent = 'Les mots de passe ne correspondent pas.';
                confirm.parentNode.appendChild(err);
            }
            if (!valid) e.preventDefault();
        });
    });

    // === DELETE CONFIRM ===
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function(e) {
            if (!confirm(this.dataset.confirm || 'Êtes-vous sûr de vouloir supprimer cet élément ?')) e.preventDefault();
        });
    });

    // === DYNAMIC OPTIONS ===
    const addBtn = document.getElementById('add-option');
    if (addBtn) {
        addBtn.addEventListener('click', function() {
            const c = document.getElementById('options-container');
            const n = c.querySelectorAll('.option-row').length;
            const row = document.createElement('div');
            row.className = 'option-row'; row.style.cssText = 'display:flex;gap:.5rem;margin-bottom:.5rem';
            row.innerHTML = `<input type="text" name="options[]" class="form-input" placeholder="Option ${n+1}" required><button type="button" class="btn btn-ghost btn-sm" onclick="this.parentElement.remove()">&times;</button>`;
            c.appendChild(row);
        });
    }

    // === MODALS ===
    document.querySelectorAll('[data-modal]').forEach(t => {
        t.addEventListener('click', function(e) { e.preventDefault(); const m = document.getElementById(this.dataset.modal); if (m) m.classList.add('open'); });
    });
    document.querySelectorAll('.modal-overlay').forEach(o => { o.addEventListener('click', function(e) { if (e.target === this) this.classList.remove('open'); }); });
    document.querySelectorAll('[data-close-modal]').forEach(b => { b.addEventListener('click', function() { this.closest('.modal-overlay').classList.remove('open'); }); });

    // === AUTO-DISMISS ALERTS ===
    document.querySelectorAll('.alert').forEach(a => { setTimeout(() => { a.style.opacity = '0'; a.style.transition = 'opacity .4s'; setTimeout(() => a.remove(), 400); }, 5000); });
});

function markNotifRead(id, link) {
    fetch('api/notification.php', { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: 'action=mark_read&id=' + id }).then(() => { if (link) window.location.href = link; });
}
