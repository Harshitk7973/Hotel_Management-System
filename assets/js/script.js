/**
 * THE GRAND ANTIGRAVITY RESORT - Core UI Interactive Script
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // --- Mobile Menu Toggle ---
    const mobileMenuBtn = document.getElementById('mobile-menu-btn');
    const navMenu = document.getElementById('nav-menu');

    if (mobileMenuBtn && navMenu) {
        mobileMenuBtn.addEventListener('click', function() {
            mobileMenuBtn.classList.toggle('active');
            navMenu.classList.toggle('active');
        });
    }

    // --- Mobile Navigation Dropdown Toggle ---
    const dropdowns = document.querySelectorAll('.dropdown');
    dropdowns.forEach(dropdown => {
        const toggle = dropdown.querySelector('.dropdown-toggle');
        if (toggle) {
            toggle.addEventListener('click', function(e) {
                if (window.innerWidth <= 768) {
                    e.preventDefault();
                    dropdown.classList.toggle('active');
                }
            });
        }
    });

    // --- Header Scroll Effect ---
    const mainHeader = document.querySelector('.main-header');
    if (mainHeader) {
        window.addEventListener('scroll', function() {
            if (window.scrollY > 50) {
                mainHeader.classList.add('scrolled');
            } else {
                mainHeader.classList.remove('scrolled');
            }
        });
    }

    // --- Auto-dismiss Alerts after 5 seconds ---
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(100%)';
            alert.style.transition = 'all 0.5s ease';
            setTimeout(() => {
                alert.remove();
            }, 500);
        }, 5000);
    });

});

// --- Password Visibility Toggle ---
window.togglePasswordVisibility = function(inputId, iconId) {
    const passwordInput = document.getElementById(inputId);
    const toggleIcon = document.getElementById(iconId);
    if (passwordInput && toggleIcon) {
        if (passwordInput.type === 'password') {
            passwordInput.type = 'text';
            toggleIcon.classList.remove('fa-eye');
            toggleIcon.classList.add('fa-eye-slash');
        } else {
            passwordInput.type = 'password';
            toggleIcon.classList.remove('fa-eye-slash');
            toggleIcon.classList.add('fa-eye');
        }
    }
};

// --- Reusable Global Toast Notification ---
window.showToast = function(message, type = 'info') {
    let container = document.querySelector('.notifications-container');
    if (!container) {
        container = document.createElement('div');
        container.className = 'notifications-container';
        document.body.appendChild(container);
    }
    
    const alert = document.createElement('div');
    alert.className = `alert alert-${type} alert-dismissible fade show`;
    alert.role = 'alert';
    
    // Choose appropriate FontAwesome icon based on type
    let iconClass = 'fa-circle-info';
    if (type === 'success') iconClass = 'fa-circle-check';
    else if (type === 'danger') iconClass = 'fa-circle-exclamation';
    else if (type === 'warning') iconClass = 'fa-triangle-exclamation';
    
    alert.innerHTML = `
        <span><i class="fa-solid ${iconClass}"></i> ${message}</span>
        <button type="button" class="btn-close" onclick="dismissAlert(this)">&times;</button>
    `;
    
    container.appendChild(alert);
    
    // Auto-dismiss after 4 seconds with smooth slide and fade transitions
    setTimeout(() => {
        alert.style.transition = 'all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1)';
        alert.style.opacity = '0';
        alert.style.transform = 'translateX(110%)';
        setTimeout(() => {
            alert.remove();
        }, 500);
    }, 4000);
};

// Global alert dismisser with smooth transitions
window.dismissAlert = function(button) {
    const alert = button.parentElement;
    alert.style.transition = 'all 0.5s cubic-bezier(0.25, 0.8, 0.25, 1)';
    alert.style.opacity = '0';
    alert.style.transform = 'translateX(110%)';
    setTimeout(() => {
        alert.remove();
    }, 500);
};
