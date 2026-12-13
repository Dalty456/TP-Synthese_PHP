// Demande de confirmation avant l'envoi d'un formulaire sensible (data-confirm)
document.querySelectorAll('form[data-confirm]').forEach(form => {
    form.addEventListener('submit', function (event) {
        if (!window.confirm(this.dataset.confirm)) {
            event.preventDefault();
        }
    });
});
