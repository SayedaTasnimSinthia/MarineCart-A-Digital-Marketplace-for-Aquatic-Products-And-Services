<?php
session_start();

if (isset($_GET['logout']) && $_GET['logout'] === '1') {
    $_SESSION = [];
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }
    session_destroy();
    header('Location: login.php');
    exit;
}

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin-login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — MarineCart</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="admin-dashboard.css?v=<?= time(); ?>">
</head>
<body>

    <header class="navbar">
        <div class="nav-wrapper-full">
            <div class="brand-logo admin-logo-static">
                <i class="fa-solid fa-water"></i>
                <div class="brand-text">Marine<span>Cart</span></div>
            </div>

            <div class="nav-actions">
                <a href="admin-dashboard.php" class="admin-nav-link">Dashboard</a>
                <a href="admin-dashboard.php?logout=1" id="adminLogoutBtn" class="btn btn-outline btn-signin">
                    Logout
                </a>
            </div>
        </div>
    </header>

    <main class="admin-section">
        <div class="container">
            <div class="admin-header">
                <h1 class="admin-title">Admin Dashboard</h1>
            </div>

            <div class="admin-grid">
                <a href="admin-auctions.php" class="admin-card">
                    <div class="admin-card-content">
                        <div class="admin-card-heading">
                            <i class="fa-solid fa-gavel"></i>
                            <h3>Live Auction Fish Manager</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right admin-card-arrow"></i>
                </a>

                <a href="admin-products.php" class="admin-card">
                    <div class="admin-card-content">
                        <div class="admin-card-heading">
                            <i class="fa-solid fa-boxes-stacked"></i>
                            <h3>Products &amp; Inventory Manager</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right admin-card-arrow"></i>
                </a>

                <a href="admin-orders.php" class="admin-card">
                    <div class="admin-card-content">
                        <div class="admin-card-heading">
                            <i class="fa-solid fa-truck-fast"></i>
                            <h3>Manage Orders</h3>
                        </div>
                    
                    </div>
                    <i class="fa-solid fa-chevron-right admin-card-arrow"></i>
                </a>

                <a href="admin-consultations.php" class="admin-card">
                    <div class="admin-card-content">
                        <div class="admin-card-heading">
                            <i class="fa-solid fa-calendar-check"></i>
                            <h3>Consultation Schedule Manager</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right admin-card-arrow"></i>
                </a>

                <a href="admin-care-guides.php" class="admin-card">
                    <div class="admin-card-content">
                        <div class="admin-card-heading">
                            <i class="fa-solid fa-book-open"></i>
                            <h3>Manage Aquatic Pet Care Guides</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right admin-card-arrow"></i>
                </a>

                <a href="admin-users.php" class="admin-card">
                    <div class="admin-card-content">
                        <div class="admin-card-heading">
                            <i class="fa-solid fa-users"></i>
                            <h3>Manage Users</h3>
                        </div>
                      
                    </div>
                    <i class="fa-solid fa-chevron-right admin-card-arrow"></i>
                </a>
            </div>
        </div>
    </main>

    <footer id="adminFooter">
        <div class="footer-wrapper-full">
            <div class="footer-brand">
                <a href="index.php" class="brand-logo footer-logo footer-disabled-link">
                    <i class="fa-solid fa-water footer-logo-icon"></i>
                    <div class="brand-text">Marine<span class="footer-logo-span">Cart</span></div>
                </a>
                <p>Your unified destination for ornamental aquatics, commercial farming,</p>
                <p class="footer-desc-spaced">wild watersports gear & sustainably harvested seafood.</p>
                <div class="footer-social-links">
                    <a href="https://www.facebook.com" class="footer-disabled-link"><i class="fa-brands fa-facebook"></i></a>
                    <a href="https://www.instagram.com" class="footer-disabled-link"><i class="fa-brands fa-instagram"></i></a>
                    <a href="https://www.whatsapp.com" class="footer-disabled-link"><i class="fa-brands fa-whatsapp"></i></a>
                </div>
            </div>

            <div class="footer-col">
                <h4>Legal &amp; Support</h4>
                <ul>
                    <li><a href="about.php" class="footer-disabled-link">About</a></li>
                    <li><a href="privacypolicy.php" class="footer-disabled-link">Privacy Policy</a></li>
                    <li><a href="cookiepolicy.php" class="footer-disabled-link">Cookie Policy</a></li>
                    <li><a href="termscondition.php" class="footer-disabled-link">Terms and Conditions</a></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            &copy; MarineCart 2026. All rights reserved.
        </div>
    </footer>

    <script src="admin-dashboard.js?v=<?= time(); ?>"></script>
</body>
</html>