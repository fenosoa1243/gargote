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

// Confirmation avant envoi : boîte de dialogue accessible (repli : confirm() du navigateur).
// Attributs : data-confirm (texte), data-confirm-title, data-confirm-ok (libellé du bouton),
// data-confirm-field + data-confirm-value (ne demande confirmation que si ce champ a cette valeur).
(function () {
    var dialog = null;

    function build() {
        dialog = document.createElement('dialog');
        dialog.className = 'confirm-dialog';
        dialog.setAttribute('aria-labelledby', 'confirm-title');
        dialog.setAttribute('aria-describedby', 'confirm-text');
        dialog.innerHTML =
            '<form method="dialog">' +
            '<h2 id="confirm-title"></h2><p id="confirm-text"></p>' +
            '<div class="confirm-actions">' +
            '<button type="submit" value="cancel" class="btn btn-outline" data-confirm-cancel>Annuler</button>' +
            '<button type="submit" value="ok" class="btn btn-danger" data-confirm-accept>Confirmer</button>' +
            '</div></form>';
        document.body.appendChild(dialog);
    }

    function ask(title, text, okLabel) {
        if (typeof HTMLDialogElement !== 'function') {
            return Promise.resolve(window.confirm(text || title));
        }
        if (!dialog) { build(); }
        dialog.querySelector('#confirm-title').textContent = title;
        dialog.querySelector('#confirm-text').textContent = text;
        dialog.querySelector('[data-confirm-accept]').textContent = okLabel;
        return new Promise(function (resolve) {
            dialog.returnValue = 'cancel';
            dialog.addEventListener('close', function onClose() {
                dialog.removeEventListener('close', onClose);
                resolve(dialog.returnValue === 'ok');
            });
            dialog.showModal();
            dialog.querySelector('[data-confirm-cancel]').focus();   // action sûre par défaut
        });
    }

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (form.dataset.confirmed === '1') { form.dataset.confirmed = ''; return; }
            var field = form.dataset.confirmField;
            if (field) {
                var el = form.elements[field];
                if (!el || el.value !== form.dataset.confirmValue) { return; }
            }
            e.preventDefault();
            var submitter = e.submitter || null;
            ask(form.dataset.confirmTitle || 'Confirmer ?', form.dataset.confirm, form.dataset.confirmOk || 'Confirmer')
                .then(function (ok) {
                    if (!ok) { return; }
                    form.dataset.confirmed = '1';
                    if (form.requestSubmit) { form.requestSubmit(submitter); } else { form.submit(); }
                });
        });
    });
})();

// Messages de retour : fermeture, masquage automatique des succès et informations
(function () {
    document.querySelectorAll('[data-alert]').forEach(function (box) {
        function close() { if (box.parentNode) { box.parentNode.removeChild(box); } }
        var btn = box.querySelector('[data-alert-close]');
        if (btn) { btn.addEventListener('click', close); }
        if (!box.hasAttribute('data-autohide')) { return; }

        var timer = null;
        function start() { timer = setTimeout(close, 8000); }
        function stop() { clearTimeout(timer); }
        box.addEventListener('mouseenter', stop);
        box.addEventListener('mouseleave', start);
        box.addEventListener('focusin', stop);
        box.addEventListener('focusout', start);
        start();
    });
})();

// Formulaires de saisie : avertir avant de quitter la page avec des modifications non enregistrées
(function () {
    var dirty = false;
    var forms = document.querySelectorAll('form[data-once][data-validate]');
    if (!forms.length) { return; }
    forms.forEach(function (form) {
        form.addEventListener('input', function () { dirty = true; });
        form.addEventListener('submit', function (e) {
            setTimeout(function () { if (!e.defaultPrevented) { dirty = false; } }, 0);
        });
    });
    window.addEventListener('beforeunload', function (e) {
        if (dirty) { e.preventDefault(); e.returnValue = ''; }
    });
})();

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

// Validation côté client : messages sous chaque champ (le serveur revérifie tout)
(function () {
    function message(el) {
        var v = el.validity;
        if (v.valueMissing) { return el.tagName === 'SELECT' ? 'Veuillez faire un choix.' : 'Ce champ est obligatoire.'; }
        if (v.patternMismatch) { return el.getAttribute('data-pattern-message') || 'Format invalide.'; }
        if (v.typeMismatch) { return 'Format invalide.'; }
        if (v.tooShort) { return 'Au moins ' + el.minLength + ' caractères.'; }
        if (v.tooLong) { return 'Au plus ' + el.maxLength + ' caractères.'; }
        if (v.rangeUnderflow) { return 'La valeur doit être au moins ' + el.min + '.'; }
        if (v.rangeOverflow) { return 'La valeur ne peut pas dépasser ' + el.max + '.'; }
        if (v.stepMismatch || v.badInput) { return 'Saisissez un nombre entier.'; }
        return el.validationMessage;
    }
    function box(el, create) {
        var b = el.id ? document.getElementById(el.id + '-error') : null;
        if (!b) {
            var holder = el.closest('td, .field') || el.parentNode;
            b = holder.querySelector('.field-error');
            if (!b && create) {
                b = document.createElement('p');
                b.className = 'field-error';
                b.hidden = true;
                holder.appendChild(b);
            }
        }
        return b;
    }
    function show(el, msg) {
        var b = box(el, true);
        b.textContent = msg;
        b.hidden = false;
        el.setAttribute('aria-invalid', 'true');
    }
    function clear(el) {
        var b = box(el, false);
        if (b) { b.textContent = ''; b.hidden = true; }
        el.removeAttribute('aria-invalid');
    }

    document.querySelectorAll('form[data-validate]').forEach(function (form) {
        form.noValidate = true;
        form.addEventListener('submit', function (e) {
            var bad = [];
            Array.prototype.forEach.call(form.elements, function (el) {
                if (!el.willValidate || el.type === 'submit') { return; }
                if (el.checkValidity()) { clear(el); } else { show(el, message(el)); bad.push(el); }
            });
            if (bad.length) { e.preventDefault(); bad[0].focus(); }
        });
        function recheck(e) {
            var el = e.target;
            if (el.getAttribute && el.getAttribute('aria-invalid') === 'true' && el.checkValidity && el.checkValidity()) { clear(el); }
        }
        form.addEventListener('input', recheck);
        form.addEventListener('change', recheck);
    });
})();

