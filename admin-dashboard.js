document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('#adminFooter a').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
        });
    });
});