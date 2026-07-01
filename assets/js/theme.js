/**
 * THE GRAND ANTIGRAVITY RESORT - Theme Toggler Script
 */
document.addEventListener('DOMContentLoaded', function() {
    const themeToggleBtn = document.getElementById('theme-toggle');
    
    // Check local storage or system preference
    const savedTheme = localStorage.getItem('theme');
    const systemPrefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
    
    if (savedTheme === 'dark' || (!savedTheme && systemPrefersDark)) {
        document.body.classList.add('dark-mode');
        updateToggleButton(true);
    } else {
        document.body.classList.remove('dark-mode');
        updateToggleButton(false);
    }
    
    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', function() {
            const isDark = document.body.classList.toggle('dark-mode');
            localStorage.setItem('theme', isDark ? 'dark' : 'light');
            updateToggleButton(isDark);
            
            // Sync Chart.js if present
            if (window.Chart) {
                // If dashboard charts exist, reload or update themes
                // (Chart.js can automatically adapt if text colors use CSS variables, or we can trigger page reload/chart update)
            }
        });
    }
    
    function updateToggleButton(isDark) {
        if (!themeToggleBtn) return;
        const icon = themeToggleBtn.querySelector('i');
        if (icon) {
            if (isDark) {
                icon.className = 'fa-solid fa-sun';
                themeToggleBtn.title = 'Switch to Light Mode';
            } else {
                icon.className = 'fa-solid fa-moon';
                themeToggleBtn.title = 'Switch to Dark Mode';
            }
        }
    }
});
