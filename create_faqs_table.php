<?php
require_once 'config/database.php';

try {
    // 1. Create table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS faqs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            question VARCHAR(255) NOT NULL,
            answer TEXT NOT NULL,
            icon VARCHAR(50) DEFAULT 'help',
            sort_order INT DEFAULT 0,
            is_active TINYINT(1) DEFAULT 1,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

    // 2. Clear existing (just in case we run it multiple times during dev)
    $pdo->exec("TRUNCATE TABLE faqs;");

    // 3. Seed initial data
    $stmt = $pdo->prepare("INSERT INTO faqs (question, answer, icon, sort_order) VALUES (?, ?, ?, ?)");
    
    $faqs = [
        [
            'How do I place an order for custom apparel?',
            'Simply click the <button type="button" onclick="openAuthModal(\'login\')" class="text-primary font-bold underline">Buy Now</button> button to sign in or create your customer account. Once logged in, browse our product catalog, choose your customized options, and submit your order easily.',
            'shopping_cart',
            1
        ],
        [
            'What payment options do you accept?',
            'We only accept GCash for online customers, and Cash and GCash for walk-in customers.',
            'payments',
            2
        ],
        [
            'How can I track my order status?',
            'Log in to your account and open your Customer Dashboard to view live updates on your order from Pending to Completed.',
            'search',
            3
        ]
    ];

    foreach ($faqs as $faq) {
        $stmt->execute($faq);
    }

    echo "Successfully created and seeded faqs table.\n";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
