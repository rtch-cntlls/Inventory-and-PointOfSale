(function () {
    document.addEventListener('DOMContentLoaded', function () {
        const tabButtons = document.querySelectorAll('[data-settings-tab]');
        const panels     = document.querySelectorAll('[data-settings-panel]');

        function activateTab(tabName) {
            tabButtons.forEach(function (btn) {
                const isMatch = btn.getAttribute('data-settings-tab') === tabName;
                btn.classList.toggle('is-active', isMatch);
                btn.setAttribute('aria-selected', isMatch ? 'true' : 'false');
            });

            panels.forEach(function (panel) {
                const isMatch = panel.getAttribute('data-settings-panel') === tabName;
                panel.classList.toggle('d-none', !isMatch);
            });

            if (window.history && window.history.replaceState) {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tabName);
                window.history.replaceState({}, '', url.toString());
            }
        }

        tabButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                const tabName = btn.getAttribute('data-settings-tab') || 'store';
                activateTab(tabName);
            });
        });

        const accountForm = document.getElementById('accountSettingsForm');
        if (accountForm) {
            accountForm.addEventListener('submit', function (e) {
                const newPass     = document.getElementById('newPasswordInput');
                const confirmPass = document.getElementById('confirmPasswordInput');
                if (!newPass || !confirmPass) return;

                if (newPass.value !== '' || confirmPass.value !== '') {
                    if (newPass.value.length < 8) {
                        e.preventDefault();
                        newPass.focus();
                        return;
                    }
                    if (newPass.value !== confirmPass.value) {
                        e.preventDefault();
                        confirmPass.focus();
                    }
                }
            });
        }
    });
})();
