document.addEventListener('DOMContentLoaded', () => {
    const tabButtons = document.querySelectorAll('.tab-btn');
    const searchInput = document.getElementById('auctionSearchInput');
    const listViewSection = document.getElementById('listViewSection');
    const addAuctionSection = document.getElementById('addAuctionSection');
    const auctionsListContainer = document.getElementById('auctionsListContainer');
    const addAuctionForm = document.getElementById('addAuctionForm');
    const actionNotice = document.getElementById('actionNotice');
    const customerDetailModal = document.getElementById('customerDetailModal');
    const customerModalTitle = document.getElementById('customerModalTitle');
    const customerModalBody = document.getElementById('customerModalBody');
    const closeCustomerModalBtn = document.getElementById('closeCustomerModalBtn');

    let currentTab = 'live';
    let searchTimer = null;
    let countdownInterval = null;
    let serverOffsetSeconds = 0;

    document.querySelectorAll('#adminFooter a').forEach((link) => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            e.stopPropagation();
        });
    });

    function showNotice(message, type) {
        if (!actionNotice) return;
        actionNotice.textContent = message;
        actionNotice.className = 'admin-notice ' + (type === 'error' ? 'notice-error' : 'notice-success');
        actionNotice.classList.remove('is-hidden');
        actionNotice.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }

    function hideNotice() {
        if (actionNotice) {
            actionNotice.classList.add('is-hidden');
        }
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatMoney(val) {
        return 'Tk.' + Number(val || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatCustomerId(id) {
        if (!id) return 'N/A';
        return 'MC-' + String(id).padStart(5, '0');
    }

    function formatOrderId(id) {
        if (!id) return '';
        return '#ORD-' + String(id).padStart(5, '0');
    }

    function formatCountdown(secondsLeft) {
        if (secondsLeft <= 0) return '00h 00m 00s';
        const hrs = Math.floor(secondsLeft / 3600);
        const mins = Math.floor((secondsLeft % 3600) / 60);
        const secs = secondsLeft % 60;
        return (
            String(hrs).padStart(2, '0') + 'h ' +
            String(mins).padStart(2, '0') + 'm ' +
            String(secs).padStart(2, '0') + 's'
        );
    }

    function getEmptyMessage(status) {
        if (status === 'live') return 'No live auctions are currently running.';
        if (status === 'completed') return 'No completed auctions found.';
        return 'No cancelled auctions found.';
    }

    function getDeliveryBadgeClass(status) {
        const s = String(status || 'Pending').toLowerCase();
        if (s === 'processing') return 'delivery-processing';
        if (s === 'shipped') return 'delivery-shipped';
        if (s === 'delivered') return 'delivery-delivered';
        if (s === 'cancelled') return 'delivery-cancelled';
        return 'delivery-pending';
    }

    function startCountdowns() {
        if (countdownInterval) clearInterval(countdownInterval);
        const tick = () => {
            const nowSec = Math.floor(Date.now() / 1000) + serverOffsetSeconds;
            let expiredFound = false;

            document.querySelectorAll('.live-countdown').forEach((el) => {
                const endTs = parseInt(el.getAttribute('data-end'), 10);
                const diff = endTs - nowSec;
                if (diff <= 0) {
                    el.textContent = 'Expired';
                    expiredFound = true;
                } else {
                    el.textContent = formatCountdown(diff);
                }
            });

            if (expiredFound && currentTab === 'live') {
                clearInterval(countdownInterval);
                loadAuctions('live', searchInput.value.trim());
            }
        };
        tick();
        countdownInterval = setInterval(tick, 1000);
    }

    function buildBiddersSection(bids) {
        const list = Array.isArray(bids) ? bids : [];
        if (list.length === 0) {
            return `
                <div class="bidders-list-box">
                    <h4>All Bidders &amp; Bid Amounts (0)</h4>
                    <p class="auction-meta-line">No bids have been placed on this auction yet.</p>
                </div>
            `;
        }

        const rowsHtml = list.map((b, idx) => {
            const rowClass = idx === 0 ? 'bidder-row-top' : '';
            const contact = b.bidder_phone || b.bidder_email || 'N/A';
            return `
                <tr class="${rowClass}">
                    <td>#${idx + 1}</td>
                    <td>${formatCustomerId(b.customer_id)}</td>
                    <td>
                        <button type="button" class="bidder-table-link" data-customer-id="${b.customer_id}">
                            ${escapeHtml(b.bidder_name)}
                        </button>
                    </td>
                    <td>${escapeHtml(contact)}</td>
                    <td class="bid-amount-cell">${formatMoney(b.bid_amount)}</td>
                    <td>${escapeHtml(b.bid_time)}</td>
                </tr>
            `;
        }).join('');

        return `
            <div class="bidders-list-box">
                <h4>All Bidders &amp; Bid Amounts (${list.length})</h4>
                <div class="bidders-table-wrap">
                    <table class="bidders-table">
                        <thead>
                            <tr>
                                <th>Rank</th>
                                <th>Customer ID</th>
                                <th>Bidder Name</th>
                                <th>Contact</th>
                                <th>Bid Amount</th>
                                <th>Bid Time</th>
                            </tr>
                        </thead>
                        <tbody>${rowsHtml}</tbody>
                    </table>
                </div>
            </div>
        `;
    }

    function buildAuctionCard(a) {
        const displayPrice = Number(a.bid_count) > 0 ? a.current_bid : a.starting_price;
        const priceLabel = Number(a.bid_count) > 0 ? 'Current Highest Bid' : 'Starting Bid';

        const bidderHtml = a.highest_bidder_id && a.winner_name
            ? `<button type="button" class="bidder-link-btn" data-customer-id="${a.highest_bidder_id}">${escapeHtml(a.winner_name)}</button>`
            : `<span class="metric-value">No bids yet</span>`;

        const thumbHtml = a.image_path
            ? `<img src="${escapeHtml(a.image_path)}" alt="${escapeHtml(a.fish_name)}" class="auction-thumb">`
            : `<div class="auction-thumb-placeholder">No Image</div>`;

        const biddersSection = buildBiddersSection(a.bids);

        let extraSection = '';
        let deliverySection = '';
        let actionsBar = '';

        if (a.status === 'completed') {
            if (a.highest_bidder_id) {
                extraSection = `
                    <div class="winner-details-box">
                        <h4>Winning Customer Details</h4>
                        <div class="winner-info-grid">
                            <div class="winner-field">
                                <span class="wf-label">Customer ID</span>
                                <span class="wf-val">${formatCustomerId(a.highest_bidder_id)}</span>
                            </div>
                            <div class="winner-field">
                                <span class="wf-label">Full Name</span>
                                <span class="wf-val">${escapeHtml(a.winner_name)}</span>
                            </div>
                            <div class="winner-field">
                                <span class="wf-label">Email Address</span>
                                <span class="wf-val">${escapeHtml(a.winner_email || 'N/A')}</span>
                            </div>
                            <div class="winner-field">
                                <span class="wf-label">Primary Phone</span>
                                <span class="wf-val">${escapeHtml(a.winner_phone || 'N/A')}</span>
                            </div>
                            <div class="winner-field">
                                <span class="wf-label">Alternate Phone</span>
                                <span class="wf-val">${escapeHtml(a.winner_alt_phone || 'N/A')}</span>
                            </div>
                            <div class="winner-field">
                                <span class="wf-label">City &amp; Postal Code</span>
                                <span class="wf-val">${escapeHtml(a.winner_city || 'N/A')} - ${escapeHtml(a.winner_postal_code || 'N/A')}</span>
                            </div>
                            <div class="winner-field full-span">
                                <span class="wf-label">Delivery Address</span>
                                <span class="wf-val">${escapeHtml(a.winner_address || 'N/A')}</span>
                            </div>
                            <div class="winner-field full-span">
                                <span class="wf-label">Delivery Notes</span>
                                <span class="wf-val">${escapeHtml(a.winner_delivery_notes || 'None')}</span>
                            </div>
                        </div>
                    </div>
                `;

                if (a.order_id) {
                    const trackingText = a.tracking_number
                        ? `<span>Tracking: <strong>${escapeHtml(a.tracking_number)}</strong></span>`
                        : '';
                    deliverySection = `
                        <div class="order-delivery-box">
                            <div class="delivery-meta">
                                <span>Order: <strong>${formatOrderId(a.order_id)}</strong></span>
                                <span>Delivery Status: <span class="delivery-pill ${getDeliveryBadgeClass(a.order_status)}">${escapeHtml(a.order_status)}</span></span>
                                ${trackingText}
                            </div>
                            <a href="admin-orders.php?order_id=${a.order_id}" class="btn-action btn-manage-order">Manage Delivery in Orders</a>
                        </div>
                    `;
                } else {
                    actionsBar = `
                        <div class="auction-actions-bar">
                            <button type="button" class="btn-action btn-confirm-order" data-confirm-order-id="${a.auction_id}">Confirm Order to Highest Bidder</button>
                        </div>
                    `;
                }
            } else {
                extraSection = `
                    <div class="winner-details-box">
                        <h4>Auction Result</h4>
                        <p class="auction-meta-line">This 24-hour auction ended with no bids placed.</p>
                    </div>
                `;
            }
        } else if (a.status === 'live') {
            actionsBar = `
                <div class="auction-actions-bar">
                    <button type="button" class="btn-action btn-complete" data-complete-id="${a.auction_id}">Complete Now</button>
                    <button type="button" class="btn-action btn-cancel-auction" data-cancel-id="${a.auction_id}">Cancel Auction</button>
                </div>
            `;
        }

        const timeMetric = a.status === 'live'
            ? `<span class="metric-value metric-timer live-countdown" data-end="${a.end_timestamp}">Calculating...</span>`
            : `<span class="metric-value">${escapeHtml(a.end_time)}</span>`;

        const timeLabel = a.status === 'live' ? 'Time Remaining (24h)' : 'Ended At';

        return `
            <article class="auction-item-card">
                <div class="auction-item-top">
                    ${thumbHtml}
                    <div class="auction-main-info">
                        <div class="auction-title-row">
                            <div>
                                <h3>${escapeHtml(a.fish_name)} <span class="auction-id-tag">#AUC-${String(a.auction_id).padStart(4, '0')}</span></h3>
                            </div>
                        </div>
                        <div class="auction-meta-line">
                            Species: ${escapeHtml(a.species)} | Water: ${escapeHtml(a.water_type)} | Size: ${escapeHtml(a.fish_size)}
                        </div>
                        <p class="auction-desc">${escapeHtml(a.description)}</p>
                    </div>
                </div>

                <div class="auction-metrics-grid">
                    <div class="metric-box">
                        <span class="metric-label">${priceLabel}</span>
                        <span class="metric-value">${formatMoney(displayPrice)}</span>
                    </div>
                    <div class="metric-box">
                        <span class="metric-label">Total Bids / Increment</span>
                        <span class="metric-value">${Number(a.bid_count)} bids (+${formatMoney(a.min_increment)})</span>
                    </div>
                    <div class="metric-box">
                        <span class="metric-label">Leading Bidder</span>
                        ${bidderHtml}
                    </div>
                    <div class="metric-box">
                        <span class="metric-label">${timeLabel}</span>
                        ${timeMetric}
                    </div>
                </div>

                ${biddersSection}
                ${extraSection}
                ${deliverySection}
                ${actionsBar}
            </article>
        `;
    }

    async function loadAuctions(status, search) {
        auctionsListContainer.innerHTML = '<div class="empty-state-card">Loading auctions...</div>';
        try {
            const url = `auction-api.php?action=list&status=${encodeURIComponent(status)}&search=${encodeURIComponent(search || '')}`;
            const res = await fetch(url);
            const data = await res.json();

            if (data.status !== 'success' || !data.auctions || data.auctions.length === 0) {
                auctionsListContainer.innerHTML = `<div class="empty-state-card">${getEmptyMessage(status)}</div>`;
                return;
            }

            serverOffsetSeconds = Number(data.server_time) - Math.floor(Date.now() / 1000);
            auctionsListContainer.innerHTML = data.auctions.map(buildAuctionCard).join('');
            if (status === 'live') {
                startCountdowns();
            }
        } catch (err) {
            auctionsListContainer.innerHTML = `<div class="empty-state-card">${getEmptyMessage(status)}</div>`;
        }
    }

    async function openCustomerDetails(customerId) {
        customerModalTitle.textContent = 'Customer Details';
        customerModalBody.innerHTML = '<p>Loading customer information...</p>';
        customerDetailModal.classList.remove('is-hidden');

        try {
            const res = await fetch(`auction-api.php?action=customer_details&customer_id=${encodeURIComponent(customerId)}`);
            const data = await res.json();

            if (data.status !== 'success' || !data.customer) {
                customerModalBody.innerHTML = `<p>${escapeHtml(data.message || 'Customer details could not be loaded.')}</p>`;
                return;
            }

            const c = data.customer;
            customerModalTitle.textContent = `${c.full_name} (${formatCustomerId(c.customer_id)})`;
            customerModalBody.innerHTML = `
                <div class="winner-info-grid">
                    <div class="winner-field">
                        <span class="wf-label">Customer ID</span>
                        <span class="wf-val">${formatCustomerId(c.customer_id)}</span>
                    </div>
                    <div class="winner-field">
                        <span class="wf-label">Full Name</span>
                        <span class="wf-val">${escapeHtml(c.full_name)}</span>
                    </div>
                    <div class="winner-field">
                        <span class="wf-label">Email Address</span>
                        <span class="wf-val">${escapeHtml(c.email)}</span>
                    </div>
                    <div class="winner-field">
                        <span class="wf-label">Primary Phone</span>
                        <span class="wf-val">${escapeHtml(c.phone || 'Not provided')}</span>
                    </div>
                    <div class="winner-field">
                        <span class="wf-label">Alternate Phone</span>
                        <span class="wf-val">${escapeHtml(c.alt_phone || 'Not provided')}</span>
                    </div>
                    <div class="winner-field">
                        <span class="wf-label">Member Since</span>
                        <span class="wf-val">${escapeHtml(c.created_at)}</span>
                    </div>
                    <div class="winner-field">
                        <span class="wf-label">City / District</span>
                        <span class="wf-val">${escapeHtml(c.city || 'Not provided')}</span>
                    </div>
                    <div class="winner-field">
                        <span class="wf-label">Postal Code</span>
                        <span class="wf-val">${escapeHtml(c.postal_code || 'Not provided')}</span>
                    </div>
                    <div class="winner-field full-span">
                        <span class="wf-label">Full Street Address</span>
                        <span class="wf-val">${escapeHtml(c.address || 'Not provided')}</span>
                    </div>
                    <div class="winner-field full-span">
                        <span class="wf-label">Delivery Instructions</span>
                        <span class="wf-val">${escapeHtml(c.delivery_notes || 'None')}</span>
                    </div>
                </div>
            `;
        } catch (err) {
            customerModalBody.innerHTML = '<p>Failed to load customer details.</p>';
        }
    }

    async function handleCancelAuction(auctionId) {
        if (!confirm('Are you sure you want to cancel this live auction?')) return;

        const formData = new FormData();
        formData.append('action', 'cancel');
        formData.append('auction_id', auctionId);

        try {
            const res = await fetch('auction-api.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                showNotice(data.message, 'success');
                loadAuctions(currentTab, searchInput.value.trim());
            } else {
                showNotice(data.message || 'Failed to cancel auction.', 'error');
            }
        } catch (err) {
            showNotice('Network error while cancelling auction.', 'error');
        }
    }

    async function handleCompleteNow(auctionId) {
        if (!confirm('End this live auction now and finalize the current highest bidder?')) return;

        const formData = new FormData();
        formData.append('action', 'complete_now');
        formData.append('auction_id', auctionId);

        try {
            const res = await fetch('auction-api.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                showNotice(data.message, 'success');
                loadAuctions(currentTab, searchInput.value.trim());
            } else {
                showNotice(data.message || 'Failed to complete auction.', 'error');
            }
        } catch (err) {
            showNotice('Network error while completing auction.', 'error');
        }
    }

    async function handleConfirmOrder(auctionId) {
        if (!confirm('Confirm this auction order for the highest bidder and send it to Manage Orders?')) return;

        const formData = new FormData();
        formData.append('action', 'confirm_order');
        formData.append('auction_id', auctionId);

        try {
            const res = await fetch('auction-api.php', { method: 'POST', body: formData });
            const data = await res.json();
            if (data.status === 'success') {
                showNotice(data.message, 'success');
                loadAuctions(currentTab, searchInput.value.trim());
            } else {
                showNotice(data.message || 'Failed to confirm order.', 'error');
            }
        } catch (err) {
            showNotice('Network error while confirming order.', 'error');
        }
    }

    function switchTab(tab) {
        currentTab = tab;
        hideNotice();

        tabButtons.forEach((btn) => {
            btn.classList.toggle('active', btn.getAttribute('data-tab') === tab);
        });

        if (tab === 'add') {
            listViewSection.classList.add('is-hidden');
            addAuctionSection.classList.remove('is-hidden');
            searchInput.disabled = true;
            searchInput.value = '';
        } else {
            addAuctionSection.classList.add('is-hidden');
            listViewSection.classList.remove('is-hidden');
            searchInput.disabled = false;
            loadAuctions(tab, searchInput.value.trim());
        }
    }

    tabButtons.forEach((btn) => {
        btn.addEventListener('click', () => switchTab(btn.getAttribute('data-tab')));
    });

    searchInput.addEventListener('input', () => {
        if (currentTab === 'add') return;
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            loadAuctions(currentTab, searchInput.value.trim());
        }, 250);
    });

    auctionsListContainer.addEventListener('click', (e) => {
        const customerBtn = e.target.closest('[data-customer-id]');
        if (customerBtn) {
            openCustomerDetails(customerBtn.getAttribute('data-customer-id'));
            return;
        }
        const confirmOrderBtn = e.target.closest('[data-confirm-order-id]');
        if (confirmOrderBtn) {
            handleConfirmOrder(confirmOrderBtn.getAttribute('data-confirm-order-id'));
            return;
        }
        const cancelBtn = e.target.closest('[data-cancel-id]');
        if (cancelBtn) {
            handleCancelAuction(cancelBtn.getAttribute('data-cancel-id'));
            return;
        }
        const completeBtn = e.target.closest('[data-complete-id]');
        if (completeBtn) {
            handleCompleteNow(completeBtn.getAttribute('data-complete-id'));
        }
    });

    if (addAuctionForm) {
        addAuctionForm.addEventListener('submit', async (e) => {
            e.preventDefault();
            hideNotice();

            const formData = new FormData(addAuctionForm);
            formData.append('action', 'create');

            try {
                const res = await fetch('auction-api.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.status === 'success') {
                    addAuctionForm.reset();
                    switchTab('live');
                    showNotice(data.message, 'success');
                } else {
                    showNotice(data.message || 'Please check all fields and try again.', 'error');
                }
            } catch (err) {
                showNotice('Failed to create auction. Please try again.', 'error');
            }
        });
    }

    if (closeCustomerModalBtn) {
        closeCustomerModalBtn.addEventListener('click', () => {
            customerDetailModal.classList.add('is-hidden');
        });
    }

    if (customerDetailModal) {
        customerDetailModal.addEventListener('click', (e) => {
            if (e.target === customerDetailModal) {
                customerDetailModal.classList.add('is-hidden');
            }
        });
    }

    loadAuctions('live', '');
});