<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = "Contact Us | " . HOTEL_NAME;
$loadValidationJs = true;

require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = sanitize($_POST['name'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');

    if (empty($name) || empty($email) || empty($subject) || empty($message)) {
        $error = "Please fill in all the fields.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } else {
        $success = "Thank you, " . htmlspecialchars($name) . "! Your message has been received. Our concierge team will reach out to you within 24 hours.";
    }
}
?>

<main class="page-hero">
    <div class="container">
        <h1>Connect With Us</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>Contact</span>
        </div>
    </div>
</main>

<section class="section-padding">
    <div class="container">
        <?php if (!empty($success)): ?>
            <div class="alert alert-success" style="margin-bottom: 40px;">
                <span><?php echo $success; ?></span>
                <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
            </div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger" style="margin-bottom: 40px;">
                <span><?php echo $error; ?></span>
                <button type="button" class="btn-close" onclick="this.parentElement.remove();">&times;</button>
            </div>
        <?php endif; ?>

        <div class="grid-2">
            <!-- Left: Contact Form -->
            <div class="booking-card">
                <h3 class="booking-card-title"><i class="fa-solid fa-envelope"></i> Send a Message</h3>
                <form id="contact-form" action="" method="POST" style="margin-top: 25px;">
                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="name">Your Name *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-user"></i></span>
                            <input type="text" id="name" name="name" class="form-control" placeholder="Enter your full name" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="email">Email Address *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-envelope"></i></span>
                            <input type="email" id="email" name="email" class="form-control" placeholder="Enter your email" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 20px;">
                        <label for="subject">Subject *</label>
                        <div class="input-group">
                            <span class="input-icon"><i class="fa-solid fa-tag"></i></span>
                            <input type="text" id="subject" name="subject" class="form-control" placeholder="What is this regarding?" required>
                        </div>
                    </div>

                    <div class="form-group" style="margin-bottom: 25px;">
                        <label for="message">Your Message *</label>
                        <div class="input-group" style="align-items: flex-start;">
                            <span class="input-icon" style="top: 15px;"><i class="fa-solid fa-pen"></i></span>
                            <textarea id="message" name="message" class="form-control" rows="5" placeholder="Write details of your request here..." required style="resize: vertical; font-family: var(--font-body);"></textarea>
                        </div>
                    </div>

                    <button type="submit" class="btn btn-gold" style="width: 100%;">Send Inquiry</button>
                </form>
            </div>

            <!-- Right: Details & Map representation -->
            <div style="display: flex; flex-direction: column; gap: 30px;">
                <div class="booking-card" style="margin-bottom: 0;">
                    <h3 class="booking-card-title"><i class="fa-solid fa-location-arrow"></i> Concierge Office</h3>
                    <p style="color: var(--text-muted); font-size: 0.95rem; margin-top: 15px; margin-bottom: 25px;">Our guest relationships officers are active and ready to handle VIP accommodations, private events, weddings, and customized requirements.</p>
                    
                    <ul class="contact-details" style="font-size: 1rem;">
                        <li style="margin-bottom: 20px;"><i class="fa-solid fa-hotel" style="font-size: 1.25rem;"></i> <strong>Address:</strong> <?php echo HOTEL_ADDRESS; ?></li>
                        <li style="margin-bottom: 20px;"><i class="fa-solid fa-phone" style="font-size: 1.25rem;"></i> <strong>Phone:</strong> <?php echo HOTEL_PHONE; ?></li>
                        <li style="margin-bottom: 20px;"><i class="fa-solid fa-envelope" style="font-size: 1.25rem;"></i> <strong>Email:</strong> <?php echo HOTEL_EMAIL; ?></li>
                    </ul>
                </div>

                <!-- Fake Map Representation with luxury dark glass design -->
                <div style="background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); border: 1px solid rgba(255, 255, 255, 0.4); border-radius: var(--border-radius-lg); padding: 20px; text-align: center; box-shadow: var(--shadow-premium); display: flex; flex-direction: column; align-items: center; justify-content: center; height: 250px; position: relative; overflow: hidden; transition: var(--transition-smooth);" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                    <i class="fa-solid fa-map-marked-alt" style="font-size: 3.5rem; color: var(--accent-gold); margin-bottom: 15px;"></i>
                    <h4>Interactive Map Interface</h4>
                    <p style="color: var(--text-muted); font-size: 0.85rem; margin-top: 8px;">Map rendering is minimized for offline loading. Click to retrieve GPS routing details.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function() {
    validateForm('#contact-form', {
        name: {
            required: true,
            requiredMessage: 'Name is required.'
        },
        email: {
            required: true,
            email: true,
            requiredMessage: 'Email is required.',
            emailMessage: 'Please enter a valid email.'
        },
        subject: {
            required: true,
            requiredMessage: 'Please enter a subject.'
        },
        message: {
            required: true,
            requiredMessage: 'Please write your message.'
        }
    });
});
</script>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
