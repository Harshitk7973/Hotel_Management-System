<?php
require_once __DIR__ . '/../config/config.php';
$pageTitle = "About Us | " . HOTEL_NAME;
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/navbar.php';
?>

<main class="page-hero">
    <div class="container">
        <h1>Our Legacy</h1>
        <div class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>index.php">Home</a>
            <i class="fa-solid fa-angle-right"></i>
            <span>About Us</span>
        </div>
    </div>
</main>

<!-- Resort Philosophy -->
<section class="section-padding">
    <div class="container info-section-grid">
        <div class="info-image-wrapper">
            <img src="<?php echo BASE_URL; ?>assets/images/hero.png" alt="Grand Resort Facade" style="height: 450px; object-fit: cover; width: 100%;">
        </div>
        
        <div class="info-content">
            <span class="gold-text" style="text-transform: uppercase; letter-spacing: 2.5px; font-weight: 600; font-size: 0.85rem;">The Architecture of Peace</span>
            <h2 style="margin-top: 10px; font-size: 2.5rem;">Defying Gravity, Redefining Space</h2>
            <p>Founded in 2026, The Grand Antigravity Resort was born out of a desire to break away from traditional hospitality styles. We envisioned an environment where architecture, lighting, and layout merge to create a sense of weightlessness.</p>
            <p>Our structures integrate sleek dark aesthetics, smooth HSL-tailored gold hues, and glassmorphic panels that allow light to flow harmoniously. It is not just about staying; it is about floating in a sanctuary of luxury.</p>
            <p>We pride ourselves on offering bespoke butler concierge configurations, private terrace views, Michelin dining, and wellness therapies tailored to your direct lifestyle preferences.</p>
        </div>
    </div>
</section>

<!-- Stats Grid -->
<section class="section-padding" style="background-color: var(--bg-secondary); border-top: 1px solid var(--border-light); border-bottom: 1px solid var(--border-light);">
    <div class="container">
        <div class="grid-3" style="text-align: center;">
            <div style="background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); padding: 40px; border-radius: var(--border-radius-lg); border: 1px solid rgba(255, 255, 255, 0.4); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02); transition: var(--transition-smooth);" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <span style="font-size: 3rem; font-weight: 700; color: var(--accent-gold); display: block; font-family: var(--font-heading);">120+</span>
                <span style="text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1.5px; color: var(--text-muted); font-weight: 600; display: block; margin-top: 10px;">Bespoke Rooms & Suites</span>
            </div>
            
            <div style="background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); padding: 40px; border-radius: var(--border-radius-lg); border: 1px solid rgba(255, 255, 255, 0.4); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02); transition: var(--transition-smooth);" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <span style="font-size: 3rem; font-weight: 700; color: var(--accent-gold); display: block; font-family: var(--font-heading);">15+</span>
                <span style="text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1.5px; color: var(--text-muted); font-weight: 600; display: block; margin-top: 10px;">Michelin-Starred Chefs</span>
            </div>

            <div style="background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px); padding: 40px; border-radius: var(--border-radius-lg); border: 1px solid rgba(255, 255, 255, 0.4); box-shadow: 0 10px 30px rgba(0, 0, 0, 0.02); transition: var(--transition-smooth);" onmouseover="this.style.transform='translateY(-5px)'" onmouseout="this.style.transform='translateY(0)'">
                <span style="font-size: 3rem; font-weight: 700; color: var(--accent-gold); display: block; font-family: var(--font-heading);">98.4%</span>
                <span style="text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1.5px; color: var(--text-muted); font-weight: 600; display: block; margin-top: 10px;">Five-Star Guest Ratings</span>
            </div>
        </div>
    </div>
</section>

<!-- Values Section -->
<section class="section-padding">
    <div class="container">
        <div class="section-header">
            <h2>Our Founding Core Principles</h2>
            <p>We work tirelessly to maintain the highest levels of customer satisfaction and luxury standards.</p>
        </div>

        <div class="grid-3">
            <div class="service-card">
                <i class="fa-solid fa-gem service-icon"></i>
                <h3>Unmatched Quality</h3>
                <p>From Egyptian cotton sheets to custom HSL color-mapped visual cards, we prioritize micro-details that inspire beauty.</p>
            </div>
            
            <div class="service-card">
                <i class="fa-solid fa-lock service-icon"></i>
                <h3>Discretion & Privacy</h3>
                <p>We provide private entries and soundproof ceilings to guarantee tranquility for our high-profile guests.</p>
            </div>

            <div class="service-card">
                <i class="fa-solid fa-leaf service-icon"></i>
                <h3>Green Luxury</h3>
                <p>We utilize solar-powered grids, organic dining components, and plastic-free materials across the resort.</p>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
