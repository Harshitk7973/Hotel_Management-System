/**
 * THE GRAND ANTIGRAVITY RESORT - Multi-Currency Switcher Script
 */
const currencyConfig = {
    'USD': { symbol: '$', rate: 1.0, name: 'USD' },
    'EUR': { symbol: '€', rate: 0.92, name: 'EUR' },
    'GBP': { symbol: '£', rate: 0.79, name: 'GBP' }
};

document.addEventListener('DOMContentLoaded', function() {
    const currencySelect = document.getElementById('currency-select');
    
    function applyCurrency(curr) {
        const config = currencyConfig[curr] || currencyConfig['USD'];
        
        // Find all elements with data-price attribute
        document.querySelectorAll('[data-price]').forEach(el => {
            const usdPrice = parseFloat(el.getAttribute('data-price'));
            if (!isNaN(usdPrice)) {
                const converted = usdPrice * config.rate;
                const formatted = config.symbol + converted.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                
                // Check if we need to append "/ night" or other details
                const suffix = el.getAttribute('data-price-suffix') || '';
                el.innerHTML = formatted + suffix;
            }
        });
        
        // Update any input values that track price per night
        const pricePerNightInput = document.getElementById('price_per_night');
        if (pricePerNightInput) {
            const usdBase = parseFloat(pricePerNightInput.getAttribute('data-base-price') || pricePerNightInput.value);
        }
    }

    // Check saved currency or default to USD
    const savedCurrency = localStorage.getItem('currency') || 'USD';
    if (currencySelect) {
        currencySelect.value = savedCurrency;
    }
    
    applyCurrency(savedCurrency);
    
    if (currencySelect) {
        currencySelect.addEventListener('change', function() {
            const selectedCurrency = this.value;
            localStorage.setItem('currency', selectedCurrency);
            applyCurrency(selectedCurrency);
            
            // If calculator is active, recalculate stay subtotal
            if (typeof window.calculateBookingCost === 'function') {
                window.calculateBookingCost();
            }
        });
    }
    
    window.convertPrice = function(usdAmount) {
        const activeCurr = localStorage.getItem('currency') || 'USD';
        const config = currencyConfig[activeCurr] || currencyConfig['USD'];
        return {
            amount: (parseFloat(usdAmount) * config.rate).toFixed(2),
            symbol: config.symbol,
            formatted: config.symbol + (parseFloat(usdAmount) * config.rate).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 })
        };
    };
});
