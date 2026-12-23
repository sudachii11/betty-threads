<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

// Fetch Terms & Conditions from database
$termsRow = null;
try {
    $termsRow = fetch_one($pdo, 'SELECT content, updated_at FROM terms_and_conditions WHERE is_published = 1 ORDER BY id ASC LIMIT 1');
} catch (Exception $e) {
    // fallback: show empty
}
$termsContent = $termsRow['content'] ?? '';
$termsUpdatedAt = $termsRow['updated_at'] ?? null;
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Terms and Conditions - Betty Threads</title>
    <meta name="description" content="Read the Terms and Conditions governing the use of Betty Threads platform, services, and purchases." />
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Outfit', sans-serif; }

        /* Prose styles for dynamic content from editor */
        .terms-content h1 { font-size: 1.4rem; font-weight: 700; color: #0f172a; margin-bottom: 0.5rem; margin-top: 1.25rem; }
        .terms-content h2 { font-size: 1.1rem; font-weight: 700; color: #0f172a; margin-bottom: 0.4rem; margin-top: 1.25rem; }
        .terms-content h3 { font-size: 1rem; font-weight: 600; color: #1e293b; margin-bottom: 0.3rem; margin-top: 1rem; }
        .terms-content p { margin-bottom: 0.6rem; line-height: 1.7; }
        .terms-content ul { list-style: disc; padding-left: 1.5rem; margin-bottom: 0.6rem; }
        .terms-content ol { list-style: decimal; padding-left: 1.5rem; margin-bottom: 0.6rem; }
        .terms-content li { margin-bottom: 0.3rem; line-height: 1.6; }
        .terms-content strong { font-weight: 600; }
        .terms-content em { font-style: italic; }
        .terms-content section { margin-bottom: 1.25rem; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col items-center py-12 px-4 sm:px-6">
    <div class="max-w-3xl w-full bg-white shadow-xl shadow-slate-200/50 rounded-3xl p-8 sm:p-12 border border-slate-100">
        <div class="flex items-center justify-between mb-8 border-b border-slate-100 pb-6">
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Terms and Conditions</h1>
            <a href="homepage.php" class="text-sm font-semibold text-slate-400 hover:text-slate-600 transition flex items-center gap-1">
                <span class="material-symbols-outlined text-base">close</span> Close
            </a>
        </div>

        <div class="terms-content text-sm leading-relaxed text-slate-600 space-y-2">
            <?php if ($termsContent): ?>
                <?= $termsContent ?>
            <?php else: ?>
                <p class="text-slate-400 italic">Terms and Conditions are not available at this time. Please check back later.</p>
            <?php endif; ?>
        </div>

        <?php if ($termsUpdatedAt): ?>
            <p class="mt-8 pt-6 border-t border-slate-100 text-xs text-slate-400 font-medium">
                Last Updated: <?= date('F j, Y', strtotime($termsUpdatedAt)) ?>
            </p>
        <?php endif; ?>
    </div>
</body>
</html>
