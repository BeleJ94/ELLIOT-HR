(function () {
    'use strict';

    function element(tag, text, className) {
        var node = document.createElement(tag);
        if (text) {
            node.textContent = text;
        }
        if (className) {
            node.className = className;
        }
        return node;
    }

    function addList(body, title, items) {
        if (!items || items.length === 0) {
            return;
        }
        var list = element('dl');
        items.forEach(function (item) {
            list.appendChild(element('dt', item.label));
            list.appendChild(element('dd', item.value));
        });
        body.appendChild(element('h3', title));
        body.appendChild(list);
    }

    function addTable(body, labels, rows) {
        var wrapper = element('div', '', 'table-responsive');
        var table = element('table', '', 'table');
        var head = element('thead');
        var headRow = element('tr');
        labels.forEach(function (label) {
            headRow.appendChild(element('th', label));
        });
        head.appendChild(headRow);
        var tbody = element('tbody');
        rows.forEach(function (cells) {
            var row = element('tr');
            cells.forEach(function (content) {
                var cell = element('td');
                cell.appendChild(content);
                row.appendChild(cell);
            });
            tbody.appendChild(row);
        });
        table.appendChild(head);
        table.appendChild(tbody);
        wrapper.appendChild(table);
        body.appendChild(wrapper);
    }

    function addRecords(body, records, note) {
        if (note) {
            body.appendChild(element('h3', 'Données enregistrées'));
            body.appendChild(element('p', note, 'text-secondary'));
        }
        var verbs = { create: 'Données encodées', update: 'Données modifiées', delete: 'Fiche retirée' };
        (records || []).forEach(function (record) {
            var isUpdate = record.operation === 'update';
            body.appendChild(element('h3', verbs[record.operation] + ' – ' + record.title));
            addTable(body, isUpdate ? ['Information', 'Avant', 'Après'] : ['Information', 'Valeur'], record.fields.map(function (field) {
                var values = isUpdate ? [field.before, field.after] : [field.after || field.before];
                return [element('strong', field.label)].concat(values.map(function (value) {
                    return element('span', value || 'Vide', value ? '' : 'text-secondary');
                }));
            }));
        });
    }

    function addChanges(body, changes) {
        if (!Array.isArray(changes)) {
            return;
        }
        body.appendChild(element('h3', 'Présences modifiées (' + changes.length + ')'));
        if (changes.length === 0) {
            body.appendChild(element('p', 'Aucune modification retrouvée : les présences ont été enregistrées sans changement.', 'text-secondary'));
            return;
        }
        addTable(body, ['Employé', 'Avant', 'Après'], changes.map(function (change) {
            var name = element('div');
            name.appendChild(element('strong', change.name));
            name.appendChild(element('span', change.number, 'd-block text-secondary'));
            return [name, element('span', change.before), element('span', change.after)];
        }));
    }

    document.addEventListener('DOMContentLoaded', function () {
        var modal = document.querySelector('[data-log-modal]');
        if (!modal) {
            return;
        }
        var title = modal.querySelector('[data-log-title]');
        var body = modal.querySelector('[data-log-body]');
        var trigger = null;
        var requestNumber = 0;

        function toggle(open) {
            modal.classList.toggle('is-open', open);
            modal.setAttribute('aria-hidden', open ? 'false' : 'true');
            document.body.classList.toggle('modal-open', open);
            if (open) {
                modal.querySelector('button[data-log-close]').focus();
            } else if (trigger) {
                trigger.focus();
            }
        }

        function message(text) {
            body.textContent = '';
            body.appendChild(element('p', text, 'text-secondary'));
        }

        function render(entry) {
            title.textContent = entry.title;
            body.textContent = '';
            body.scrollTop = 0;
            body.appendChild(element('p', entry.summary, 'log-summary'));
            if (entry.explanation) {
                body.appendChild(element('p', entry.explanation, 'log-explanation text-secondary'));
            }
            addList(body, 'Ce qui est concerné', entry.details);
            addRecords(body, entry.records, entry.records_note);
            addChanges(body, entry.changes);
            addList(body, 'Permissions', entry.permissions);
            addList(body, 'Qui, quand et d’où', entry.context);
        }

        document.querySelectorAll('[data-log-open]').forEach(function (button) {
            button.addEventListener('click', function () {
                var current = ++requestNumber;
                trigger = button;
                title.textContent = 'Chargement…';
                message('Récupération du détail…');
                toggle(true);
                fetch(modal.dataset.url + '?id=' + encodeURIComponent(button.dataset.logOpen), {
                    headers: { Accept: 'application/json' }
                }).then(function (response) {
                    return response.json();
                }).then(function (payload) {
                    if (current !== requestNumber) {
                        return;
                    }
                    if (payload.redirect) {
                        window.location.href = payload.redirect;
                        return;
                    }
                    if (!payload.success) {
                        title.textContent = 'Détail indisponible';
                        message(payload.message);
                        return;
                    }
                    render(payload.entry);
                }).catch(function () {
                    if (current === requestNumber) {
                        title.textContent = 'Détail indisponible';
                        message('Le détail n’a pas pu être chargé. Vérifiez votre connexion, puis réessayez.');
                    }
                });
            });
        });

        modal.querySelectorAll('[data-log-close]').forEach(function (button) {
            button.addEventListener('click', function () { toggle(false); });
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && modal.classList.contains('is-open')) {
                toggle(false);
            }
        });
    });
})();
