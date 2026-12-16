<script>
(function () {
    var toggles = document.querySelectorAll('[data-password-toggle]');

    Array.prototype.forEach.call(toggles, function (button) {
        if (button.dataset.passwordReady === 'true') {
            return;
        }

        var input = document.getElementById(button.getAttribute('data-password-toggle'));

        if (!input) {
            return;
        }

        button.dataset.passwordReady = 'true';

        button.addEventListener('click', function () {
            var show = input.type === 'password';

            input.type = show ? 'text' : 'password';
            button.setAttribute('aria-pressed', String(show));
            button.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            button.classList.toggle('is-visible', show);
        });
    });
})();
</script>
