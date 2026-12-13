// Feuille d'émargement : bouton d'impression (pas de script en ligne dans les vues)
document.querySelectorAll('[data-imprimer]').forEach((bouton) => {
    bouton.addEventListener('click', () => window.print());
});
