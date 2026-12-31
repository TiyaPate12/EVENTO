<?php

function providerMenuTableExists(PDO $pdo): bool {
    static $checked = null;
    if ($checked !== null) {
        return $checked;
    }

    $stmt = $pdo->query("SHOW TABLES LIKE 'provider_menu_items'");
    $checked = (bool)$stmt->fetchColumn();
    return $checked;
}

function normalizeProviderServiceType(string $serviceType): string {
    $normalized = trim($serviceType);
    $map = [
        'Catering Services' => 'Catering',
        'Catering' => 'Catering',
        'Decoration' => 'Decoration',
        'Photography' => 'Photography',
        'Venue Booking' => 'Venue Booking',
        'Music & DJ' => 'Music & DJ',
        'Makeup Artist' => 'Makeup Artist',
        'Event Management' => 'Event Management',
        'Transportation' => 'Transportation',
        'Transport' => 'Transportation',
        'Lighting & Sound' => 'Lighting & Sound',
        'Videography' => 'Videography',
        'Florist' => 'Florist',
        'Security' => 'Security',
    ];
    return $map[$normalized] ?? $normalized;
}

function ensureProviderMenuDetailColumns(PDO $pdo): void {
    ensureProviderMenuTable($pdo);

    $columns = [];
    $stmt = $pdo->query("SHOW COLUMNS FROM provider_menu_items");
    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $col) {
        $columns[$col['Field']] = true;
    }

    if (!isset($columns['description'])) {
        $pdo->exec("ALTER TABLE provider_menu_items ADD COLUMN description TEXT NULL AFTER item_unit");
    }
    if (!isset($columns['image_path'])) {
        $pdo->exec("ALTER TABLE provider_menu_items ADD COLUMN image_path VARCHAR(255) NULL AFTER description");
    }
}

