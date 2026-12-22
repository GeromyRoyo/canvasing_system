<script>
    (function () {
        const dataNode = document.getElementById('item-catalog');
        const form = document.getElementById('canvassingForm');
        const container = document.getElementById('items');

        if (!dataNode || !form || !container) {
            return;
        }

        let catalog = [];

        try {
            catalog = JSON.parse(dataNode.textContent) || [];
        } catch (error) {
            catalog = [];
        }

        function hideMenu(wrap) {
            const menu = wrap.querySelector('[data-item-suggestions]');
            const input = wrap.querySelector('[data-item-name]');

            if (menu) {
                menu.hidden = true;
                menu.innerHTML = '';
            }

            if (input) {
                input.setAttribute('aria-expanded', 'false');
            }
        }

        function hideAllMenus() {
            container.querySelectorAll('[data-autocomplete]').forEach(hideMenu);
        }

        function matches(query) {
            const needle = query.trim().toLowerCase();

            if (!needle) {
                return [];
            }

            return catalog
                .filter((product) => product.name.toLowerCase().includes(needle))
                .slice(0, 8);
        }

        function applySuggestion(wrap, product) {
            const row = wrap.closest('[data-item-row]');
            const nameInput = row.querySelector('[data-item-name]');
            const categorySelect = row.querySelector('[data-item-category]');
            const unitInput = row.querySelector('[data-item-unit]');

            if (nameInput) {
                nameInput.value = product.name;
            }

            if (categorySelect && product.category) {
                const exists = Array.from(categorySelect.options)
                    .some((option) => option.value === product.category);

                if (!exists) {
                    const option = document.createElement('option');
                    option.value = product.category;
                    option.textContent = product.category;
                    categorySelect.appendChild(option);
                }

                categorySelect.value = product.category;
            }

            if (unitInput && product.unit) {
                unitInput.value = product.unit;
            }

            hideMenu(wrap);
        }

        function renderSuggestions(wrap) {
            const input = wrap.querySelector('[data-item-name]');
            const menu = wrap.querySelector('[data-item-suggestions]');

            if (!input || !menu) {
                return;
            }

            const results = matches(input.value);

            menu.innerHTML = '';

            if (results.length === 0) {
                input.setAttribute('aria-expanded', 'false');
                menu.hidden = true;
                return;
            }

            results.forEach((product) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = 'autocomplete-option';
                button.setAttribute('role', 'option');

                const name = document.createElement('span');
                name.className = 'autocomplete-name';
                name.textContent = product.name;

                const meta = document.createElement('span');
                meta.className = 'autocomplete-meta';
                meta.textContent = [product.category, product.unit].filter(Boolean).join(' · ');

                button.append(name, meta);

                button.addEventListener('click', function (event) {
                    event.preventDefault();
                    applySuggestion(wrap, product);
                });

                menu.appendChild(button);
            });

            input.setAttribute('aria-expanded', 'true');
            menu.hidden = false;
        }

        container.addEventListener('input', function (event) {
            const input = event.target.closest('[data-item-name]');

            if (!input) {
                return;
            }

            renderSuggestions(input.closest('[data-autocomplete]'));
        });

        container.addEventListener('focusin', function (event) {
            const input = event.target.closest('[data-item-name]');

            if (!input) {
                return;
            }

            renderSuggestions(input.closest('[data-autocomplete]'));
        });

        container.addEventListener('change', function (event) {
            const input = event.target.closest('[data-item-name]');

            if (!input) {
                return;
            }

            const value = input.value.trim().toLowerCase();
            const product = catalog.find((entry) => entry.name.toLowerCase() === value);

            if (product) {
                applySuggestion(input.closest('[data-autocomplete]'), product);
            }
        });

        container.addEventListener('focusout', function (event) {
            const input = event.target.closest('[data-item-name]');

            if (!input) {
                return;
            }

            const wrap = input.closest('[data-autocomplete]');

            window.setTimeout(function () {
                if (!wrap.contains(document.activeElement)) {
                    hideMenu(wrap);
                }
            }, 150);
        });

        container.addEventListener('keydown', function (event) {
            const input = event.target.closest('[data-item-name]');

            if (!input) {
                return;
            }

            if (event.key === 'Escape') {
                hideMenu(input.closest('[data-autocomplete]'));
                return;
            }

            if (event.key === 'Enter') {
                const menu = input.closest('[data-autocomplete]').querySelector('[data-item-suggestions]');

                if (menu && !menu.hidden) {
                    const firstOption = menu.querySelector('.autocomplete-option');

                    if (firstOption) {
                        event.preventDefault();
                        firstOption.click();
                    }
                }
            }
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-autocomplete]')) {
                hideAllMenus();
            }
        });
    })();
</script>
