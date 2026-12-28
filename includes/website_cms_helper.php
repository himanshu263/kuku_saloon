<?php
/**
 * includes/website_cms_helper.php
 * Shared Website CMS schema bootstrap, defaults, presets, and config loader.
 */

function ensureWebsiteCmsTable(PDO $pdo): void
{
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `website_cms` (
            `id` int(11) NOT NULL AUTO_INCREMENT,
            `config_key` varchar(64) NOT NULL DEFAULT 'main',
            `config_json` longtext NOT NULL,
            `updated_by` int(11) DEFAULT NULL,
            `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
            PRIMARY KEY (`id`),
            UNIQUE KEY `uq_website_cms_key` (`config_key`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");
}

function getWebsiteCmsPresets(): array
{
    return [
        'champagne_gold' => [
            'label'         => 'Champagne Gold Luxury',
            'primary_color' => '#b8860b',
            'gold_color'    => '#d4af37',
            'bg_light'      => '#f7f5f0',
            'surface_light' => '#ffffff',
            'bg_dark'       => '#0c0e13',
            'surface_dark'  => '#151821',
            'default_mode'  => 'light',
            'heading_font'  => 'Cormorant Garamond',
            'body_font'     => 'Plus Jakarta Sans',
        ],
        'obsidian_noir' => [
            'label'         => 'Obsidian Noir',
            'primary_color' => '#d4af37',
            'gold_color'    => '#f3d576',
            'bg_light'      => '#f4f4f5',
            'surface_light' => '#ffffff',
            'bg_dark'       => '#09090b',
            'surface_dark'  => '#141418',
            'default_mode'  => 'dark',
            'heading_font'  => 'Cinzel',
            'body_font'     => 'Plus Jakarta Sans',
        ],
        'rose_blush' => [
            'label'         => 'Rose & Blush Studio',
            'primary_color' => '#be5a75',
            'gold_color'    => '#e295a8',
            'bg_light'      => '#fdf8f9',
            'surface_light' => '#ffffff',
            'bg_dark'       => '#171014',
            'surface_dark'  => '#22171d',
            'default_mode'  => 'light',
            'heading_font'  => 'Playfair Display',
            'body_font'     => 'DM Sans',
        ],
        'botanical_spa' => [
            'label'         => 'Botanical Wellness Spa',
            'primary_color' => '#1f7a5c',
            'gold_color'    => '#4ea885',
            'bg_light'      => '#f4f8f6',
            'surface_light' => '#ffffff',
            'bg_dark'       => '#0c1512',
            'surface_dark'  => '#14221d',
            'default_mode'  => 'light',
            'heading_font'  => 'Cormorant Garamond',
            'body_font'     => 'Inter',
        ],
        'midnight_royal' => [
            'label'         => 'Midnight Royal',
            'primary_color' => '#2563eb',
            'gold_color'    => '#d4af37',
            'bg_light'      => '#f5f7fb',
            'surface_light' => '#ffffff',
            'bg_dark'       => '#0b1020',
            'surface_dark'  => '#131b31',
            'default_mode'  => 'dark',
            'heading_font'  => 'Playfair Display',
            'body_font'     => 'Plus Jakarta Sans',
        ],
    ];
}

function getDefaultWebsiteCmsConfig(string $companyName = 'KUKU Saloon'): array
{
    return [
        'theme' => [
            'preset'        => 'champagne_gold',
            'primary_color' => '#b8860b',
            'gold_color'    => '#d4af37',
            'bg_light'      => '#f7f5f0',
            'surface_light' => '#ffffff',
            'bg_dark'       => '#0c0e13',
            'surface_dark'  => '#151821',
            'default_mode'  => 'light',
            'allow_theme_toggle' => true,
            'heading_font'  => 'Cormorant Garamond',
            'body_font'     => 'Plus Jakarta Sans',
        ],
        'branding' => [
            'brand_tagline' => 'Salon · Spa · Wellness',
            'footer_about'  => 'Luxury hair, skin, and wellness experiences crafted with care — backed by seamless online booking and multi-branch hospitality.',
            'copyright_text'=> '',
        ],
        'hero' => [
            'badge_text'       => 'Luxury Salon, Spa & Unified Care',
            'headline_line1'   => 'Elevate Every Visit.',
            'headline_accent'  => 'Feel Your Best.',
            'lead_text'        => "Discover curated hair, skin, and wellness treatments at {$companyName} — complete with instant online booking, personalized care, and expert stylists.",
            'cta_primary_text' => 'Book Appointment',
            'cta_primary_url'  => 'online_booking.php',
            'cta_sec_text'     => 'Explore Services',
            'cta_sec_url'      => '#services',
            'show_stats'       => true,
            'bg_image'         => '',
        ],
        'about' => [
            'eyebrow'     => 'Our Story',
            'title'       => "Welcome to {$companyName}",
            'subtitle'    => 'Where artistry meets relaxation and modern hospitality.',
            'description' => "At {$companyName}, every appointment is tailored to your style and comfort. Our certified stylists and therapists use premium formulations and proven techniques to deliver results you will love.",
            'image'       => '',
            'highlights'  => [
                ['icon' => 'fa-award',       'title' => 'Certified Stylists',  'text' => 'Experienced hair, skin, and spa specialists.'],
                ['icon' => 'fa-leaf',        'title' => 'Curated Products',    'text' => 'Salon-grade, gentle, and effective formulations.'],
                ['icon' => 'fa-calendar-check', 'title' => 'Instant Booking',  'text' => 'Reserve your preferred stylist and slot online.'],
            ],
        ],
        'section_titles' => [
            'services_eyebrow'     => 'Live Service Menu',
            'services_title'       => 'Signature Treatments & Pricing',
            'services_subtitle'    => 'Explore our latest hair, beauty, and spa services synced directly from our studio catalog.',
            'packages_eyebrow'     => 'Memberships & Wallets',
            'packages_title'       => 'Curated Packages & Value Plans',
            'packages_subtitle'    => 'Save more on regular visits with prepaid wallets and exclusive membership packages.',
            'gallery_eyebrow'      => 'Lookbook',
            'gallery_title'        => 'Inside Our Studio',
            'gallery_subtitle'     => 'Signature transformations, relaxing spaces, and craft in every detail.',
            'testimonials_eyebrow' => 'Client Love',
            'testimonials_title'   => 'What Our Guests Say',
            'testimonials_subtitle'=> 'Real experiences shared by our valued salon and spa guests.',
            'faq_eyebrow'          => 'Need Answers?',
            'faq_title'            => 'Frequently Asked Questions',
            'faq_subtitle'         => 'Everything you need to know before your visit.',
            'branches_eyebrow'     => 'Visit Us',
            'branches_title'       => 'Our Studio Branches',
            'branches_subtitle'    => 'Find timings, contact numbers, and locations for each active branch.',
        ],
        'sections_order' => [
            'about',
            'services',
            'packages',
            'gallery',
            'testimonials',
            'portals',
            'branches',
            'faq',
            'modules',
            'logins',
        ],
        'sections_enabled' => [
            'about'        => true,
            'services'     => true,
            'packages'     => true,
            'gallery'      => false,
            'testimonials' => true,
            'portals'      => true,
            'branches'     => true,
            'faq'          => true,
            'modules'      => true,
            'logins'       => true,
        ],
        'gallery' => [],
        'testimonials' => [
            [
                'name'    => 'Aarav Mehta',
                'role'    => 'Regular Guest',
                'rating'  => 5,
                'quote'   => 'Effortless online booking and zero wait time. The stylists always listen carefully and nail the look.',
            ],
            [
                'name'    => 'Priya Sharma',
                'role'    => 'VIP Member',
                'rating'  => 5,
                'quote'   => 'The spa ambience is serene and the prepaid package saves so much on my monthly skincare rituals.',
            ],
            [
                'name'    => 'Rohan Verma',
                'role'    => 'Studio Client',
                'rating'  => 5,
                'quote'   => 'Clean studio, transparent pricing, and super friendly staff. Easily my go-to salon in town.',
            ],
        ],
        'faqs' => [
            [
                'question' => 'How do I book an appointment online?',
                'answer'   => 'Click "Book Appointment" anywhere on this page, choose your preferred branch, service, stylist, and time slot in under a minute.',
            ],
            [
                'question' => 'Can I reschedule or check my booking status?',
                'answer'   => 'Yes! Open the Online Self-Booking portal and use your booking reference or phone number to view your appointment details.',
            ],
            [
                'question' => 'Do you offer prepaid packages or gift vouchers?',
                'answer'   => 'Yes, we offer value wallets, service series packages, and digital gift vouchers redeemable across our branches.',
            ],
        ],
        'social' => [
            'instagram'        => '',
            'facebook'         => '',
            'youtube'          => '',
            'whatsapp_number'  => '',
            'show_whatsapp_btn'=> false,
            'maps_url'         => '',
        ],
        'seo' => [
            'meta_title'       => "{$companyName} — Luxury Salon, Spa & Online Booking",
            'meta_description' => "Explore {$companyName} services, packages, online appointment booking, and studio branches.",
            'custom_css'       => '',
        ],
    ];
}

function mergeWebsiteCmsRecursive(array $defaults, array $saved): array
{
    foreach ($saved as $k => $v) {
        if (is_array($v) && isset($defaults[$k]) && is_array($defaults[$k])) {
            // Associative arrays merge recursively; indexed lists replace directly
            $isList = array_keys($v) === range(0, count($v) - 1);
            $defIsList = array_keys($defaults[$k]) === range(0, count($defaults[$k]) - 1);
            if ($isList || $defIsList) {
                $defaults[$k] = $v;
            } else {
                $defaults[$k] = mergeWebsiteCmsRecursive($defaults[$k], $v);
            }
        } else {
            $defaults[$k] = $v;
        }
    }
    return $defaults;
}

function getWebsiteCmsConfig(PDO $pdo, string $companyName = 'KUKU Saloon'): array
{
    $defaults = getDefaultWebsiteCmsConfig($companyName);
    try {
        ensureWebsiteCmsTable($pdo);
        $stmt = $pdo->prepare("SELECT config_json FROM website_cms WHERE config_key = 'main' LIMIT 1");
        $stmt->execute();
        $raw = $stmt->fetchColumn();
        if ($raw) {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return mergeWebsiteCmsRecursive($defaults, $decoded);
            }
        }
    } catch (Throwable $e) {
        // Fallback to defaults if table/DB unavailable
    }
    return $defaults;
}