function ensureProviderMenuTable(PDO $pdo): void {
    if (providerMenuTableExists($pdo)) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS provider_menu_items (
            item_id INT(11) NOT NULL AUTO_INCREMENT,
            provider_id INT(11) NOT NULL,
            category VARCHAR(100) NOT NULL DEFAULT 'General',
            item_name VARCHAR(200) NOT NULL,
            item_price DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            item_unit VARCHAR(50) DEFAULT NULL,
            is_available TINYINT(1) NOT NULL DEFAULT 1,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (item_id),
            KEY provider_id (provider_id),
            CONSTRAINT provider_menu_items_ibfk_1
                FOREIGN KEY (provider_id) REFERENCES service_providers (provider_id)
                ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
    ");
}

function providerMenuCatalog(string $serviceType, float $basePrice = 0): array {
    $serviceType = normalizeProviderServiceType($serviceType);
    $basePrice = max(1000, $basePrice);
    $catalog = [
        'Catering' => [
            'Starters' => [
                ['Veg Starter Platter', max(90, round($basePrice / 500)), 'per plate'],
                ['Soup Counter', max(60, round($basePrice / 700)), 'per plate'],
                ['Live Chaat Counter', max(110, round($basePrice / 380)), 'per plate'],
                ['Paneer Tikka Station', max(140, round($basePrice / 320)), 'per plate'],
                ['Welcome Drinks Counter', max(55, round($basePrice / 760)), 'per glass'],
                ['Hara Bhara Kebab', max(130, round($basePrice / 340)), 'per plate'],
                ['Cheese Corn Balls', max(125, round($basePrice / 350)), 'per plate'],
                ['Mini Spring Rolls', max(115, round($basePrice / 370)), 'per plate'],
                ['Crispy Manchurian Bites', max(120, round($basePrice / 360)), 'per plate'],
                ['Fruit Punch Counter', max(65, round($basePrice / 680)), 'per glass'],
            ],
            'Main Course' => [
                ['Veg Main Course Thali', max(160, round($basePrice / 280)), 'per plate'],
                ['Premium Buffet Setup', max(12000, round($basePrice * 0.32)), 'per event'],
                ['Dessert Counter', max(4500, round($basePrice * 0.12)), 'per event'],
                ['Dal-Rice Combo', max(120, round($basePrice / 360)), 'per plate'],
                ['Roti and Naan Basket', max(45, round($basePrice / 900)), 'per plate'],
                ['Ice Cream Live Station', max(4800, round($basePrice * 0.13)), 'per event'],
                ['Paneer Butter Masala', max(150, round($basePrice / 300)), 'per plate'],
                ['Veg Biryani Counter', max(135, round($basePrice / 330)), 'per plate'],
                ['Jeera Rice', max(70, round($basePrice / 620)), 'per plate'],
                ['Gujarati Kathiyawadi Menu', max(190, round($basePrice / 250)), 'per plate'],
                ['Punjabi Main Course', max(185, round($basePrice / 255)), 'per plate'],
                ['Chinese Combo Counter', max(165, round($basePrice / 285)), 'per plate'],
            ],
            'Desserts' => [
                ['Gulab Jamun Counter', max(55, round($basePrice / 760)), 'per plate'],
                ['Rasmalai Station', max(70, round($basePrice / 620)), 'per plate'],
                ['Hot Jalebi Live Counter', max(85, round($basePrice / 520)), 'per plate'],
                ['Mousse Dessert Cups', max(95, round($basePrice / 460)), 'per cup'],
                ['Chocolate Fountain Setup', max(3500, round($basePrice * 0.1)), 'per event'],
            ],
            'Extras' => [
                ['Mineral Water Service', max(20, round($basePrice / 1800)), 'per bottle'],
                ['Live Tandoor Counter', max(3200, round($basePrice * 0.09)), 'per event'],
                ['Tea Coffee Service', max(35, round($basePrice / 1000)), 'per cup'],
                ['Disposable Cutlery Setup', max(900, round($basePrice * 0.025)), 'per event'],
            ],
        ],
        'Decoration' => [
            'Stage Decor' => [
                ['Stage Backdrop Setup', max(7000, round($basePrice * 0.24)), 'per event'],
                ['Floral Entry Gate', max(4000, round($basePrice * 0.14)), 'per event'],
                ['Mandap Decoration', max(10000, round($basePrice * 0.28)), 'per event'],
                ['Bride-Groom Sofa Setup', max(2500, round($basePrice * 0.08)), 'per event'],
                ['LED Name Board Decor', max(2200, round($basePrice * 0.07)), 'per event'],
                ['Theme Stage Styling', max(8500, round($basePrice * 0.23)), 'per event'],
            ],
            'Lighting' => [
                ['Ambient Fairy Lights', max(2500, round($basePrice * 0.09)), 'per event'],
                ['Table Centerpieces', max(450, round($basePrice / 120)), 'per table'],
                ['Ceiling Hanging Decor', max(3200, round($basePrice * 0.11)), 'per event'],
                ['Photo Booth Corner Decor', max(3800, round($basePrice * 0.12)), 'per event'],
                ['Aisle Candle Decor', max(1600, round($basePrice * 0.05)), 'per event'],
                ['Stage Side Floral Pillars', max(2600, round($basePrice * 0.08)), 'per set'],
            ],
            'Venue Styling' => [
                ['Welcome Board Decor', max(1400, round($basePrice * 0.05)), 'per event'],
                ['Balloon Ceiling Decor', max(2400, round($basePrice * 0.08)), 'per event'],
                ['Table Linen Styling', max(500, round($basePrice / 120)), 'per table'],
                ['Walkway Decoration', max(3000, round($basePrice * 0.1)), 'per event'],
            ],
        ],
        'Music & DJ' => [
            'Sound Setup' => [
                ['DJ Console Setup', max(6000, round($basePrice * 0.18)), 'per event'],
                ['Bass Speaker Stack', max(2800, round($basePrice * 0.08)), 'per pair'],
                ['Wireless Mic Set', max(1200, round($basePrice * 0.04)), 'per set'],
                ['Monitor Speaker', max(1500, round($basePrice * 0.05)), 'per unit'],
                ['Cordless Head Mic', max(900, round($basePrice * 0.03)), 'per set'],
            ],
            'Lights & Effects' => [
                ['Dance Floor Lights', max(3500, round($basePrice * 0.1)), 'per event'],
                ['Moving Head Lights', max(1800, round($basePrice * 0.05)), 'per set'],
                ['Smoke Machine', max(900, round($basePrice * 0.025)), 'per machine'],
                ['LED Dance Floor', max(6500, round($basePrice * 0.18)), 'per event'],
                ['Cold Pyro Entry Effect', max(2800, round($basePrice * 0.08)), 'per event'],
                ['Laser Light Show', max(3200, round($basePrice * 0.09)), 'per event'],
                ['Confetti Blast', max(1500, round($basePrice * 0.05)), 'per event'],
            ],
            'Performance Add-ons' => [
                ['Live Dhol Entry', max(4500, round($basePrice * 0.12)), 'per event'],
                ['Anchor Mic Setup', max(1100, round($basePrice * 0.03)), 'per event'],
                ['Karaoke Setup', max(2200, round($basePrice * 0.06)), 'per event'],
                ['Playlist Curation', max(1000, round($basePrice * 0.03)), 'per event'],
            ],
        ],
        'Photography' => [
            'Photo Coverage' => [
                ['Candid Photography', max(9000, round($basePrice * 0.24)), 'per event'],
                ['Traditional Photography', max(6000, round($basePrice * 0.16)), 'per event'],
                ['Album Delivery', max(2500, round($basePrice * 0.07)), 'per album'],
                ['Pre-wedding Shoot', max(8500, round($basePrice * 0.22)), 'per shoot'],
            ],
            'Video Coverage' => [
                ['Cinematography', max(10000, round($basePrice * 0.28)), 'per event'],
                ['Drone Shoot', max(3500, round($basePrice * 0.1)), 'per event'],
                ['Teaser Reel Edit', max(2200, round($basePrice * 0.06)), 'per reel'],
            ],
        ],
        'Venue Booking' => [
            'Venue' => [
                ['Main Hall Booking', max(18000, round($basePrice * 0.42)), 'per event'],
                ['Seating Arrangement', max(3500, round($basePrice * 0.08)), 'per event'],
                ['Generator Backup', max(2500, round($basePrice * 0.06)), 'per event'],
                ['Lawn Area Booking', max(12000, round($basePrice * 0.3)), 'per event'],
                ['Parking Management', max(2200, round($basePrice * 0.06)), 'per event'],
            ],
        ],
        'Makeup Artist' => [
            'Makeup Services' => [
                ['Bridal Makeup', max(8000, round($basePrice * 0.22)), 'per person'],
                ['Party Makeup', max(1800, round($basePrice * 0.05)), 'per person'],
                ['Hair Styling', max(1200, round($basePrice * 0.035)), 'per person'],
                ['HD Makeup', max(3500, round($basePrice * 0.1)), 'per person'],
                ['Saree Draping', max(700, round($basePrice * 0.02)), 'per person'],
            ],
        ],
        'Event Management' => [
            'Planning' => [
                ['Event Planning Consultation', max(2500, round($basePrice * 0.08)), 'per event'],
                ['Vendor Coordination', max(4500, round($basePrice * 0.14)), 'per event'],
                ['Guest Management Desk', max(3000, round($basePrice * 0.1)), 'per event'],
                ['Invitation Planning Support', max(1800, round($basePrice * 0.05)), 'per event'],
            ],
            'Execution' => [
                ['Timeline Supervision', max(3500, round($basePrice * 0.11)), 'per event'],
                ['On-site Event Manager', max(6000, round($basePrice * 0.18)), 'per event'],
                ['Backstage Coordination Team', max(4200, round($basePrice * 0.12)), 'per event'],
            ],
        ],
        'Transportation' => [
            'Vehicles' => [
                ['Sedan Car Service', max(2200, round($basePrice * 0.08)), 'per car'],
                ['Tempo Traveller', max(5500, round($basePrice * 0.16)), 'per vehicle'],
                ['Luxury Wedding Car', max(7000, round($basePrice * 0.2)), 'per car'],
                ['Mini Bus Service', max(7500, round($basePrice * 0.22)), 'per bus'],
            ],
            'Support' => [
                ['Guest Pickup & Drop', max(3000, round($basePrice * 0.1)), 'per trip'],
                ['Driver with Vehicle', max(1800, round($basePrice * 0.06)), 'per day'],
                ['Airport Transfer', max(2500, round($basePrice * 0.07)), 'per trip'],
            ],
        ],
        'Lighting & Sound' => [
            'Sound' => [
                ['Speaker Pair Setup', max(3000, round($basePrice * 0.09)), 'per pair'],
                ['Wireless Microphone Set', max(1500, round($basePrice * 0.04)), 'per set'],
                ['Mixer Console', max(2500, round($basePrice * 0.07)), 'per event'],
                ['Subwoofer Unit', max(2200, round($basePrice * 0.06)), 'per unit'],
            ],
            'Lighting' => [
                ['Stage Focus Lights', max(2800, round($basePrice * 0.08)), 'per set'],
                ['LED Wall Support', max(8000, round($basePrice * 0.22)), 'per event'],
                ['Ambient Venue Lights', max(2200, round($basePrice * 0.06)), 'per event'],
                ['Truss Setup', max(4500, round($basePrice * 0.12)), 'per event'],
                ['Follow Spot Light', max(1600, round($basePrice * 0.05)), 'per unit'],
            ],
        ],
        'Videography' => [
            'Video Coverage' => [
                ['Traditional Videography', max(7000, round($basePrice * 0.2)), 'per event'],
                ['Cinematic Highlights', max(9500, round($basePrice * 0.26)), 'per event'],
                ['Drone Video Coverage', max(3500, round($basePrice * 0.1)), 'per event'],
                ['Live Streaming Setup', max(6000, round($basePrice * 0.16)), 'per event'],
                ['Full Event Edited Film', max(5000, round($basePrice * 0.14)), 'per film'],
            ],
        ],
        'Florist' => [
            'Floral Decor' => [
                ['Fresh Flower Stage Decor', max(6000, round($basePrice * 0.18)), 'per event'],
                ['Bridal Bouquet', max(1200, round($basePrice * 0.04)), 'per bouquet'],
                ['Table Flower Centerpiece', max(500, round($basePrice / 120)), 'per table'],
                ['Entrance Flower Arch', max(3500, round($basePrice * 0.1)), 'per event'],
                ['Car Floral Decor', max(1800, round($basePrice * 0.05)), 'per car'],
            ],
        ],
        'Security' => [
            'Security Staff' => [
                ['Entry Security Guard', max(1200, round($basePrice * 0.035)), 'per guard'],
                ['Crowd Management Staff', max(1500, round($basePrice * 0.045)), 'per staff'],
                ['VIP Escort Security', max(2500, round($basePrice * 0.07)), 'per guard'],
                ['Parking Security Support', max(1300, round($basePrice * 0.04)), 'per staff'],
                ['Night Event Security', max(2000, round($basePrice * 0.055)), 'per guard'],
            ],
        ],
    ];

    if (isset($catalog[$serviceType])) {
        return $catalog[$serviceType];
    }

    return [
        'General' => [
            ['Standard Service Package', max(7000, round($basePrice * 0.2)), 'per event'],
            ['Premium Add-on', max(2500, round($basePrice * 0.07)), 'per event'],
            ['On-site Support', max(1200, round($basePrice * 0.035)), 'per event'],
        ],
    ];
}

function ensureProviderMenuSeeded(PDO $pdo, int $providerId): void {
    if ($providerId <= 0) {
        return;
    }

    ensureProviderMenuTable($pdo);
    ensureProviderMenuDetailColumns($pdo);

    $providerStmt = $pdo->prepare("SELECT service_type, price FROM service_providers WHERE provider_id = ?");
    $providerStmt->execute([$providerId]);
    $provider = $providerStmt->fetch(PDO::FETCH_ASSOC);
    if (!$provider) {
        return;
    }

    $catalog = providerMenuCatalog((string)$provider['service_type'], (float)($provider['price'] ?? 0));
    $existingStmt = $pdo->prepare("SELECT category, item_name FROM provider_menu_items WHERE provider_id = ?");
    $existingStmt->execute([$providerId]);
    $existing = [];
    foreach ($existingStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $existing[strtolower(trim($row['category'])) . '|' . strtolower(trim($row['item_name']))] = true;
    }

    $insert = $pdo->prepare("
        INSERT INTO provider_menu_items (provider_id, category, item_name, item_price, item_unit, is_available)
        VALUES (?, ?, ?, ?, ?, 1)
    ");

    foreach ($catalog as $category => $items) {
        foreach ($items as $item) {
            [$name, $price, $unit] = $item;
            $key = strtolower(trim($category)) . '|' . strtolower(trim($name));
            if (isset($existing[$key])) {
                continue;
            }
            $insert->execute([$providerId, $category, $name, $price, $unit]);
        }
    }
}
