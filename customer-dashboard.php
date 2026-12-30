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
    header('Location: index.php');
    exit;
}

if (empty($_SESSION['customer_id'])) {
    header('Location: customer-login.php');
    exit;
}

$customer_name = $_SESSION['customer_name'] ?? 'Customer';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Dashboard — MarineCart</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="customer-dashboard.css?v=<?= time(); ?>">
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
                    <a href="customer-dashboard.php?logout=1" id="customerLogoutBtn" class="btn btn-outline btn-signin"> 
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="dashboard-section">
        <div class="container">
            <div class="dashboard-header">
                <h1 class="dashboard-title">Customer Dashboard</h1>
                <p class="dashboard-welcome">Welcome back, <span><?= htmlspecialchars($customer_name); ?></span></p>
            </div>

            <div class="dashboard-grid">
                <a href="customer-profile.php" class="dashboard-card">
                    <div class="dashboard-card-content">
                        <div class="dashboard-card-heading">
                            <i class="fa-solid fa-user-pen"></i>
                            <h3>Manage Profile</h3>
                        </div>
                        
                    </div>
                    <i class="fa-solid fa-chevron-right dashboard-card-arrow"></i>
                </a>

                <a href="customer-orders.php" class="dashboard-card">
                    <div class="dashboard-card-content">
                        <div class="dashboard-card-heading">
                            <i class="fa-solid fa-box-open"></i>
                            <h3>Manage Orders</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right dashboard-card-arrow"></i>
                </a>

                <a href="cart.php" class="dashboard-card">
                    <div class="dashboard-card-content">
                        <div class="dashboard-card-heading">
                            <i class="fa-solid fa-cart-shopping"></i>
                            <h3>Shopping Cart</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right dashboard-card-arrow"></i>
                </a>

                <a href="auctions.php" class="dashboard-card">
                    <div class="dashboard-card-content">
                        <div class="dashboard-card-heading">
                            <i class="fa-solid fa-gavel"></i>
                            <h3>Live Auctions &amp; Bids</h3>
                        </div>
                      
                    </div>
                    <i class="fa-solid fa-chevron-right dashboard-card-arrow"></i>
                </a>

                <a href="customer-bookings.php" class="dashboard-card">
                    <div class="dashboard-card-content">
                        <div class="dashboard-card-heading">
                            <i class="fa-solid fa-calendar-check"></i>
                            <h3>Manage Bookings</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right dashboard-card-arrow"></i>
                </a>

                <a href="customer-reviews.php" class="dashboard-card">
                    <div class="dashboard-card-content">
                        <div class="dashboard-card-heading">
                            <i class="fa-solid fa-star"></i>
                            <h3>Add &amp; Manage Reviews</h3>
                        </div>
                       
                    </div>
                    <i class="fa-solid fa-chevron-right dashboard-card-arrow"></i>
                </a>
            </div>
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

    <script src="customer-dashboard.js?v=<?= time(); ?>"></script>
</body>
</html>