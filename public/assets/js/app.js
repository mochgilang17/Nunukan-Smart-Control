(function () {
    'use strict';

    const sidebar = document.getElementById('appSidebar');
    const backdrop = document.getElementById('sidebarBackdrop');
    const toggle = document.getElementById('sidebarToggle');

    function closeSidebar() {
        if (!sidebar) return;
        sidebar.classList.remove('open');
        if (backdrop) backdrop.classList.remove('show');
    }

    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            sidebar.classList.toggle('open');
            if (backdrop) backdrop.classList.toggle('show');
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', closeSidebar);
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth >= 992) closeSidebar();
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            const message = form.getAttribute('data-confirm') || 'Apakah Anda yakin ingin melanjutkan?';
            if (!window.confirm(message)) {
                event.preventDefault();
            }
        });
    });

    document.querySelectorAll('.alert-dismissible').forEach(function (alert) {
        window.setTimeout(function () {
            const instance = bootstrap.Alert.getOrCreateInstance(alert);
            instance.close();
        }, 9000);
    });

    function setupTableScrollHints() {
        document.querySelectorAll('.table-wrap').forEach(function (wrap) {
            const update = function () {
                const previous = wrap.previousElementSibling;
                const hasHint = previous && previous.classList.contains('table-scroll-hint');
                const scrollable = wrap.scrollWidth > wrap.clientWidth + 4;

                if (scrollable && !hasHint) {
                    const hint = document.createElement('div');
                    hint.className = 'table-scroll-hint';
                    hint.innerHTML = '<span>Geser tabel untuk melihat kolom lainnya</span><span class="arrow" aria-hidden="true">&rarr;</span>';
                    wrap.parentNode.insertBefore(hint, wrap);
                } else if (!scrollable && hasHint) {
                    previous.remove();
                }

                wrap.classList.toggle('is-scrollable', scrollable);
            };

            update();
            window.addEventListener('resize', update);
        });
    }

    setupTableScrollHints();

    const weightForm = document.getElementById('weightForm');
    if (weightForm) {
        const inputs = weightForm.querySelectorAll('input[data-weight]');
        const totalTarget = weightForm.querySelector('[data-weight-total]');

        function refreshWeightTotal() {
            let total = 0;
            inputs.forEach(function (input) {
                total += parseFloat(input.value || '0');
            });

            if (totalTarget) {
                totalTarget.textContent = total.toLocaleString('id-ID', {
                    minimumFractionDigits: 2,
                    maximumFractionDigits: 2,
                }) + '%';
                totalTarget.classList.toggle('text-danger', Math.abs(total - 100) > 0.01);
                totalTarget.classList.toggle('text-success', Math.abs(total - 100) <= 0.01);
            }
        }

        inputs.forEach(function (input) {
            input.addEventListener('input', refreshWeightTotal);
        });

        refreshWeightTotal();
    }

    document.querySelectorAll('[data-details-toggle]').forEach(function (button) {
        button.addEventListener('click', function () {
            const target = document.querySelector(button.getAttribute('data-details-toggle'));

            if (!target) return;

            const willOpen = button.dataset.open !== 'true';

            target.querySelectorAll('details').forEach(function (details) {
                details.open = willOpen;
            });

            button.dataset.open = willOpen ? 'true' : 'false';

            const label = button.querySelector('[data-details-label]');
            if (label) {
                label.textContent = willOpen
                    ? (button.getAttribute('data-label-open') || 'Tutup semua rincian')
                    : (button.getAttribute('data-label-closed') || 'Buka semua rincian');
            }
        });
    });

    // Sinkronisasi ketua tim pada form survei berdasarkan tim penanggung jawab.
    const teamSelect = document.getElementById('team_id');
    const leaderSelect = document.getElementById('leader_id');
    if (teamSelect && leaderSelect) {
        const leaderMap = JSON.parse(teamSelect.dataset.leaders || '{}');
        teamSelect.addEventListener('change', function () {
            const leaderId = leaderMap[teamSelect.value];
            if (leaderId) {
                leaderSelect.value = String(leaderId);
            }
        });
    }
})();
