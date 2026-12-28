<?php
$jsBaseUrl = rtrim((string)($baseUrl ?? ''), '/');
$jsCsrfToken = (string)($csrfToken ?? '');
?>
<script>
(function () {
    'use strict';

    var baseUrl = <?= json_encode($jsBaseUrl) ?>;
    var csrfToken = <?= json_encode($jsCsrfToken) ?>;

    function formatAr(value) {
        return new Intl.NumberFormat('fr-FR').format(Number(value) || 0) + ' Ar';
    }

    function setBadge(count) {
        document.querySelectorAll('[data-panier-count]').forEach(function (element) {
            element.textContent = count;
            element.classList.remove('bump');
            void element.offsetWidth;
            element.classList.add('bump');
        });
    }

    var flashTimer = null;
    function flash(message, ok) {
        document.querySelectorAll('[data-panier-flash]').forEach(function (element) {
            element.textContent = message;
            element.classList.toggle('ok', !!ok);
            element.classList.toggle('err', !ok);
        });

        if (flashTimer) {
            clearTimeout(flashTimer);
        }

        flashTimer = setTimeout(function () {
            document.querySelectorAll('[data-panier-flash]').forEach(function (element) {
                element.textContent = '';
                element.classList.remove('ok', 'err');
            });
        }, 4000);
    }

    function post(path, data) {
        var body = new FormData();
        body.append('csrf_token', csrfToken);

        Object.keys(data || {}).forEach(function (key) {
            body.append(key, data[key]);
        });

        return fetch(baseUrl + path, {
            method: 'POST',
            body: body,
            headers: { 'Accept': 'application/json' },
            credentials: 'same-origin'
        }).then(function (response) {
            return response.json().catch(function () {
                return {};
            }).then(function (payload) {
                if (!response.ok || !payload.ok) {
                    var error = new Error(payload.message || 'Une erreur est survenue.');
                    error.payload = payload;
                    throw error;
                }

                return payload;
            });
        });
    }

    function ligneRow(produitId) {
        return document.querySelector('[data-ligne][data-produit-id="' + produitId + '"]');
    }

    function refreshTotals(payload) {
        setBadge(payload.panierCount || 0);

        var total = document.querySelector('[data-panier-total]');
        if (total) {
            total.textContent = formatAr(payload.total || 0);
        }

        if (!payload.ligne) {
            return;
        }

        var row = ligneRow(payload.ligne.produit_id);
        if (!row) {
            return;
        }

        var sousTotal = row.querySelector('[data-sous-total]');
        if (sousTotal) {
            sousTotal.textContent = formatAr(payload.ligne.sous_total);
        }

        var input = row.querySelector('[data-panier-quantite]');
        if (input && !input.matches(':focus')) {
            input.value = payload.ligne.quantite;
        }
    }

    function toggleEmpty(count) {
        var table = document.querySelector('[data-panier-table]');
        var empty = document.querySelector('[data-panier-vide]');
        var actions = document.querySelector('[data-panier-actions]');

        if (table) {
            table.hidden = count === 0;
        }
        if (empty) {
            empty.hidden = count !== 0;
        }
        if (actions) {
            actions.hidden = count === 0;
        }
    }

    function addToCart(button) {
        var produitId = button.getAttribute('data-produit-id');
        var scope = button.closest('tr, .cart-form, .panel') || document;
        var input = scope.querySelector('[data-quantite-input]');
        var quantite = input ? parseInt(input.value, 10) || 1 : 1;
        var label = button.textContent;

        button.disabled = true;
        button.textContent = 'Ajout...';

        post('/panier/ajouter', { produit_id: produitId, quantite: quantite })
            .then(function (payload) {
                flash(payload.message, true);
                refreshTotals(payload);
                if (input) {
                    input.value = 1;
                }
            })
            .catch(function (error) {
                flash(error.message, false);
            })
            .finally(function () {
                button.disabled = false;
                button.textContent = label;
            });
    }

    function updateQuantity(input) {
        var produitId = input.getAttribute('data-produit-id');
        var previous = input.getAttribute('data-previous') || input.value;
        var quantite = parseInt(input.value, 10);

        if (!quantite || quantite < 1) {
            quantite = 1;
        }

        input.disabled = true;

        post('/panier/modifier', { produit_id: produitId, quantite: quantite })
            .then(function (payload) {
                input.value = payload.ligne ? payload.ligne.quantite : quantite;
                input.setAttribute('data-previous', input.value);
                flash(payload.message, true);
                refreshTotals(payload);
            })
            .catch(function (error) {
                input.value = previous;
                flash(error.message, false);
            })
            .finally(function () {
                input.disabled = false;
            });
    }

    function removeLine(button) {
        var produitId = button.getAttribute('data-produit-id');

        button.disabled = true;

        post('/panier/supprimer', { produit_id: produitId })
            .then(function (payload) {
                var row = ligneRow(produitId);
                if (row) {
                    row.remove();
                }

                flash(payload.message, true);
                refreshTotals(payload);
                toggleEmpty(payload.panierCount || 0);
            })
            .catch(function (error) {
                button.disabled = false;
                flash(error.message, false);
            });
    }

    document.addEventListener('click', function (event) {
        var add = event.target.closest('[data-panier-ajouter]');
        if (add) {
            event.preventDefault();
            addToCart(add);
            return;
        }

        var remove = event.target.closest('[data-panier-supprimer]');
        if (remove) {
            event.preventDefault();
            removeLine(remove);
        }
    });

    document.addEventListener('change', function (event) {
        var input = event.target.closest('[data-panier-quantite]');
        if (input) {
            updateQuantity(input);
        }
    });

    document.querySelectorAll('[data-panier-quantite]').forEach(function (input) {
        input.setAttribute('data-previous', input.value);
    });
})();
</script>
