/**
 * Croulex Main JavaScript
 * Luxury interactions, AJAX helpers, SweetAlert2 wrappers
 */

document.addEventListener('DOMContentLoaded', function () {
    // Newsletter form
    const newsletterForm = document.getElementById('newsletterForm');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', async function (e) {
            e.preventDefault();
            const formData = new FormData(this);
            formData.append('csrf_token', CSRF_TOKEN);

            try {
                const res = await fetch(APP_URL + '/api/newsletter.php', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await res.json();
                if (data.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Welcome to the Circle',
                        text: data.message || 'You have been subscribed successfully.',
                        background: '#1a1a1a',
                        color: '#f5f5f5',
                        confirmButtonColor: '#d4af37'
                    });
                    this.reset();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Oops',
                        text: data.message || 'Subscription failed.',
                        background: '#1a1a1a',
                        color: '#f5f5f5',
                        confirmButtonColor: '#d4af37'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'Error',
                    text: 'Something went wrong. Please try again.',
                    background: '#1a1a1a',
                    color: '#f5f5f5',
                    confirmButtonColor: '#d4af37'
                });
            }
        });
    }
});

/**
 * SweetAlert2 themed helpers
 */
const CroulexAlert = {
    success(title, text = '') {
        return Swal.fire({
            icon: 'success',
            title,
            text,
            background: '#1a1a1a',
            color: '#f5f5f5',
            confirmButtonColor: '#d4af37',
            customClass: { popup: 'swal-croulex' }
        });
    },
    error(title, text = '') {
        return Swal.fire({
            icon: 'error',
            title,
            text,
            background: '#1a1a1a',
            color: '#f5f5f5',
            confirmButtonColor: '#d4af37'
        });
    },
    warning(title, text = '') {
        return Swal.fire({
            icon: 'warning',
            title,
            text,
            background: '#1a1a1a',
            color: '#f5f5f5',
            confirmButtonColor: '#d4af37'
        });
    },
    confirm(title, text = '', confirmText = 'Yes') {
        return Swal.fire({
            icon: 'question',
            title,
            text,
            showCancelButton: true,
            confirmButtonColor: '#d4af37',
            cancelButtonColor: '#6b6b6b',
            confirmButtonText: confirmText,
            background: '#1a1a1a',
            color: '#f5f5f5'
        });
    }
};

/**
 * Add to cart (AJAX)
 */
async function addToCart(productId, quantity = 1) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);
    formData.append('csrf_token', CSRF_TOKEN);

    try {
        const res = await fetch(APP_URL + '/cart/add.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            await CroulexAlert.success('Added to Bag', data.message || 'Item added to your shopping bag.');
            // Update cart badge if present
            const badges = document.querySelectorAll('.badge-count');
            // Simple reload for accuracy
            if (data.cart_count !== undefined) {
                // Could update dynamically
            }
            setTimeout(() => location.reload(), 800);
        } else {
            CroulexAlert.error('Unable to Add', data.message || 'Please try again.');
        }
    } catch (e) {
        CroulexAlert.error('Error', 'Network error. Please try again.');
    }
}

/**
 * Add to wishlist
 */
async function addToWishlist(productId) {
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('csrf_token', CSRF_TOKEN);

    try {
        const res = await fetch(APP_URL + '/user/wishlist-add.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            CroulexAlert.success('Saved', data.message || 'Added to your wishlist.');
            setTimeout(() => location.reload(), 700);
        } else {
            if (data.login_required) {
                CroulexAlert.warning('Login Required', 'Please login to save items to your wishlist.')
                    .then(() => { window.location.href = APP_URL + '/auth/login.php'; });
            } else {
                CroulexAlert.error('Error', data.message || 'Could not add to wishlist.');
            }
        }
    } catch (e) {
        CroulexAlert.error('Error', 'Network error.');
    }
}

/**
 * Remove from cart
 */
async function removeFromCart(itemId) {
    const result = await CroulexAlert.confirm('Remove Item', 'Remove this piece from your bag?', 'Remove');
    if (!result.isConfirmed) return;

    const formData = new FormData();
    formData.append('item_id', itemId);
    formData.append('csrf_token', CSRF_TOKEN);

    try {
        const res = await fetch(APP_URL + '/cart/remove.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            await CroulexAlert.success('Removed', 'Item removed from bag.');
            location.reload();
        } else {
            CroulexAlert.error('Error', data.message);
        }
    } catch (e) {
        CroulexAlert.error('Error', 'Network error.');
    }
}

/**
 * Update cart quantity
 */
async function updateCartQty(itemId, quantity) {
    if (quantity < 1) return;
    const formData = new FormData();
    formData.append('item_id', itemId);
    formData.append('quantity', quantity);
    formData.append('csrf_token', CSRF_TOKEN);

    try {
        const res = await fetch(APP_URL + '/cart/update.php', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        const data = await res.json();
        if (data.success) {
            location.reload();
        } else {
            CroulexAlert.error('Error', data.message);
        }
    } catch (e) {
        CroulexAlert.error('Error', 'Network error.');
    }
}

/**
 * Format money client-side
 */
function formatMoney(amount) {
    return '$' + parseFloat(amount).toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ',');
}
