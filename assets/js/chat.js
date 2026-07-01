/**
 * THE GRAND ANTIGRAVITY RESORT - Mock Live Chat Concierge Widget
 */
document.addEventListener('DOMContentLoaded', function() {
    
    // Create Chat Widget HTML structure dynamically
    const chatWidgetHtml = `
        <!-- Floating Chat Trigger -->
        <div id="live-chat-trigger" style="position: fixed; bottom: 30px; right: 30px; width: 60px; height: 60px; border-radius: 50%; background: var(--gradient-gold); color: var(--bg-tertiary); display: flex; align-items: center; justify-content: center; font-size: 1.5rem; cursor: pointer; box-shadow: var(--shadow-premium); z-index: 9999; transition: var(--transition-smooth);">
            <i class="fa-solid fa-comments"></i>
        </div>

        <!-- Chat Container Window -->
        <div id="live-chat-window" style="display: none; position: fixed; bottom: 105px; right: 30px; width: 350px; height: 450px; background: var(--card-bg); backdrop-filter: blur(20px); -webkit-backdrop-filter: blur(20px); border: 1px solid var(--border-gold); border-radius: var(--border-radius-lg); box-shadow: var(--shadow-premium); z-index: 9999; flex-direction: column; overflow: hidden; transition: var(--transition-smooth);">
            <!-- Chat Header -->
            <div style="background: var(--gradient-blue); color: #ffffff; padding: 15px 20px; display: flex; justify-content: space-between; align-items: center;">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <div style="width: 10px; height: 10px; background: var(--success); border-radius: 50%; animation: pulse 2s infinite;"></div>
                    <div>
                        <h4 style="font-size: 0.95rem; font-weight: 600; margin: 0; font-family: var(--font-body);">Aria</h4>
                        <span style="font-size: 0.7rem; opacity: 0.85;">Resort Concierge</span>
                    </div>
                </div>
                <i class="fa-solid fa-xmark" id="close-chat-btn" style="cursor: pointer; font-size: 1.1rem; opacity: 0.8; transition: opacity 0.3s;"></i>
            </div>

            <!-- Chat Messages Log -->
            <div id="chat-messages-log" style="flex-grow: 1; padding: 20px; overflow-y: auto; display: flex; flex-direction: column; gap: 15px;">
                <!-- Initial Welcome message -->
                <div style="align-self: flex-start; background: var(--bg-primary); border: 1px solid var(--border-light); color: var(--text-primary); padding: 10px 15px; border-radius: 15px 15px 15px 0; max-width: 80%; font-size: 0.85rem; box-shadow: 0 4px 6px rgba(0,0,0,0.02);">
                    Greetings! I am Aria, your personal luxury concierge. How may I elevate your stay at Sanctuary today?
                </div>
            </div>

            <!-- Typing indicator -->
            <div id="chat-typing-indicator" style="display: none; align-self: flex-start; margin-left: 20px; margin-bottom: 10px; background: var(--bg-primary); padding: 8px 12px; border-radius: 12px; font-size: 0.75rem; color: var(--text-muted);">
                Aria is typing<span class="dots">...</span>
            </div>

            <!-- Chat Input Form -->
            <form id="chat-input-form" style="border-top: 1px solid var(--border-light); padding: 12px 15px; display: flex; gap: 10px; background: var(--bg-secondary);">
                <input type="text" id="chat-user-message-input" placeholder="Type your inquiry here..." autocomplete="off" style="flex-grow: 1; background: var(--input-bg); color: var(--text-primary); border: 1px solid var(--border-light); border-radius: 30px; padding: 8px 15px; font-size: 0.85rem; outline: none;">
                <button type="submit" style="background: var(--gradient-gold); border: none; width: 35px; height: 35px; border-radius: 50%; display: flex; align-items: center; justify-content: center; color: var(--bg-tertiary); cursor: pointer; transition: transform 0.3s;"><i class="fa-solid fa-paper-plane" style="font-size: 0.95rem;"></i></button>
            </form>
        </div>
        
        <style>
            @keyframes pulse {
                0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.4); }
                70% { box-shadow: 0 0 0 8px rgba(16, 185, 129, 0); }
                100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
            }
            #close-chat-btn:hover {
                opacity: 1;
            }
            #live-chat-trigger:hover {
                transform: scale(1.1) rotate(5deg);
            }
            #live-chat-window.dark-chat {
                background: rgba(9, 13, 22, 0.85);
            }
            .dots {
                display: inline-block;
                animation: dots-pulse 1.5s steps(4, end) infinite;
            }
            @keyframes dots-pulse {
                0%, 100% { width: 0; }
                50% { width: 1.2em; }
            }
        </style>
    `;

    // Append to body
    const div = document.createElement('div');
    div.innerHTML = chatWidgetHtml;
    document.body.appendChild(div);

    // Grab elements
    const trigger = document.getElementById('live-chat-trigger');
    const windowEl = document.getElementById('live-chat-window');
    const closeBtn = document.getElementById('close-chat-btn');
    const form = document.getElementById('chat-input-form');
    const input = document.getElementById('chat-user-message-input');
    const msgLog = document.getElementById('chat-messages-log');
    const typingIndicator = document.getElementById('chat-typing-indicator');

    // Toggle window
    trigger.addEventListener('click', function() {
        if (windowEl.style.display === 'none' || !windowEl.style.display) {
            windowEl.style.display = 'flex';
            input.focus();
        } else {
            windowEl.style.display = 'none';
        }
    });

    closeBtn.addEventListener('click', function() {
        windowEl.style.display = 'none';
    });

    // Form submit
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;

        // User message
        appendMessage(text, 'user');
        input.value = '';

        // Response simulation
        triggerResponse(text);
    });

    function appendMessage(text, sender) {
        const msg = document.createElement('div');
        if (sender === 'user') {
            msg.style.alignSelf = 'flex-end';
            msg.style.background = 'var(--gradient-gold)';
            msg.style.color = 'var(--bg-tertiary)';
            msg.style.padding = '10px 15px';
            msg.style.borderRadius = '15px 15px 0 15px';
            msg.style.boxShadow = '0 4px 15px rgba(214,175,55,0.2)';
        } else {
            msg.style.alignSelf = 'flex-start';
            msg.style.background = 'var(--bg-primary)';
            msg.style.border = '1px solid var(--border-light)';
            msg.style.color = 'var(--text-primary)';
            msg.style.padding = '10px 15px';
            msg.style.borderRadius = '15px 15px 15px 0';
            msg.style.boxShadow = '0 4px 6px rgba(0,0,0,0.02)';
        }
        msg.style.maxWidth = '80%';
        msg.style.fontSize = '0.85rem';
        msg.innerText = text;
        
        msgLog.appendChild(msg);
        msgLog.scrollTop = msgLog.scrollHeight;
    }

    function triggerResponse(userText) {
        const query = userText.toLowerCase();
        let reply = "Splendid! I have recorded your inquiry. I will forward this request to our guest service managers, who will reach out shortly.";

        if (query.includes('price') || query.includes('cost') || query.includes('rate') || query.includes('cheap')) {
            reply = "Our room rates start at $80.00 for Single twin spaces and range up to $600.00 per night for the Presidential Suite. You can apply the coupon code GOLDEN20 to receive a 20% discount on bookings!";
        } else if (query.includes('book') || query.includes('reserve') || query.includes('stay')) {
            reply = "To book a stay, please go to our Rooms catalog, input your dates in the search filters to check real-time availability, select your preferred suite, and complete our secure checkout process.";
        } else if (query.includes('pool') || query.includes('lagoon') || query.includes('beach') || query.includes('swim')) {
            reply = "The resort features a premium heated Ocean Infinity Lagoon open daily from 7:00 AM until midnight. Complementary towels and poolside butler dining services are active.";
        } else if (query.includes('spa') || query.includes('massage') || query.includes('wellness')) {
            reply = "Our Sanctuary Wellness Spa offers therapeutic stone massages, aromatherapy sessions, and steam jacuzzis. Stays include access to the thermal pools. Spa treatment reservations can be requested in advance.";
        } else if (query.includes('food') || query.includes('dining') || query.includes('chef') || query.includes('restaurant')) {
            reply = "We offer dining menus crafted by Michelin-starred culinary professionals. Options include our Skyline Sky Bar & Lounge, Lagoon Bistro, and 24/7 private room service delivery.";
        } else if (query.includes('coupon') || query.includes('code') || query.includes('discount')) {
            reply = "You can use coupon code GOLDEN20 for 20% off stays over $100, or CELESTIAL15 for 15% off stays over $50! Enter the code during step 3 of checkout.";
        }

        // Show typing indicator
        typingIndicator.style.display = 'block';
        msgLog.scrollTop = msgLog.scrollHeight;

        setTimeout(() => {
            typingIndicator.style.display = 'none';
            appendMessage(reply, 'concierge');
        }, 1500);
    }
});
