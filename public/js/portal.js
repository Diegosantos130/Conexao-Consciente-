document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-toggle-reply]').forEach(function (button) {
        button.addEventListener('click', function () {
            var target = document.getElementById(button.getAttribute('data-toggle-reply'));
            if (target) {
                target.classList.toggle('d-none');
                var field = target.querySelector('textarea');
                if (!target.classList.contains('d-none') && field) field.focus();
            }
        });
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (event) {
            var message = form.getAttribute('data-confirm') || 'Confirmar esta ação?';
            if (!window.confirm(message)) event.preventDefault();
        });
    });

    document.querySelectorAll('input[type="file"][multiple]').forEach(function (input) {
        input.addEventListener('change', function () {
            if (input.files && input.files.length > 5) {
                window.alert('Selecione no máximo cinco arquivos.');
                input.value = '';
            }
        });
    });
});