// Formulaire de commande : lignes dynamiques, sous-totaux et total (aperçu : le serveur recalcule tout)
(function () {
    var form = document.querySelector('[data-order-form]');
    if (!form || !form.querySelector('#lines-body')) { return; }   // absent en mode « statut seul »
    var body = form.querySelector('#lines-body');
    var tpl = form.querySelector('#line-template');
    var totalEl = form.querySelector('#order-total');
    var linesError = form.querySelector('#lines-error');
    var addBtn = form.querySelector('#add-line');
    var max = parseInt(body.getAttribute('data-max-lines'), 10) || 30;
    var next = parseInt(body.getAttribute('data-next-index'), 10) || body.querySelectorAll('[data-line]').length;
    var kept = {};
    try { kept = JSON.parse(form.getAttribute('data-kept-prices') || '{}') || {}; } catch (err) { kept = {}; }

    function fmt(n) { return String(Math.round(n)).replace(/\B(?=(\d{3})+(?!\d))/g, '\u00A0') + '\u00A0Ar'; }
    function count() { return body.querySelectorAll('[data-line]').length; }

    function unitPrice(row) {
        var sel = row.querySelector('.line-product');
        if (!sel.value) { return null; }
        if (Object.prototype.hasOwnProperty.call(kept, sel.value)) { return kept[sel.value]; }
        return parseInt(sel.options[sel.selectedIndex].getAttribute('data-price'), 10) || 0;
    }
    function recalc() {
        var total = 0;
        body.querySelectorAll('[data-line]').forEach(function (row) {
            var price = unitPrice(row);
            var qty = parseInt(row.querySelector('.line-qty').value, 10);
            var sub = (price !== null && qty > 0) ? price * qty : 0;
            row.querySelector('.line-price').textContent = price === null ? '—' : fmt(price);
            row.querySelector('.line-subtotal').textContent = fmt(sub);
            total += sub;
        });
        totalEl.textContent = fmt(total);
        addBtn.disabled = count() >= max;
    }

    addBtn.addEventListener('click', function () {
        if (count() >= max) { return; }
        body.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, String(next++)));
        body.lastElementChild.querySelector('.line-product').focus();
        recalc();
    });
    body.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-remove-line]');
        if (!btn) { return; }
        var row = btn.closest('[data-line]');
        if (count() > 1) {
            row.remove();
        } else {
            row.querySelector('.line-product').value = '';
            row.querySelector('.line-qty').value = '1';
        }
        recalc();
    });
    body.addEventListener('change', recalc);
    body.addEventListener('input', recalc);

    // Filtre de la liste des clients (reconstruit la liste, compatible tous navigateurs)
    var filter = form.querySelector('#customer-filter');
    var select = form.querySelector('#f_customer_id');
    if (filter && select) {
        var all = Array.prototype.map.call(select.options, function (o) { return { v: o.value, t: o.textContent }; });
        var norm = function (s) { return s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, ''); };
        filter.addEventListener('input', function () {
            var q = norm(filter.value.trim());
            var current = select.value;
            select.innerHTML = '';
            all.forEach(function (o) {
                if (o.v === '' || o.v === current || norm(o.t).indexOf(q) !== -1) {
                    var opt = document.createElement('option');
                    opt.value = o.v;
                    opt.textContent = o.t;
                    if (o.v === current) { opt.selected = true; }
                    select.appendChild(opt);
                }
            });
        });
    }

    form.addEventListener('submit', function (e) {
        var any = Array.prototype.some.call(body.querySelectorAll('.line-product'), function (s) { return s.value !== ''; });
        if (!any) {
            e.preventDefault();
            linesError.textContent = 'Ajoutez au moins un produit à la commande.';
            linesError.hidden = false;
        } else {
            linesError.hidden = true;
        }
    });

    recalc();
})();

// Protection contre le double envoi : bouton désactivé après le premier envoi valide
(function () {
    document.querySelectorAll('form[data-once]').forEach(function (form) {
        var done = false;
        var btn = form.querySelector('[type=submit]');
        form.addEventListener('submit', function (e) {
            if (e.defaultPrevented) { return; }
            if (done) { e.preventDefault(); return; }
            done = true;
            if (btn) {
                setTimeout(function () {
                    btn.disabled = true;
                    btn.setAttribute('data-label', btn.textContent);
                    btn.textContent = btn.getAttribute('data-loading-text') || 'Envoi…';
                }, 0);
            }
        });
        // Retour arrière : le formulaire redevient utilisable (le serveur refuse de toute façon un second envoi)
        window.addEventListener('pageshow', function () {
            done = false;
            if (btn) {
                btn.disabled = false;
                if (btn.getAttribute('data-label')) { btn.textContent = btn.getAttribute('data-label'); }
            }
        });
    });
})();