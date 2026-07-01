/**
 * THE GRAND ANTIGRAVITY RESORT - Interactive Booking Calculator
 */

document.addEventListener('DOMContentLoaded', function() {
    
    const checkInInput = document.getElementById('check_in');
    const checkOutInput = document.getElementById('check_out');
    const pricePerNightInput = document.getElementById('price_per_night');
    
    const summaryNights = document.getElementById('summary-nights');
    const summaryNightsLabel = document.getElementById('summary-nights-label');
    const summarySubtotal = document.getElementById('summary-subtotal');
    const summaryTotal = document.getElementById('summary-total');
    
    // Set minimum check-in date to today
    if (checkInInput) {
        const today = new Date().toISOString().split('T')[0];
        checkInInput.min = today;
        
        checkInInput.addEventListener('change', function() {
            // Check-out must be at least 1 day after check-in
            const nextDay = new Date(checkInInput.value);
            nextDay.setDate(nextDay.getDate() + 1);
            checkOutInput.min = nextDay.toISOString().split('T')[0];
            
            if (checkOutInput.value && checkOutInput.value <= checkInInput.value) {
                checkOutInput.value = checkOutInput.min;
            }
            calculateBookingCost();
        });
    }

    if (checkOutInput) {
        checkOutInput.addEventListener('change', calculateBookingCost);
    }

    function calculateBookingCost() {
        if (!checkInInput || !checkOutInput || !pricePerNightInput) return;
        
        const checkInVal = checkInInput.value;
        const checkOutVal = checkOutInput.value;
        const pricePerNight = parseFloat(pricePerNightInput.value);

        if (checkInVal && checkOutVal && pricePerNight) {
            const checkInDate = new Date(checkInVal);
            const checkOutDate = new Date(checkOutVal);
            
            // Calculate difference in milliseconds
            const timeDiff = checkOutDate.getTime() - checkInDate.getTime();
            // Convert to days
            const nights = Math.ceil(timeDiff / (1000 * 3600 * 24));

            if (nights > 0) {
                const subtotal = pricePerNight * nights;
                const total = subtotal; // Can add tax/service fees if needed

                // Update DOM text
                if (summaryNights) summaryNights.innerText = nights;
                if (summaryNightsLabel) summaryNightsLabel.innerText = `${nights} Night${nights > 1 ? 's' : ''}`;
                
                if (window.convertPrice) {
                    const convSubtotal = window.convertPrice(subtotal);
                    const convTotal = window.convertPrice(total);
                    if (summarySubtotal) summarySubtotal.innerText = convSubtotal.formatted;
                    if (summaryTotal) summaryTotal.innerText = convTotal.formatted;
                } else {
                    if (summarySubtotal) summarySubtotal.innerText = `$${subtotal.toFixed(2)}`;
                    if (summaryTotal) summaryTotal.innerText = `$${total.toFixed(2)}`;
                }
            } else {
                resetSummary();
            }
        } else {
            resetSummary();
        }
    }

    // Expose calculateBookingCost to window so currency switcher can access it
    window.calculateBookingCost = calculateBookingCost;

    function resetSummary() {
        let symbol = '$';
        const savedCurrency = localStorage.getItem('currency') || 'USD';
        if (typeof currencyConfig !== 'undefined' && currencyConfig[savedCurrency]) {
            symbol = currencyConfig[savedCurrency].symbol;
        }
        if (summaryNights) summaryNights.innerText = '0';
        if (summaryNightsLabel) summaryNightsLabel.innerText = '0 Nights';
        if (summarySubtotal) summarySubtotal.innerText = symbol + '0.00';
        if (summaryTotal) summaryTotal.innerText = symbol + '0.00';
    }

    // --- Payment Option Selectors ---
    const paymentOptions = document.querySelectorAll('.payment-method-option');
    paymentOptions.forEach(option => {
        option.addEventListener('click', function() {
            paymentOptions.forEach(o => o.classList.remove('active'));
            this.classList.add('active');
            
            const radioBtn = this.querySelector('.payment-radio');
            if (radioBtn) {
                radioBtn.checked = true;
            }
        });
    });

});
