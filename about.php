<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us — MarineCart</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css">
    <link rel="stylesheet" href="about.css">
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
                    <?php if (!empty($_SESSION['customer_id'])): ?>
                        <li><a href="customer-dashboard.php">Dashboard</a></li>
                    <?php endif; ?>
                </ul>

                <div class="nav-actions">
                    <a href="cart.php" class="btn-badge" title="View Cart">
                        <i class="fa-solid fa-cart-shopping"></i>
                        <span class="badge-count" id="cartBadgeCount">0</span>
                    </a>
                    <?php if (!empty($_SESSION['customer_id'])): ?>
                        <a href="customer-dashboard.php?logout=1" class="btn btn-outline btn-signin">Logout</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline btn-signin">Register / Login</a>
                    <?php endif; ?>
                </div>
            </div>
    </header>

    <main class="about-section">
        <div class="container">
            <div class="about-header">
                <h1 class="about-title">About Us</h1>
            </div>

            <div class="about-card">
               
                <p>
                    MarineCart was established to solve the chronic supply chain issues faced by aquatic hobbyists, commercial fish breeders and marine life enthusiasts across Bangladesh. By bridging the gap between ethical breeders, aquaculture hatcheries and retail aquarists, we ensure verified species health alongside nationwide temperature-controlled logistics.
                </p>
                <p>
                    From rare freshwater specimens and live coral colonies to heavy-duty aquaculture equipment, our platform provides direct bidding auctions, fixed price catalog shopping and on-demand professional water auditing.
                </p>
                <p>
                    To maintain the highest standards of specimen vitality, every aquatic organism undergoes strict quarantine protocols involving preventative isolation, biological parameter testing and pathogen checks prior to inventory intake.
                </p>
                <p>
                    Orders are delivered nationwide utilizing pressurized oxygen sealing, temperature-regulating thermal heat packs and insulated custom styrofoam casing to safeguard a stable microclimate throughout road or air transit.
                </p>
                <p>
                    Every operation is guided by certified marine biologists and seasoned aquarists on staff, offering specialized diagnostic care routines, personalized consultation and custom tank setup blueprints.
                </p>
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
                <h4>Legal & Support</h4>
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

</body>
</html>