/**
 * Formats numeric text inputs with thousand separators while typing.
 * Input: data-thousands
 */
(function () {
    function digitsOnly(value) {
        return String(value || '').replace(/\D/g, '');
    }

    function withCommas(digits) {
        if (!digits) {
            return '';
        }

        return Number(digits).toLocaleString('en-US');
    }

    document.querySelectorAll('[data-thousands]').forEach(function (input) {
        function format() {
            input.value = withCommas(digitsOnly(input.value));
        }

        format();
        input.addEventListener('input', format);
    });
})();
