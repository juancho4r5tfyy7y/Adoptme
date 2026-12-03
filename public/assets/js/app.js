/* ADOPT ME — Interacciones del frontend de demostración. */
(function () {
    'use strict';

    const toastContainer = document.getElementById('toast-box');

    /** Muestra un mensaje temporal sin insertar texto HTML recibido. */
    function toast(message) {
        if (!toastContainer) {
            return;
        }

        const element = document.createElement('div');
        element.className = 'toast align-items-center show';
        element.setAttribute('role', 'status');
        element.innerHTML = '<div class="d-flex"><div class="toast-body"></div></div>';
        element.querySelector('.toast-body').textContent = message;
        toastContainer.appendChild(element);

        window.setTimeout(() => element.remove(), 3200);
    }

    window.adoptToast = toast;

    /* Confirmaciones reutilizables mediante data-confirm. */
    const modalElement = document.getElementById('confirm-modal');
    const confirmationModal = modalElement && window.bootstrap
        ? bootstrap.Modal.getOrCreateInstance(modalElement)
        : null;
    let pendingButton = null;

    document.addEventListener('click', function (event) {
        const target = event.target instanceof Element ? event.target : null;
        const button = target ? target.closest('[data-confirm]') : null;

        if (!button || !confirmationModal) {
            return;
        }

        pendingButton = button;
        modalElement.querySelector('.modal-title').textContent =
            button.dataset.confirmTitle || 'Confirmar acción';
        modalElement.querySelector('.modal-text').textContent = button.dataset.confirm;

        const input = modalElement.querySelector('textarea');
        input.value = '';
        input.classList.remove('is-invalid');
        input.placeholder = button.dataset.confirmInput || '';
        input.closest('.mb-3').classList.toggle('d-none', !button.dataset.confirmInput);

        confirmationModal.show();
    });

    if (modalElement && confirmationModal) {
        modalElement.addEventListener('hidden.bs.modal', function () {
            pendingButton = null;
        });

        modalElement.querySelector('.btn-ok').addEventListener('click', function () {
            const button = pendingButton;
            const input = modalElement.querySelector('textarea');

            if (!button) {
                return;
            }

            if (button.dataset.confirmInput && !input.value.trim()) {
                input.classList.add('is-invalid');
                return;
            }

            confirmationModal.hide();

            if (button.dataset.confirmForm) {
                const targetForm = document.getElementById(button.dataset.confirmForm);
                if (targetForm) {
                    targetForm.submit();
                    return;
                }
            }

            toast('Función no disponible en esta versión');
        });
    }

    /* Formularios y acciones sin lógica de negocio. */
    const unavailable = () => toast('Función no disponible en esta versión');
    document.addEventListener('submit', (event) => {
        if (event.target.matches('[data-inactivo]')) {
            event.preventDefault();
            unavailable();
        }
    });
    document.addEventListener('click', (event) => {
        const button = event.target.closest('button[data-inactivo], [data-msg], [data-csv], #leer-todas');
        if (button) { event.preventDefault(); unavailable(); }
    });

    /* Mostrar u ocultar contraseñas. */
    document.querySelectorAll('[data-pw]').forEach((button) => {
        button.addEventListener('click', function () {
            const input = document.querySelector(button.dataset.pw);

            if (!input) {
                return;
            }

            input.type = input.type === 'password' ? 'text' : 'password';
            button.textContent = input.type === 'password' ? 'Ver' : 'Ocultar';
        });
    });

    document.addEventListener('click', (event) => {
        const button = event.target.closest('.pet-fav');
        if (!button) return;
        event.preventDefault();
        event.stopPropagation();
        if (button.dataset.login) window.location.href = button.dataset.login;
        else unavailable();
    });

    /* Filtros del catálogo. data-filtro-estado evita interferir con data-estado de cada mascota. */
    const catalogGrid = document.getElementById('catalogo-grid');

    if (catalogGrid) {
        const searchInput = document.getElementById('f-q');
        const speciesSelect = document.getElementById('f-especie');
        const sizeSelect = document.getElementById('f-tamano');
        const ageSelect = document.getElementById('f-edad');
        const countLabel = document.getElementById('f-count');
        const emptyMessage = document.getElementById('f-vacio');
        const stateButtons = document.querySelectorAll('[data-filtro-estado]');
        let selectedState = '';

        function applyCatalogFilters() {
            let visibleCount = 0;

            catalogGrid.querySelectorAll('[data-pet]').forEach((card) => {
                const data = card.dataset;
                const ageInMonths = Number(data.meses || 0);
                const ageInYears = ageInMonths / 12;
                const searchText = (data.nombre + ' ' + data.raza).toLowerCase();
                const searchTerm = searchInput.value.trim().toLowerCase();

                const matchesAge = !ageSelect.value
                    || (ageSelect.value === 'joven' && ageInYears <= 1)
                    || (ageSelect.value === 'adulto' && ageInYears > 1 && ageInYears < 5)
                    || (ageSelect.value === 'senior' && ageInYears >= 5);
                const matchesFilters = (!searchTerm || searchText.includes(searchTerm))
                    && (!speciesSelect.value || data.especie === speciesSelect.value)
                    && (!sizeSelect.value || data.tamano === sizeSelect.value)
                    && matchesAge
                    && (selectedState
                        ? data.estado === selectedState
                        : data.estado !== 'adoptado');

                card.classList.toggle('d-none', !matchesFilters);

                if (matchesFilters) {
                    visibleCount += 1;
                }
            });

            if (countLabel) {
                countLabel.textContent = visibleCount + ' ejemplos visuales (sin datos reales)';
            }

            if (emptyMessage) {
                emptyMessage.classList.toggle('d-none', visibleCount > 0);
            }
        }

        [searchInput, speciesSelect, sizeSelect, ageSelect].forEach((control) => {
            control.addEventListener('input', applyCatalogFilters);
            control.addEventListener('change', applyCatalogFilters);
        });

        stateButtons.forEach((button) => {
            button.addEventListener('click', function () {
                selectedState = button.dataset.filtroEstado;

                stateButtons.forEach((stateButton) => {
                    const isSelected = stateButton === button;
                    stateButton.classList.toggle('btn-primary', isSelected);
                    stateButton.classList.toggle('btn-outline-dark', !isSelected);
                });

                applyCatalogFilters();
            });
        });

        applyCatalogFilters();
    }

    document.querySelectorAll('[data-cambia-estado]').forEach((select) => {
        select.disabled = true;
    });

    /* Gestión de usuarios (Admin): carga del modal de edición y validación de formularios. */
    const editUserModal = document.getElementById('modal-usuario-editar');
    if (editUserModal) {
        document.addEventListener('click', (event) => {
            const target = event.target instanceof Element ? event.target : null;
            const trigger = target ? target.closest('[data-usuario-editar]') : null;
            if (!trigger) {
                return;
            }

            const d = trigger.dataset;
            document.getElementById('editar-id').value = d.id || '';
            document.getElementById('editar-nombres').value = d.nombres || '';
            document.getElementById('editar-apellidos').value = d.apellidos || '';
            document.getElementById('editar-documento').value = d.documento || '';
            document.getElementById('editar-correo').value = d.correo || '';
            document.getElementById('editar-telefono').value = d.telefono || '';
            document.getElementById('editar-direccion').value = d.direccion || '';
            document.getElementById('editar-estado').value = d.estado || 'activo';
            document.getElementById('editar-rol').value = d.rol || 'usuario';
            document.getElementById('editar-password').value = '';
            document.getElementById('editar-confirm-password').value = '';

            const avisoPropio = document.getElementById('editar-aviso-propio');
            if (avisoPropio) {
                avisoPropio.classList.toggle('d-none', d.esPropio !== '1');
            }

            const errorBox = editUserModal.querySelector('[data-form-error]');
            if (errorBox) {
                errorBox.classList.add('d-none');
                errorBox.textContent = '';
            }
        });
    }

    document.querySelectorAll('[data-usuario-form]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const errorBox = form.querySelector('[data-form-error]');
            const showError = (msg) => {
                event.preventDefault();
                if (errorBox) {
                    errorBox.textContent = msg;
                    errorBox.classList.remove('d-none');
                }
            };

            if (errorBox) {
                errorBox.classList.add('d-none');
                errorBox.textContent = '';
            }

            const documento = (form.querySelector('[name="documento"]')?.value || '').trim();
            if (!/^\d{6,12}$/.test(documento)) {
                showError('El número de documento debe contener entre 6 y 12 dígitos numéricos.');
                return;
            }

            const password = form.querySelector('[name="password"]')?.value || '';
            const confirmPassword = form.querySelector('[name="confirm_password"]')?.value || '';
            const passwordRequerida = form.dataset.passwordRequerida === '1';

            if (passwordRequerida || password !== '' || confirmPassword !== '') {
                if (password.length < 8 || password.length > 72) {
                    showError('La contraseña debe tener entre 8 y 72 caracteres.');
                    return;
                }
                if (password !== confirmPassword) {
                    showError('Las contraseñas no coinciden.');
                    return;
                }
            }
        });
    });
})();
