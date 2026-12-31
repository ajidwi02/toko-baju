(function () {
    'use strict';

    if (!document.querySelector || !document.addEventListener) {
        return;
    }

    var root = document.querySelector('.pform-page[data-pform-root]');
    if (!root) {
        return;
    }

    var dialog = document.getElementById('pform-delete-dialog');
    if (!dialog || typeof dialog.showModal !== 'function') {
        return;
    }

    var forms = root.querySelectorAll('form.pform-confirm-form');
    if (!forms.length) {
        return;
    }

    var dialogTitle = document.getElementById('pform-dialog-title');
    var dialogName = dialog.querySelector('[data-pform-dialog-name]');
    var cancelButton = dialog.querySelector('[data-pform-cancel]');
    var confirmButton = dialog.querySelector('[data-pform-confirm]');
    var activeForm = null;
    var lastTrigger = null;

    function closeDialog() {
        if (typeof dialog.close === 'function') {
            dialog.close('cancel');
        } else {
            dialog.removeAttribute('open');
        }
    }

    function openDialog(form, submitter) {
        activeForm = form;
        lastTrigger = submitter || document.activeElement || null;

        if (dialogTitle) {
            dialogTitle.textContent = form.getAttribute('data-pform-title') || 'Hapus item?';
        }

        if (dialogName) {
            dialogName.textContent = form.getAttribute('data-pform-name') || '';
            dialogName.hidden = !dialogName.textContent;
        }

        if (!dialog.open) {
            try {
                dialog.showModal();
            } catch (error) {
                activeForm = null;
                form.submit();
            }
        }
    }

    function bindForm(form) {
        form.removeAttribute('onsubmit');
        form.addEventListener('submit', function (event) {
            event.preventDefault();
            openDialog(form, event.submitter || null);
        });
    }

    for (var i = 0; i < forms.length; i++) {
        bindForm(forms[i]);
    }

    if (cancelButton) {
        cancelButton.addEventListener('click', function () {
            closeDialog();
        });
    }

    if (confirmButton) {
        confirmButton.addEventListener('click', function () {
            var formToSubmit = activeForm;
            activeForm = null;

            if (formToSubmit) {
                formToSubmit.submit();
            }

            if (dialog.open) {
                closeDialog();
            }
        });
    }

    dialog.addEventListener('click', function (event) {
        if (event.target === dialog) {
            closeDialog();
        }
    });

    dialog.addEventListener('close', function () {
        activeForm = null;

        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }

        lastTrigger = null;
    });
}());
