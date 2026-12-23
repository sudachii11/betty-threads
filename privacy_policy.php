<!DOCTYPE html>
<html class="light" lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Privacy Policy - Betty Threads</title>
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
            <h1 class="text-3xl font-bold text-slate-900 tracking-tight">Privacy Policy</h1>
            <a href="index.php" class="text-sm font-semibold text-slate-400 hover:text-slate-600 transition flex items-center gap-1">
                <span class="material-symbols-outlined text-base">close</span> Close
            </a>
        </div>

        <div class="space-y-6 text-sm leading-relaxed text-slate-600">
            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">1. Information We Collect</h2>
                <p>When you create an account, purchase products, or interact with our system, we collect personal data including but not limited to your name, email address, physical address, and contact information. If you use a third-party service (like Google) to sign in, we will collect data provided by that service in accordance with their privacy policies.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">2. How We Use Your Data</h2>
                <p>We use your personal data primarily to:</p>
                <ul class="list-disc pl-5 mt-2 space-y-1">
                    <li>Process and fulfill your orders (including pickup and delivery logistics).</li>
                    <li>Manage your user account and authenticate your logins.</li>
                    <li>Communicate with you regarding order statuses, updates, and customer service inquiries.</li>
                    <li>Improve our system functionality and user experience.</li>
                </ul>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">3. Data Sharing & Security</h2>
                <p>Betty Threads respects your privacy. We do not sell your personal data to third parties. We may share your information only with trusted delivery partners to fulfill your orders, or when legally required to do so. We implement standard security measures to protect your information against unauthorized access.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">4. Your Rights</h2>
                <p>You have the right to access, update, or request the deletion of your personal data stored within our system. You can update most of your details from your account settings. For data deletion requests, please contact our support staff.</p>
            </section>

            <section>
                <h2 class="text-lg font-bold text-slate-900 mb-2">5. Updates to this Policy</h2>
                <p>We may update this Privacy Policy from time to time as our system evolves. Continued use of our platform after updates indicates your acceptance of the revised policy.</p>
            </section>

            <p class="pt-6 border-t border-slate-100 text-xs text-slate-400 font-medium">
                Last Updated: <?= date('F j, Y') ?>
            </p>
        </div>
    </div>
</body>
</html>
