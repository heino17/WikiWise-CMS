// „Feed abonnieren“-Fenster: Der RSS-Knopf im Kopf bleibt ein normaler Link.
// Mit JavaScript oeffnet er stattdessen ein Dialogfenster mit den beiden
// Feed-Adressen zum Kopieren. Die Adressen werden per Klick auf das Feld
// komplett markiert, damit man sie auch von Hand kopieren kann.
(function () {
    var dialog = document.getElementById('ww-feed-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    var triggers = document.querySelectorAll('[data-feed-open]');
    triggers.forEach(function (trigger) {
        trigger.addEventListener('click', function (e) {
            // Mittlere Maustaste, Strg/Cmd/Shift/Alt-Klick und Touch oeffnen
            // wie gewohnt den Feed in einem neuen Tab.
            if (e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) {
                return;
            }
            e.preventDefault();
            if (!dialog.open) {
                dialog.showModal();
            }
        });
    });

    dialog.querySelectorAll('[data-feed-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            dialog.close();
        });
    });

    // Klick auf den Hintergrund schliesst das Fenster (der Inhalt liegt in
    // .feed-dialog-inner, deshalb trifft der Klick dann das dialog selbst).
    dialog.addEventListener('click', function (e) {
        if (e.target === dialog) {
            dialog.close();
        }
    });

    dialog.querySelectorAll('[data-feed-url]').forEach(function (input) {
        var selectAll = function () {
            input.select();
        };
        input.addEventListener('focus', selectAll);
        input.addEventListener('click', selectAll);
    });

    var status = dialog.querySelector('[data-feed-status]');
    var copyValue = function (input, done) {
        var value = input ? input.value : '';
        if (value === '') {
            done(false);
            return;
        }
        var fallback = function () {
            try {
                input.focus();
                input.select();
                var ok = !!(document.execCommand && document.execCommand('copy'));
                done(ok);
            } catch (err) {
                done(false);
            }
        };
        if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(value).then(function () {
                done(true);
            }, fallback);
        } else {
            fallback();
        }
    };

    dialog.querySelectorAll('[data-feed-copy]').forEach(function (btn) {
        var label = btn.getAttribute('data-copy-label') || btn.textContent;
        var copied = btn.getAttribute('data-copied-label') || label;
        var originalAria = btn.getAttribute('aria-label') || label;
        var timer = null;
        btn.addEventListener('click', function () {
            var row = btn.closest('.feed-dialog-row');
            var input = row ? row.querySelector('[data-feed-url]') : null;
            copyValue(input, function (ok) {
                if (!ok) {
                    return;
                }
                btn.textContent = copied;
                btn.classList.add('is-copied');
                btn.setAttribute('aria-label', copied);
                if (status) {
                    status.textContent = copied;
                }
                if (timer) {
                    window.clearTimeout(timer);
                }
                timer = window.setTimeout(function () {
                    btn.textContent = label;
                    btn.classList.remove('is-copied');
                    btn.setAttribute('aria-label', originalAria);
                    if (status) {
                        status.textContent = '';
                    }
                }, 2000);
            });
        });
    });
})();
