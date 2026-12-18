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

    // Filter kategori langsung mengirim form saat pilihan berubah.
    document.querySelectorAll('select[data-auto-submit]').forEach(function (select) {
        select.addEventListener('change', function () {
            if (select.form) {
                select.form.submit();
            }
        });
    });

    // Modal konfirmasi hapus produk.
    var dialog = document.getElementById('dialog-hapus-produk');
    var form = document.getElementById('form-hapus-produk');
    var title = document.getElementById('dialog-hapus-judul');

    if (dialog && form && title && typeof dialog.showModal === 'function') {
        document.addEventListener('click', function (event) {
            var target = event.target;
            if (!(target instanceof Element)) {
                return;
            }

            var opener = target.closest('[data-hapus-produk]');
            if (!opener) {
                return;
            }

            var id = opener.getAttribute('data-id') || '';
            var nama = opener.getAttribute('data-nama') || '';
            if (!/^\d+$/.test(id)) {
                return;
            }

            form.setAttribute('action', '/produk/' + id + '/hapus');
            title.textContent = 'Hapus produk ' + nama + '?';
            dialog.showModal();

            var cancel = dialog.querySelector('[data-modal-close]');
            if (cancel) {
                cancel.focus();
            }
        });

        dialog.addEventListener('click', function (event) {
            if (event.target === dialog) {
                dialog.close();
            }
        });

        dialog.querySelectorAll('[data-modal-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                dialog.close();
            });
        });
    }

    // Modal konfirmasi hapus transaksi.
    var dialogTrx = document.getElementById('dialog-hapus-transaksi');
    if (dialogTrx && typeof dialogTrx.showModal === 'function') {
        document.querySelectorAll('[data-hapus-transaksi]').forEach(function (opener) {
            opener.addEventListener('click', function () {
                dialogTrx.showModal();

                var cancel = dialogTrx.querySelector('[data-modal-close]');
                if (cancel) {
                    cancel.focus();
                }
            });
        });

        dialogTrx.addEventListener('click', function (event) {
            if (event.target === dialogTrx) {
                dialogTrx.close();
            }
        });

        dialogTrx.querySelectorAll('[data-modal-close]').forEach(function (button) {
            button.addEventListener('click', function () {
                dialogTrx.close();
            });
        });
    }

    // Tombol cetak pada halaman struk.
    document.querySelectorAll('[data-print]').forEach(function (button) {
        button.addEventListener('click', function () {
            window.print();
        });
    });
})();
