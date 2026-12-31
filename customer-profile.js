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

    const profileForm = document.getElementById('profileForm');
    const clientError = document.getElementById('clientError');
    const serverError = document.getElementById('serverErrorMsg');

    function showError(msg) {
        if (!clientError) return;
        clientError.textContent = msg;
        clientError.style.display = 'block';
        clientError.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    if (profileForm) {
        profileForm.addEventListener('submit', (e) => {
            if (clientError) {
                clientError.style.display = 'none';
                clientError.textContent = '';
            }
            if (serverError) {
                serverError.style.display = 'none';
            }

            const fullName = document.getElementById('fullName').value.trim();
            const email = document.getElementById('email').value.trim();
            const phone = document.getElementById('phone').value.trim();
            const altPhone = document.getElementById('altPhone').value.trim();
            const address = document.getElementById('address').value.trim();
            const city = document.getElementById('city').value.trim();
            const postalCode = document.getElementById('postalCode').value.trim();

            const currentPass = document.getElementById('currentPassword').value;
            const newPass = document.getElementById('newPassword').value;
            const confirmPass = document.getElementById('confirmPassword').value;

            if (!fullName || !email || !phone || !altPhone || !address || !city || !postalCode) {
                e.preventDefault();
                showError('Please fill in all required (*) fields to complete your profile.');
                return;
            }

            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!emailRegex.test(email)) {
                e.preventDefault();
                showError('Please enter a valid email address.');
                return;
            }

            const phoneRegex = /^[0-9+\-\s()]{7,20}$/;
            if (!phoneRegex.test(phone) || !phoneRegex.test(altPhone)) {
                e.preventDefault();
                showError('Please enter valid phone numbers.');
                return;
            }

            if (phone === altPhone) {
                e.preventDefault();
                showError('Alternate phone number must be different from your primary phone number.');
                return;
            }

            if (currentPass || newPass || confirmPass) {
                if (!currentPass || !newPass || !confirmPass) {
                    e.preventDefault();
                    showError('To change your password, complete Current Password, New Password, and Confirm New Password.');
                    return;
                }
                if (newPass.length < 6) {
                    e.preventDefault();
                    showError('New password must be at least 6 characters long.');
                    return;
                }
                if (newPass !== confirmPass) {
                    e.preventDefault();
                    showError('New password and confirmation password do not match.');
                }
            }
        });
    }
});