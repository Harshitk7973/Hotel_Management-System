/**
 * THE GRAND ANTIGRAVITY RESORT - Multi-Language Translation Script
 */
const translations = {
    'en': {
        'nav_home': 'Home',
        'nav_rooms': 'Rooms',
        'nav_gallery': 'Gallery',
        'nav_about': 'About Us',
        'nav_contact': 'Contact',
        'hero_subtitle': 'Welcome to Sanctuary',
        'hero_title': 'Where Luxury Meets Gravity',
        'hero_desc': 'Immerse yourself in premium accommodations, bespoke guest services, and a world-class infinity escape. Designed for those who seek the extraordinary.',
        'btn_explore': 'Explore Suites',
        'btn_story': 'Our Story',
        'search_checkin': 'Check In',
        'search_checkout': 'Check Out',
        'search_guests': 'Guests',
        'search_location': 'Location',
        'search_rooms': 'Rooms',
        'search_btn': 'Check Availability',
        'section_suites_title': 'Our Signature Suites',
        'section_suites_desc': 'Experience the absolute pinnacle of architecture, elegance, and comfort in our hand-selected signature accommodations.',
        'btn_view_all': 'View All Accommodations',
        'newsletter_title': 'Newsletter',
        'newsletter_desc': 'Subscribe to receive exclusive deals and news on upcoming offers.',
        'newsletter_placeholder': 'Your Email Address',
        'footer_desc': 'Experience unparalleled comfort and classic elegance in our custom-designed resort. A sanctuary of peace and modern hospitality.'
    },
    'es': {
        'nav_home': 'Inicio',
        'nav_rooms': 'Habitaciones',
        'nav_gallery': 'Galería',
        'nav_about': 'Sobre Nosotros',
        'nav_contact': 'Contacto',
        'hero_subtitle': 'Bienvenido al Santuario',
        'hero_title': 'Donde el lujo se encuentra con la gravedad',
        'hero_desc': 'Sumérjase en alojamientos de primera clase, servicios personalizados para huéspedes y una escapada infinita de nivel mundial. Diseñado para quienes buscan lo extraordinario.',
        'btn_explore': 'Explorar Suites',
        'btn_story': 'Nuestra Historia',
        'search_checkin': 'Fecha Entrada',
        'search_checkout': 'Fecha Salida',
        'search_guests': 'Huéspedes',
        'search_location': 'Ubicación',
        'search_rooms': 'Habitaciones',
        'search_btn': 'Buscar Disponibilidad',
        'section_suites_title': 'Nuestras Suites Emblemáticas',
        'section_suites_desc': 'Experimente el pináculo absoluto de la arquitectura, la elegancia y el confort en nuestros alojamientos seleccionados a mano.',
        'btn_view_all': 'Ver Todos los Alojamientos',
        'newsletter_title': 'Boletín Informativo',
        'newsletter_desc': 'Suscríbase para recibir ofertas exclusivas y noticias sobre próximas promociones.',
        'newsletter_placeholder': 'Su Dirección de Correo',
        'footer_desc': 'Experimente un confort incomparable y una elegancia clásica en nuestro resort diseñado a medida. Un santuario de paz y hospitalidad moderna.'
    },
    'fr': {
        'nav_home': 'Accueil',
        'nav_rooms': 'Chambres',
        'nav_gallery': 'Galerie',
        'nav_about': 'À Propos',
        'nav_contact': 'Contact',
        'hero_subtitle': 'Bienvenue au Sanctuaire',
        'hero_title': 'Où le luxe rencontre la gravité',
        'hero_desc': 'Plongez dans des hébergements haut de gamme, des services personnalisés et une évasion infinie de classe mondiale. Conçu pour ceux qui recherchent l\'extraordinaire.',
        'btn_explore': 'Explorer les Suites',
        'btn_story': 'Notre Histoire',
        'search_checkin': 'Date d\'Arrivée',
        'search_checkout': 'Date de Départ',
        'search_guests': 'Voyageurs',
        'search_location': 'Emplacement',
        'search_rooms': 'Chambres',
        'search_btn': 'Vérifier la Disponibilité',
        'section_suites_title': 'Nos Suites Signature',
        'section_suites_desc': 'Découvrez le summum de l\'architecture, de l\'élégance et du confort dans nos hébergements signature sélectionnés avec soin.',
        'btn_view_all': 'Voir tous les hébergements',
        'newsletter_title': 'Lettre d\'Information',
        'newsletter_desc': 'Abonnez-vous pour recevoir des offres exclusives et des nouvelles sur les promotions à venir.',
        'newsletter_placeholder': 'Votre adresse e-mail',
        'footer_desc': 'Découvrez un confort inégalé et une élégance classique dans notre complexe conçu sur mesure. Un sanctuaire de paix et d\'hospitalité moderne.'
    }
};

document.addEventListener('DOMContentLoaded', function() {
    const langSelect = document.getElementById('lang-select');
    
    // Check saved language or default to English
    const savedLang = localStorage.getItem('language') || 'en';
    if (langSelect) {
        langSelect.value = savedLang;
    }
    
    applyLanguage(savedLang);
    
    if (langSelect) {
        langSelect.addEventListener('change', function() {
            const selectedLang = this.value;
            localStorage.setItem('language', selectedLang);
            applyLanguage(selectedLang);
        });
    }
    
    function applyLanguage(lang) {
        const dict = translations[lang] || translations['en'];
        
        // Find all elements with data-translate attribute
        document.querySelectorAll('[data-translate]').forEach(el => {
            const key = el.getAttribute('data-translate');
            if (dict[key]) {
                if (el.tagName === 'INPUT' && (el.type === 'email' || el.type === 'text')) {
                    el.placeholder = dict[key];
                } else {
                    el.innerHTML = dict[key];
                }
            }
        });
    }
});
