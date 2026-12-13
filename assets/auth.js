// Login/cadastro: mostrar senha, medidor de força, anti duplo-submit
document.querySelectorAll('[data-toggle-password]').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.togglePassword);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-label', show ? 'Ocultar senha' : 'Mostrar senha');
    });
});

document.querySelectorAll('[data-strength]').forEach(input => {
    const fill = document.getElementById(input.dataset.strength);
    const colors = ['#ff6f52', '#ff9a52', '#e9b949', '#a3e66b', '#d6ff4a'];
    input.addEventListener('input', () => {
        const v = input.value;
        const score = [v.length >= 8, v.length >= 12, /[A-Z]/.test(v), /\d/.test(v), /[^A-Za-z0-9]/.test(v)].filter(Boolean).length;
        fill.style.width = v ? `${Math.max(score, 1) * 20}%` : '0';
        fill.style.background = colors[Math.max(score, 1) - 1];
    });
});

document.querySelectorAll('form[data-submit-label]').forEach(form => {
    form.addEventListener('submit', () => {
        const btn = form.querySelector('[type=submit]');
        btn.disabled = true;
        btn.textContent = form.dataset.submitLabel;
    });
});
