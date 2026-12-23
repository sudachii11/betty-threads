<?php
require_once 'config/database.php';
require_once 'includes/functions.php';

$business = get_business_profile($pdo);
?>
<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>About Us - <?= e($business['business_name']) ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Outfit:wght@400;500;700;900&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet" />
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, h4 { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased min-h-screen flex flex-col items-center py-12 px-4 sm:px-6">
    <div class="max-w-3xl w-full bg-white shadow-xl shadow-slate-200/50 rounded-3xl p-8 sm:p-12 border border-slate-100">
        <div class="flex items-center justify-between mb-8 border-b border-slate-100 pb-6">
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight">About Our Store</h1>
            <a href="javascript:history.back()" class="text-sm font-semibold text-slate-400 hover:text-slate-600 transition flex items-center gap-1">
                <span class="material-symbols-outlined text-base">arrow_back</span> Go Back
            </a>
        </div>

        <div class="space-y-6 text-sm leading-relaxed text-slate-600">
            <section>
                <div class="flex items-center gap-4 mb-4">
                    <?php if (!empty($business['business_logo'])): ?>
                        <div class="w-14 h-14 rounded-2xl bg-slate-50 p-2 border border-slate-100 flex items-center justify-center overflow-hidden shrink-0 shadow-sm">
                            <img src="<?= e($business['business_logo']) ?>" alt="<?= e($business['business_name']) ?> Logo" class="w-full h-full object-contain">
                        </div>
                    <?php else: ?>
                        <div class="w-12 h-12 rounded-full bg-pink-50 flex items-center justify-center text-pink-600 shrink-0">
                            <span class="material-symbols-outlined">storefront</span>
                        </div>
                    <?php endif; ?>
                    <h2 class="text-2xl font-bold text-slate-900"><?= e($business['business_name']) ?></h2>
                </div>
                <p><?= nl2br(e($business['business_description'])) ?></p>
            </section>

            <section class="mt-8 bg-slate-50 p-6 rounded-2xl border border-slate-100">
                <h2 class="text-lg font-bold text-slate-900 mb-4">Store Information</h2>
                
                <div class="space-y-4">
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-slate-400">location_on</span>
                        <div>
                            <strong class="block text-slate-800">Address</strong>
                            <span><?= e($business['business_address']) ?></span>
                        </div>
                    </div>
                    
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-slate-400">email</span>
                        <div>
                            <strong class="block text-slate-800">Email Address</strong>
                            <a href="mailto:<?= e($business['business_email']) ?>" class="text-pink-600 hover:underline"><?= e($business['business_email']) ?></a>
                        </div>
                    </div>
                    
                    <div class="flex items-start gap-3">
                        <span class="material-symbols-outlined text-slate-400">phone</span>
                        <div>
                            <strong class="block text-slate-800">Contact Number</strong>
                            <span><?= e($business['business_phone']) ?></span>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</body>
</html>
