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

// Listes : recherche différée, filtres automatiques, indicateur de chargement
(function () {
    var card = document.querySelector('[data-list]');
    if (!card) { return; }
    var form = card.querySelector('[data-list-form]');

    function loading() {
        card.classList.add('is-loading');
        card.setAttribute('aria-busy', 'true');
    }
    function send() {
        loading();
        if (form.requestSubmit) { form.requestSubmit(); } else { form.submit(); }
    }

    // Retour arrière du navigateur : on retire l'indicateur
    window.addEventListener('pageshow', function () {
        card.classList.remove('is-loading');
        card.removeAttribute('aria-busy');
    });

    card.querySelectorAll('a.sort, .pagination a').forEach(function (a) {
        a.addEventListener('click', loading);
    });

    if (!form) { return; }
    form.addEventListener('submit', loading);

    form.querySelectorAll('[data-auto-submit]').forEach(function (el) {
        el.addEventListener('change', send);
    });

    // Champs de recherche : on attend la fin de la saisie, et on ignore un seul caractère
    form.querySelectorAll('[data-live-search]').forEach(function (input) {
        var last = input.value.trim();
        var timer = null;
        input.addEventListener('input', function () {
            clearTimeout(timer);
            var v = input.value.trim();
            if (v === last || (v.length > 0 && v.length < 2)) { return; }
            timer = setTimeout(function () { last = v; send(); }, 450);
        });
    });

    // Après rechargement, le curseur revient dans le champ (ordinateur seulement)
    var first = form.querySelector('[data-live-search]');
    if (first && first.value && window.matchMedia('(hover: hover)').matches
        && /[?&]q=/.test(location.search)) {
        first.focus();
        first.setSelectionRange(first.value.length, first.value.length);
    }
})();