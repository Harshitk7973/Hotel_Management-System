/**
 * THE GRAND ANTIGRAVITY RESORT - Wishlist Toggler Script
 */
document.addEventListener('DOMContentLoaded', function() {
    
    // Attach event listeners to all wishlist toggler buttons
    document.querySelectorAll('.wishlist-toggle').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            
            const roomId = this.getAttribute('data-room-id');
            const icon = this.querySelector('i');
            
            if (!roomId) return;
            
            // Call endpoint
            fetch(window.BASE_URL + 'user/toggle-wishlist.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'room_id=' + encodeURIComponent(roomId) + '&csrf_token=' + encodeURIComponent(window.CSRF_TOKEN || '')
            })
            .then(res => res.json())
            .then(data => {
                if (data.status === 'added') {
                    this.classList.add('active');
                    if (icon) {
                        icon.className = 'fa-solid fa-heart';
                        icon.style.color = '#ef4444';
                    }
                    showToast('Room added to wishlist!', 'success');
                } else if (data.status === 'removed') {
                    this.classList.remove('active');
                    if (icon) {
                        icon.className = 'fa-regular fa-heart';
                        icon.style.color = '';
                    }
                    showToast('Room removed from wishlist.', 'info');
                    
                    // If we are on the wishlist page, remove the card dynamically
                    const card = this.closest('.room-card');
                    if (card && window.location.pathname.includes('wishlist.php')) {
                        card.style.opacity = '0';
                        setTimeout(() => {
                            card.remove();
                            // Check if wishlist is empty
                            const grid = document.querySelector('.rooms-grid');
                            if (grid && grid.children.length === 0) {
                                window.location.reload();
                            }
                        }, 400);
                    }
                } else if (data.status === 'unauthorized') {
                    showToast('Please log in to save favorites.', 'warning');
                    setTimeout(() => {
                        window.location.href = window.BASE_URL + 'auth/login.php';
                    }, 1500);
                } else {
                    showToast(data.message || 'Error updating wishlist', 'danger');
                }
            })
            .catch(err => {
                console.error('Wishlist error:', err);
                showToast('Connection error. Please try again.', 'danger');
            });
        });
    });

});
