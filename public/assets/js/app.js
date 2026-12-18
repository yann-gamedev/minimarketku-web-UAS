(function () {
    'use strict';

    function dismissAlert(alert) {
        if (alert && alert.parentNode) {
            alert.parentNode.removeChild(alert);
        }
    }

    document.addEventListener('click', function (event) {
        var target = event.target;
        if (!(target instanceof Element)) {
            return;
        }

        var button = target.closest('[data-dismiss-alert]');
        if (!button) {
            return;
        }

        dismissAlert(button.closest('.alert'));
    });

    var autoDismiss = document.querySelectorAll('.alert[data-flash="success"], .alert[data-flash="info"]');
    autoDismiss.forEach(function (alert) {
        window.setTimeout(function () {
            dismissAlert(alert);
        }, 5000);
    });
})();
