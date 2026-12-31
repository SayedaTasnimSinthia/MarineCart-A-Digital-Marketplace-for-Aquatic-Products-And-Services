<?php
session_start();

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
    <title>Live Auction Fish Manager — MarineCart</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="index.css?v=<?= time(); ?>">
    <link rel="stylesheet" href="admin-auctions.css?v=<?= time(); ?>">
</head>
<body>

    <header class="navbar">
        <div class="nav-wrapper-full">
            <div class="brand-logo admin-logo-static">
                <i class="fa-solid fa-water"></i>
                <div class="brand-text">Marine<span>Cart</span></div>
            </div>

            <div class="nav-right-cluster">
                <ul class="nav-links">
                    <li><a href="admin-dashboard.php">Dashboard</a></li>
                </ul>

                <div class="nav-actions">
                    <a href="admin-dashboard.php?logout=1" id="adminLogoutBtn" class="btn btn-outline btn-signin">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </header>

    <main class="auction-admin-section">
        <div class="auction-admin-container">

            <div class="auction-admin-header">
                <h1 class="auction-admin-title">Live Auction Fish Manager</h1>
            </div>

            <div class="toolbar-card">
                <div class="toolbar-tabs" role="tablist">
                    <button type="button" class="tab-btn active" data-tab="live">Live Auctions</button>
                    <button type="button" class="tab-btn" data-tab="add">Add New Auction</button>
                    <button type="button" class="tab-btn" data-tab="completed">Completed</button>
                    <button type="button" class="tab-btn" data-tab="cancelled">Cancelled</button>
                </div>

                <div class="toolbar-search">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <input
                        type="text"
                        id="auctionSearchInput"
                        placeholder="Search by Fish Name, Species, Auction ID or Customer Name..."
                        autocomplete="off"
                    >
                </div>
            </div>

            <div id="actionNotice" class="admin-notice is-hidden"></div>

            <section id="listViewSection">
                <div id="auctionsListContainer" class="auctions-list-stack"></div>
            </section>

            <section id="addAuctionSection" class="is-hidden">
                <form id="addAuctionForm" class="add-auction-card" enctype="multipart/form-data" novalidate>
                    <div class="form-card-header">
                        <h2>Launch New 24-Hour Live Fish Auction</h2>
                        <p>Auction duration is fixed at 24 hours from the moment you publish.</p>
                    </div>

                    <div class="form-grid">
                        <div class="form-group">
                            <label for="fishName" class="form-label">Fish Name <span class="req">*</span></label>
                            <input type="text" id="fishName" name="fish_name" class="form-input" placeholder="e.g. Super Red Arowana" required>
                        </div>

                        <div class="form-group">
                            <label for="species" class="form-label">Species <span class="req">*</span></label>
                            <input type="text" id="species" name="species" class="form-input" placeholder="e.g. Scleropages formosus" required>
                        </div>

                        <div class="form-group">
                            <label for="waterType" class="form-label">Water Type <span class="req">*</span></label>
                            <select id="waterType" name="water_type" class="form-input" required>
                                <option value="Freshwater">Freshwater</option>
                                <option value="Saltwater">Saltwater</option>
                                <option value="Brackish">Brackish</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label for="fishSize" class="form-label">Fish Size <span class="req">*</span></label>
                            <input type="text" id="fishSize" name="fish_size" class="form-input" placeholder="e.g. 6 inches" required>
                        </div>

                        <div class="form-group">
                            <label for="startingPrice" class="form-label">Starting Bid (Tk.) <span class="req">*</span></label>
                            <input type="number" id="startingPrice" name="starting_price" class="form-input" min="1" step="0.01" placeholder="e.g. 3500" required>
                        </div>

                        <div class="form-group">
                            <label for="minIncrement" class="form-label">Minimum Bid Increment (Tk.) <span class="req">*</span></label>
                            <input type="number" id="minIncrement" name="min_increment" class="form-input" min="1" step="0.01" value="100" required>
                        </div>

                        <div class="form-group full-width">
                            <label for="fishImage" class="form-label">Fish Photo</label>
                            <input type="file" id="fishImage" name="fish_image" class="form-input file-input" accept="image/*">
                        </div>

                        <div class="form-group full-width">
                            <label for="description" class="form-label">Description &amp; Water Parameters <span class="req">*</span></label>
                            <textarea id="description" name="description" rows="4" class="form-input form-textarea" placeholder="Health details, diet, temperature, pH requirements, and live-arrival notes" required></textarea>
                        </div>
                    </div>

                    <div class="form-actions-row">
                        <button type="submit" id="publishAuctionBtn" class="btn-submit-auction">Launch Auction</button>
                    </div>
                </form>
            </section>

        </div>
    </main>

    <div id="customerDetailModal" class="modal-overlay is-hidden">
        <div class="modal-box">
            <div class="modal-header">
                <h2 id="customerModalTitle">Customer Details</h2>
                <button type="button" id="closeCustomerModalBtn" class="modal-close-btn">&times;</button>
            </div>
            <div id="customerModalBody" class="modal-body"></div>
        </div>
    </div>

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

    <script src="admin-auctions.js?v=<?= time(); ?>"></script>
</body>
</html>