document.addEventListener('DOMContentLoaded', () => {
    const cartBadge = document.getElementById('cartBadgeCount');
    if (cartBadge) {
        try {
            const cart = JSON.parse(localStorage.getItem('marinecart_cart') || '[]');
            const totalItems = Array.isArray(cart)
                ? cart.reduce((sum, item) => sum + (parseInt(item.qty, 10) || 1), 0)
                : 0;
            cartBadge.textContent = totalItems;
        } catch (err) {
            cartBadge.textContent = '0';
        }
    }

    const logoutBtn = document.getElementById('customerLogoutBtn');
    if (logoutBtn) {
        logoutBtn.addEventListener('click', (e) => {
            if (!confirm('Are you sure you want to log out?')) {
                e.preventDefault();
            }
        });
    }
});