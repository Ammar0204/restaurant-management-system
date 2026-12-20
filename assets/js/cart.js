/**
 * Spice Garden — Interactive Shopping Cart (AJAX + Server-Validated Prices)
 *
 * All cart mutations are sent to /api/cart.php with the CSRF token.
 * The server queries MySQL for real item prices & availability and returns
 * the authoritative subtotal, delivery fee, and grand total.
 */
(function () {
    'use strict';

    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
    const baseMeta = document.querySelector('meta[name="base-url"]');
    const csrfToken = csrfMeta ? csrfMeta.getAttribute('content') : '';
    const baseUrl = baseMeta ? baseMeta.getAttribute('content') : '';
    const apiUrl = `${baseUrl}/api/cart.php`;

    function formatLkr(amount) {
        const num = Number(amount || 0);
        return 'LKR ' + num.toLocaleString('en-LK', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    function updateNavBadge(count) {
        const badge = document.getElementById('navCartCount');
        if (badge) {
            badge.textContent = String(count);
        }
    }

    async function cartRequest(payload) {
        const res = await fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify(payload),
        });

        const data = await res.json();
        if (!res.ok || !data.ok) {
            throw new Error(data.error || 'Could not update your cart.');
        }
        return data;
    }

    // 1. Add-to-Cart buttons across Homepage, Menu, and Food Details
    document.addEventListener('click', async (e) => {
        const btn = e.target.closest('.js-add-to-cart');
        if (!btn) return;

        e.preventDefault();
        const itemId = parseInt(btn.getAttribute('data-item-id') || '0', 10);
        if (!itemId) return;

        let qty = 1;
        const qtySelector = btn.getAttribute('data-qty-input');
        if (qtySelector) {
            const input = document.querySelector(qtySelector);
            if (input) {
                qty = Math.max(1, Math.min(50, parseInt(input.value || '1', 10) || 1));
            }
        }

        btn.classList.add('is-loading');
        btn.disabled = true;

        try {
            const data = await cartRequest({ action: 'add', item_id: itemId, quantity: qty });
            updateNavBadge(data.cart.item_count);
            if (window.showToast) {
                window.showToast(data.message || 'Added to your cart!');
            }
        } catch (err) {
            if (window.showToast) {
                window.showToast(err.message, 'error');
            }
        } finally {
            btn.classList.remove('is-loading');
            btn.disabled = false;
        }
    });

    // 2. Quantity stepper on Food Details page
    document.querySelectorAll('.js-detail-qty-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const input = document.getElementById('detailQuantity');
            if (!input) return;
            const delta = parseInt(btn.getAttribute('data-delta') || '0', 10);
            const next = Math.max(1, Math.min(50, (parseInt(input.value || '1', 10) || 1) + delta));
            input.value = String(next);
        });
    });

    // 3. Cart Page Live Controls (Increase, Decrease, Remove, Clear)
    const cartContainer = document.getElementById('cartPageRoot');
    if (cartContainer) {
        function syncCartDom(cart) {
            updateNavBadge(cart.item_count);

            const subtotalEl = document.getElementById('cartSubtotal');
            const deliveryEl = document.getElementById('cartDeliveryFee');
            const totalEl = document.getElementById('cartGrandTotal');
            const countEl = document.getElementById('cartItemsCount');
            const noticeEl = document.getElementById('cartDeliveryNotice');

            if (subtotalEl) subtotalEl.textContent = formatLkr(cart.subtotal);
            if (deliveryEl) {
                deliveryEl.textContent = cart.delivery_fee > 0
                    ? formatLkr(cart.delivery_fee)
                    : 'FREE';
            }
            if (totalEl) totalEl.textContent = formatLkr(cart.total);
            if (countEl) countEl.textContent = String(cart.item_count);

            if (noticeEl) {
                const threshold = Number(noticeEl.getAttribute('data-threshold') || 5000);
                if (cart.free_delivery) {
                    noticeEl.className = 'alert alert-success';
                    noticeEl.innerHTML = '<i class="fa-solid fa-truck-fast"></i><span>You unlocked <strong>FREE Delivery</strong> on this order!</span>';
                } else {
                    const rem = Math.max(0, threshold - Number(cart.subtotal || 0));
                    noticeEl.className = 'alert alert-info';
                    noticeEl.innerHTML = `<i class="fa-solid fa-circle-info"></i><span>Add <strong>${formatLkr(rem)}</strong> more for FREE Colombo delivery!</span>`;
                }
            }

            if (!cart.items || cart.items.length === 0) {
                window.location.reload();
                return;
            }

            const existingIds = new Set(cart.items.map((item) => String(item.id)));
            cartContainer.querySelectorAll('.cart-item[data-item-id]').forEach((row) => {
                const rowId = row.getAttribute('data-item-id');
                if (!existingIds.has(rowId)) {
                    row.remove();
                }
            });

            cart.items.forEach((item) => {
                const row = cartContainer.querySelector(`.cart-item[data-item-id="${item.id}"]`);
                if (!row) return;
                const qtyInput = row.querySelector('.js-cart-qty-input');
                const lineTotal = row.querySelector('.js-cart-line-total');
                if (qtyInput) qtyInput.value = String(item.quantity);
                if (lineTotal) lineTotal.textContent = formatLkr(item.line_total);
            });
        }

        cartContainer.addEventListener('click', async (e) => {
            const qtyBtn = e.target.closest('.js-cart-qty-btn');
            if (qtyBtn) {
                const row = qtyBtn.closest('.cart-item');
                if (!row) return;
                const itemId = parseInt(row.getAttribute('data-item-id') || '0', 10);
                const input = row.querySelector('.js-cart-qty-input');
                const currentQty = parseInt(input ? input.value : '1', 10) || 1;
                const delta = parseInt(qtyBtn.getAttribute('data-delta') || '0', 10);
                const newQty = currentQty + delta;

                if (newQty <= 0) {
                    const ok = await window.confirmAction('Remove this item from your shopping cart?', 'Remove Item');
                    if (!ok) return;
                }

                try {
                    const data = await cartRequest({ action: 'update', item_id: itemId, quantity: Math.max(0, newQty) });
                    syncCartDom(data.cart);
                } catch (err) {
                    window.showToast(err.message, 'error');
                }
                return;
            }

            const removeBtn = e.target.closest('.js-cart-remove');
            if (removeBtn) {
                const row = removeBtn.closest('.cart-item');
                if (!row) return;
                const itemId = parseInt(row.getAttribute('data-item-id') || '0', 10);
                const ok = await window.confirmAction('Remove this item from your shopping cart?', 'Remove Item');
                if (!ok) return;

                try {
                    const data = await cartRequest({ action: 'remove', item_id: itemId });
                    syncCartDom(data.cart);
                    window.showToast('Item removed from cart.');
                } catch (err) {
                    window.showToast(err.message, 'error');
                }
                return;
            }

            const clearBtn = e.target.closest('.js-cart-clear');
            if (clearBtn) {
                const ok = await window.confirmAction('Clear all items from your shopping cart?', 'Clear Cart');
                if (!ok) return;

                try {
                    const data = await cartRequest({ action: 'clear' });
                    syncCartDom(data.cart);
                } catch (err) {
                    window.showToast(err.message, 'error');
                }
            }
        });
    }
})();

