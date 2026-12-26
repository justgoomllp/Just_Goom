/**
 * Stops browsers from filling saved emails/passwords into [data-no-autofill] fields.
 * Browsers often ignore autocomplete="off" on login forms but never fill a readonly
 * field, so each field stays readonly until the visitor actually uses it.
 */
(function () {
    'use strict';

    var LOCK = 'data-autofill-locked';

    function unlock(field) {
        if (field && field.hasAttribute && field.hasAttribute(LOCK)) {
            field.removeAttribute(LOCK);
            field.readOnly = false;
        }
    }

    document.querySelectorAll('input[data-no-autofill]').forEach(function (field) {
        if (field.readOnly || field.disabled) {
            return;
        }
        field.setAttribute(LOCK, '1');
        field.readOnly = true;
    });

    // Do not use autofocus on these fields: focus unlocks them.
    ['pointerdown', 'mousedown', 'touchstart', 'focusin', 'keydown'].forEach(function (type) {
        document.addEventListener(type, function (event) {
            unlock(event.target);
        }, true);
    });

    // Readonly fields skip the browser's "required" check, so unlock before submitting.
    document.addEventListener('click', function (event) {
        var button = event.target.closest && event.target.closest('button, input[type="submit"]');
        if (button && button.form && button.type === 'submit') {
            button.form.querySelectorAll('[' + LOCK + ']').forEach(unlock);
        }
    }, true);
})();
