(function () {
    'use strict';

    var dialog = document.getElementById('stock-delete-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    var forms = document.querySelectorAll('form.stock-delete-form');
    if (!forms.length) {
        return;
    }

    var pendingForm = null;
    var lastTrigger = null;
    var nameTarget = dialog.querySelector('[data-stock-dialog-name]');
    var confirmButton = dialog.querySelector('[data-stock-dialog-confirm]');

    for (var i = 0; i < forms.length; i++) {
        forms[i].removeAttribute('onsubmit');
        forms[i].addEventListener('submit', function (event) {
            event.preventDefault();
            pendingForm = this;
            lastTrigger = event.submitter || this.querySelector('button[type="submit"]');

            if (nameTarget) {
                nameTarget.textContent = this.getAttribute('data-product-name') || 'ini';
            }

            if (!dialog.open) {
                dialog.showModal();
            }
        });
    }

    if (confirmButton) {
        confirmButton.addEventListener('click', function () {
            var formToSubmit = pendingForm;
            pendingForm = null;

            if (dialog.open) {
                dialog.close('confirm');
            }

            if (formToSubmit) {
                formToSubmit.submit();
            }
        });
    }

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            dialog.close('cancel');
        }
    });

    dialog.addEventListener('cancel', function () {
        pendingForm = null;
    });

    dialog.addEventListener('close', function () {
        pendingForm = null;

        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }

        lastTrigger = null;
    });
}());
