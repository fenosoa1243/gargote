document.querySelectorAll('[data-toggle-password]').forEach(function (btn) {
    btn.addEventListener('click', function () {
        var input = document.getElementById(btn.dataset.togglePassword);
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.textContent = show ? 'Masquer' : 'Afficher';
    });
});
// Menu latéral (mobile)
(function () {
    var toggle = document.querySelector('[data-sidebar-toggle]');
    function setOpen(open) {
        document.body.classList.toggle('sidebar-open', open);
        if (toggle) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }
    if (toggle) {
        toggle.addEventListener('click', function () {
            setOpen(!document.body.classList.contains('sidebar-open'));
        });
    }
    document.querySelectorAll('[data-sidebar-close]').forEach(function (el) {
        el.addEventListener('click', function () { setOpen(false); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { setOpen(false); } });
})();

// « Page précédente » : retour dans l'historique si on vient de l'application, sinon lien de secours
document.querySelectorAll('[data-back]').forEach(function (a) {
    a.addEventListener('click', function (e) {
        if (history.length > 1 && document.referrer.indexOf(location.origin) === 0) {
            e.preventDefault();
            history.back();
        }
    });
});

// Confirmation avant envoi
document.querySelectorAll('form[data-confirm]').forEach(function (form) {
    form.addEventListener('submit', function (e) {
        if (!window.confirm(form.dataset.confirm)) { e.preventDefault(); }
    });
});