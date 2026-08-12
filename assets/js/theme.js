/**
 * Pengaturan tema dari halaman Pengaturan
 */
document.addEventListener('DOMContentLoaded', function () {
    const htmlEl = document.documentElement;
    const choices = document.querySelectorAll('[data-theme-choice]');

    if (!choices.length) return;

    choices.forEach(function (choice) {
        choice.addEventListener('click', function () {
            const next = choice.dataset.themeChoice;
            htmlEl.setAttribute('data-bs-theme', next);

            choices.forEach(function (item) {
                const selected = item.dataset.themeChoice === next;
                item.classList.toggle('btn-pg-green', selected);
                item.classList.toggle('btn-outline-secondary', !selected);
                item.classList.toggle('active', selected);
                item.setAttribute('aria-pressed', selected ? 'true' : 'false');
            });

            document.cookie = 'theme=' + next + ';path=/;max-age=' + (60 * 60 * 24 * 365) + ';SameSite=Lax';
        });
    });
});
