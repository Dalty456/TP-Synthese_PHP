// Lignes du tableau : survol et clic vers la page de détail (URL dans data-href)
document.querySelectorAll('.ds-table tbody tr.clickable-row').forEach(row => {
    row.addEventListener('mouseenter', function () {
        this.style.backgroundColor = '#e8f5e9';
    });
    row.addEventListener('mouseleave', function () {
        this.style.backgroundColor = '';
    });
    row.addEventListener('click', function () {
        window.location = this.dataset.href;
    });
});
