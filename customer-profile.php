<?php
session_start();

if (empty($_SESSION['customer_id'])) {
    header('Location: customer-login.php');
    exit;
}

require_once __DIR__ . '/db.php';

$customer_id = (int)$_SESSION['customer_id'];
$success_message = $_SESSION['profile_success'] ?? '';
$error_message = $_SESSION['profile_error'] ?? '';
unset($_SESSION['profile_success'], $_SESSION['profile_error']);

$incomplete_redirect = isset($_GET['incomplete']) && $_GET['incomplete'] === '1';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name      = trim($_POST['full_name'] ?? '');
    $email          = trim($_POST['email'] ?? '');
    $phone          = trim($_POST['phone'] ?? '');
    $alt_phone      = trim($_POST['alt_phone'] ?? '');
    $address        = trim($_POST['address'] ?? '');
    $city           = trim($_POST['city'] ?? '');
    $postal_code    = trim($_POST['postal_code'] ?? '');
    $delivery_notes = trim($_POST['delivery_notes'] ?? '');

    $current_password = $_POST['current_password'] ?? '';
    $new_password     = $_POST['new_password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';

    if ($full_name === '' || $email === '') {
        $_SESSION['profile_error'] = 'Full name and email address are required.';
        header('Location: customer-profile.php');
        exit;
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $_SESSION['profile_error'] = 'Please enter a valid email address.';
        header('Location: customer-profile.php');
        exit;
    }

    if ($phone === '' || $alt_phone === '' || $address === '' || $city === '' || $postal_code === '') {
        $_SESSION['profile_error'] = 'Please complete phone number, alternate phone number, address, city, and postal code.';
        header('Location: customer-profile.php');
        exit;
    }

    if ($phone === $alt_phone) {
        $_SESSION['profile_error'] = 'Alternate phone number must be different from your primary phone number.';
        header('Location: customer-profile.php');
        exit;
    }

    $emailCheck = $conn->prepare("SELECT customer_id FROM customers WHERE email = ? AND customer_id != ?");
    $emailCheck->bind_param("si", $email, $customer_id);
    $emailCheck->execute();
    $emailCheck->store_result();
    if ($emailCheck->num_rows > 0) {
        $emailCheck->close();
        $_SESSION['profile_error'] = 'This email address is already registered to another account.';
        header('Location: customer-profile.php');
        exit;
    }
    $emailCheck->close();

    $changePassword = ($current_password !== '' || $new_password !== '' || $confirm_password !== '');
    $hashedNewPassword = null;

    if ($changePassword) {
        if ($current_password === '' || $new_password === '' || $confirm_password === '') {
            $_SESSION['profile_error'] = 'To change your password, fill in Current Password, New Password, and Confirm New Password.';
            header('Location: customer-profile.php');
            exit;
        }
        if (strlen($new_password) < 6) {
            $_SESSION['profile_error'] = 'New password must be at least 6 characters long.';
            header('Location: customer-profile.php');
            exit;
        }
        if ($new_password !== $confirm_password) {
            $_SESSION['profile_error'] = 'New password and confirmation password do not match.';
            header('Location: customer-profile.php');
            exit;
        }

        $pwStmt = $conn->prepare("SELECT password FROM customers WHERE customer_id = ?");
        $pwStmt->bind_param("i", $customer_id);
        $pwStmt->execute();
        $pwRow = $pwStmt->get_result()->fetch_assoc();
        $pwStmt->close();

        if (!$pwRow || !password_verify($current_password, $pwRow['password'])) {
            $_SESSION['profile_error'] = 'Current password is incorrect.';
            header('Location: customer-profile.php');
            exit;
        }

        $hashedNewPassword = password_hash($new_password, PASSWORD_DEFAULT);
    }

    $conn->begin_transaction();
    try {
        if ($changePassword) {
            $updCustomer = $conn->prepare("UPDATE customers SET full_name = ?, email = ?, password = ? WHERE customer_id = ?");
            if (!$updCustomer) {
                throw new Exception($conn->error);
            }
            $updCustomer->bind_param("sssi", $full_name, $email, $hashedNewPassword, $customer_id);
        } else {
            $updCustomer = $conn->prepare("UPDATE customers SET full_name = ?, email = ? WHERE customer_id = ?");
            if (!$updCustomer) {
                throw new Exception($conn->error);
            }
            $updCustomer->bind_param("ssi", $full_name, $email, $customer_id);
        }

        if (!$updCustomer->execute()) {
            throw new Exception($updCustomer->error);
        }
        $updCustomer->close();

        $profile_completed = 1;
        $upsertProfile = $conn->prepare("
            INSERT INTO customer_profiles
                (customer_id, phone, alt_phone, address, city, postal_code, delivery_notes, profile_completed)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE
                phone = VALUES(phone),
                alt_phone = VALUES(alt_phone),
                address = VALUES(address),
                city = VALUES(city),
                postal_code = VALUES(postal_code),
                delivery_notes = VALUES(delivery_notes),
                profile_completed = VALUES(profile_completed)
        ");
        if (!$upsertProfile) {
            throw new Exception($conn->error);
        }
        $upsertProfile->bind_param(
            "issssssi",
            $customer_id,
            $phone,
            $alt_phone,
            $address,
            $city,
            $postal_code,
            $delivery_notes,
            $profile_completed
        );

        if (!$upsertProfile->execute()) {
            throw new Exception($upsertProfile->error);
        }
        $upsertProfile->close();

        $conn->commit();

        $_SESSION['customer_name'] = $full_name;
        $_SESSION['customer_email'] = $email;
        $_SESSION['profile_completed'] = 1;

        $_SESSION['profile_success'] = 'Your profile has been updated successfully.';
    } catch (Exception $e) {
        $conn->rollback();
        $_SESSION['profile_error'] = 'Could not save profile changes. Please try again.';
    }

    $conn->close();
    header('Location: customer-profile.php');
    exit;
}

$stmt = $conn->prepare("
    SELECT
        c.customer_id,
        c.full_name,
        c.email,
        c.created_at,
        p.phone,
        p.alt_phone,
        p.address,
        p.city,
        p.postal_code,
        p.delivery_notes,
        COALESCE(p.profile_completed, 0) AS profile_completed
    FROM customers c
    LEFT JOIN customer_profiles p ON c.customer_id = p.customer_id
    WHERE c.customer_id = ?
");
$stmt->bind_param("i", $customer_id);
$stmt->execute();
$profile = $stmt->get_result()->fetch_assoc();
$stmt->close();
$conn->close();

if (!$profile) {
    header('Location: customer-dashboard.php?logout=1');
    exit;
}

$is_complete = (
    !empty($profile['full_name']) &&
    !empty($profile['email']) &&
    !empty($profile['phone']) &&
    !empty($profile['alt_phone']) &&
    !empty($profile['address']) &&
    !empty($profile['city']) &&
    !empty($profile['postal_code']) &&
    (int)$profile['profile_completed'] === 1
);

$_SESSION['profile_completed'] = $is_complete ? 1 : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Profile — MarineCart</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="customer-profile.css?v=<?= time(); ?>">
</head>
<body>

    <header class="navbar">
        <div class="nav-wrapper-full">
            <a href="index.php" class="brand-logo">
                <i class="fa-solid fa-water"></i>
                <div class="brand-text">Marine<span>Cart</span></div>
            </a>

            <div class="nav-right-cluster">
                <ul class="nav-links">
                    <li><a href="index.php">Home</a></li>
                    <li><a href="auctions.php">Live Auctions</a></li>
                    <li><a href="shop.php">Shop Marketplace</a></li>
                    <li><a href="guides.php">Care Guides</a></li>
                    <li><a href="consultation.php">Consulting</a></li>
                    <li><a href="contactus.php">Contact Us</a></li>
                    <li><a href="customer-dashboard.php">Dashboard</a></li>
                </ul>

                <div class="nav-actions">
                    <a href="cart.php" class="btn-badge" title="View Cart">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span class="badge-count" id="cartBadgeCount">0</span>
                    </a>
                    <a href="customer-dashboard.php?logout=1" id="customerLogoutBtn" class="btn btn-outline btn-signin">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="profile-section">
        <div class="profile-container">

            <div class="profile-header-box">
                <h1 class="profile-main-title">Manage Profile</h1>
            </div>

            <?php if ($incomplete_redirect && !$is_complete): ?>
            <div class="profile-notice notice-warning">
                Please complete all required contact and delivery fields below before placing an order.
            </div>
            <?php endif; ?>

            <?php if (!empty($success_message)): ?>
            <div class="profile-notice notice-success" id="serverSuccessMsg">
                <?= htmlspecialchars($success_message); ?>
            </div>
            <?php endif; ?>

            <?php if (!empty($error_message)): ?>
            <div class="profile-notice notice-error" id="serverErrorMsg">
                <?= htmlspecialchars($error_message); ?>
            </div>
            <?php endif; ?>

            <div id="clientError" class="profile-notice notice-error" style="display: none;"></div>

            <form action="customer-profile.php" method="POST" class="profile-card" id="profileForm" novalidate>

                <div class="profile-section-heading">
                    <h2>Account Information</h2>
                </div>

                <div class="profile-grid">
                    <div class="form-group">
                        <label for="customerId" class="form-label">Customer ID</label>
                        <input
                            type="text"
                            id="customerId"
                            class="form-input input-readonly"
                            value="MC-<?= str_pad((string)$profile['customer_id'], 5, '0', STR_PAD_LEFT); ?>"
                            readonly
                            disabled
                        >
                    </div>

                    <div class="form-group">
                        <label for="memberSince" class="form-label">Member Since</label>
                        <input
                            type="text"
                            id="memberSince"
                            class="form-input input-readonly"
                            value="<?= date('d M Y', strtotime($profile['created_at'])); ?>"
                            readonly
                            disabled
                        >
                    </div>

                    <div class="form-group">
                        <label for="fullName" class="form-label">Full Name <span class="req">*</span></label>
                        <input
                            type="text"
                            id="fullName"
                            name="full_name"
                            class="form-input"
                            value="<?= htmlspecialchars($profile['full_name']); ?>"
                            placeholder="Enter your full name"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="email" class="form-label">Email Address <span class="req">*</span></label>
                        <input
                            type="email"
                            id="email"
                            name="email"
                            class="form-input"
                            value="<?= htmlspecialchars($profile['email']); ?>"
                            placeholder="Enter your email address"
                            required
                        >
                    </div>
                </div>

                <hr class="profile-divider">

                <div class="profile-section-heading">
                    <h2>Contact &amp; Delivery Details</h2>
                </div>

                <div class="profile-grid">
                    <div class="form-group">
                        <label for="phone" class="form-label">Primary Phone Number <span class="req">*</span></label>
                        <input
                            type="tel"
                            id="phone"
                            name="phone"
                            class="form-input"
                            value="<?= htmlspecialchars($profile['phone'] ?? ''); ?>"
                            placeholder="e.g. 01712345678"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="altPhone" class="form-label">Alternate Phone Number <span class="req">*</span></label>
                        <input
                            type="tel"
                            id="altPhone"
                            name="alt_phone"
                            class="form-input"
                            value="<?= htmlspecialchars($profile['alt_phone'] ?? ''); ?>"
                            placeholder="e.g. 01912345678"
                            required
                        >
                    </div>

                    <div class="form-group full-width">
                        <label for="address" class="form-label">Full Street Address <span class="req">*</span></label>
                        <textarea
                            id="address"
                            name="address"
                            rows="3"
                            class="form-input form-textarea"
                            placeholder="House, Road, Block/Sector, Area"
                            required
                        ><?= htmlspecialchars($profile['address'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="city" class="form-label">City / District <span class="req">*</span></label>
                        <input
                            type="text"
                            id="city"
                            name="city"
                            class="form-input"
                            value="<?= htmlspecialchars($profile['city'] ?? ''); ?>"
                            placeholder="e.g. Dhaka"
                            required
                        >
                    </div>

                    <div class="form-group">
                        <label for="postalCode" class="form-label">Postal Code <span class="req">*</span></label>
                        <input
                            type="text"
                            id="postalCode"
                            name="postal_code"
                            class="form-input"
                            value="<?= htmlspecialchars($profile['postal_code'] ?? ''); ?>"
                            placeholder="e.g. 1207"
                            required
                        >
                    </div>

                    <div class="form-group full-width">
                        <label for="deliveryNotes" class="form-label">Delivery Instructions (Optional)</label>
                        <input
                            type="text"
                            id="deliveryNotes"
                            name="delivery_notes"
                            class="form-input"
                            value="<?= htmlspecialchars($profile['delivery_notes'] ?? ''); ?>"
                            placeholder="e.g. Call before arrival for live fish delivery"
                        >
                    </div>
                </div>

                <hr class="profile-divider">

                <div class="profile-section-heading">
                    <h2>Change Password</h2>
                </div>

                <div class="profile-grid">
                    <div class="form-group full-width">
                        <label for="currentPassword" class="form-label">Current Password</label>
                        <input
                            type="password"
                            id="currentPassword"
                            name="current_password"
                            class="form-input"
                            placeholder="Enter current password"
                            autocomplete="current-password"
                        >
                    </div>

                    <div class="form-group">
                        <label for="newPassword" class="form-label">New Password</label>
                        <input
                            type="password"
                            id="newPassword"
                            name="new_password"
                            class="form-input"
                            placeholder="Minimum 6 characters"
                            autocomplete="new-password"
                        >
                    </div>

                    <div class="form-group">
                        <label for="confirmPassword" class="form-label">Confirm New Password</label>
                        <input
                            type="password"
                            id="confirmPassword"
                            name="confirm_password"
                            class="form-input"
                            placeholder="Re-enter new password"
                            autocomplete="new-password"
                        >
                    </div>
                </div>

                <div class="form-btn-box">
                    <button type="submit" class="btn-profile-submit">Save Profile Changes</button>
                </div>
            </form>
        </div>
    </main>

    <footer>
        <div class="footer-wrapper-full">
            <div class="footer-brand">
                <a href="index.php" class="brand-logo footer-logo">
                    <i class="fa-solid fa-water footer-logo-icon"></i>
                    <div class="brand-text">Marine<span class="footer-logo-span">Cart</span></div>
                </a>
                <p>Your unified destination for ornamental aquatics, commercial farming,</p>
                <p class="footer-desc-spaced">wild watersports gear & sustainably harvested seafood.</p>
                <div class="footer-social-links">
                    <a href="https://www.facebook.com" target="_blank"><i class="fa-brands fa-facebook"></i></a>
                    <a href="https://www.instagram.com" target="_blank"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://www.whatsapp.com" target="_blank"><i class="fa-brands fa-whatsapp"></i></a>
                </div>
            </div>

            <div class="footer-col">
                <h4>Legal &amp; Support</h4>
                <ul>
                    <li><a href="about.php">About</a></li>
                    <li><a href="privacypolicy.php">Privacy Policy</a></li>
                    <li><a href="cookiepolicy.php">Cookie Policy</a></li>
                    <li><a href="termscondition.php">Terms and Conditions</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            &copy; MarineCart 2026. All rights reserved.
        </div>
    </footer>

    <script src="customer-profile.js?v=<?= time(); ?>"></script>
</body>
</html>