<?php
require_once __DIR__ . '/functions.php';

function get_saved_theme(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (isset($_SESSION['theme']) && in_array($_SESSION['theme'], ['light', 'dark'], true)) {
        return $_SESSION['theme'];
    }

    global $pdo;

    if (isset($pdo)) {
        try {
            $stmt = $pdo->prepare("SELECT setting_value FROM system_settings WHERE setting_key = 'theme' LIMIT 1");
            $stmt->execute();
            $theme = strtolower((string)$stmt->fetchColumn());

            if (in_array($theme, ['light', 'dark'], true)) {
                $_SESSION['theme'] = $theme;
                return $theme;
            }
        } catch (Throwable $e) {
            // ignore and fall back to light
        }
    }

    return 'light';
}

function render_head(string $title, ?string $skeletonType = null): void
{
    $activeTheme = get_saved_theme();
    if ($skeletonType === null) {
        $skeletonType = $GLOBALS['skeletonType'] ?? 'default';
    }
?>
<!DOCTYPE html>
<html class="<?= $activeTheme === 'dark' ? 'dark' : 'light' ?>" lang="en">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1.0" name="viewport" />
    <title><?= e($title) ?></title>
    <link rel="icon" type="image/png" href="assets/images/favicon.png" />
    <link rel="shortcut icon" href="assets/images/favicon.png" type="image/x-icon" />
    <link rel="apple-touch-icon" href="assets/images/favicon.png" />
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&family=Inter:wght@400;500;600&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap" rel="stylesheet" />
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        'primary': '#e91e63', // Brand Pink
                        'on-primary': '#ffffff',
                        'primary-container': '#fce4ec',
                        'on-primary-container': '#880e4f',
                        'secondary': '#9c27b0', // Brand Purple
                        'on-secondary': '#ffffff',
                        'secondary-container': '#f3e5f5',
                        'on-secondary-container': '#4a148c',
                        'tertiary': '#00bcd4', // Brand Cyan
                        'on-tertiary': '#ffffff',
                        'tertiary-container': '#e0f7fa',
                        'on-tertiary-container': '#006064',
                        'success-brand': '#8bc34a', // Brand Lime Green
                        'surface-container-low': '#f2f4f6',
                        'secondary-fixed': '#d8e3fb',
                        'on-error-container': '#93000a',
                        'inverse-primary': '#f48fb1',
                        'surface-dim': '#d8dadc',
                        'surface-container-high': '#e6e8ea',
                        'surface-container-lowest': '#ffffff',
                        'on-surface': '#191c1e',
                        'surface-container-highest': '#e0e3e5',
                        'tertiary-fixed': '#c9e6ff',
                        'outline': '#6c7a71',
                        'on-error': '#ffffff',
                        'inverse-surface': '#2d3133',
                        'error': '#ba1a1a',
                        'surface-container': '#eceef0',
                        'surface': '#f7f9fb',
                        'error-container': '#ffdad6',
                        'on-surface-variant': '#3c4a42',
                        'surface-bright': '#f7f9fb',
                        'outline-variant': '#bbcabf',
                        'on-background': '#191c1e',
                        'text-primary': 'var(--text-primary)',
                        'text-secondary': 'var(--text-secondary)',
                        'text-muted': 'var(--text-muted)',
                        'text-disabled': 'var(--text-disabled)',
                        'text-input': 'var(--text-input)'
                    },
                    fontFamily: {
                        headline: ['Manrope'],
                        body: ['Inter'],
                        label: ['Inter']
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="assets/css/style.css" />

    <style>
        /* =========================
           SYSTEM-WIDE TEXT COLOR DESIGN TOKENS
        ========================= */
        :root {
            --text-primary: #111827;
            --text-secondary: #4B5563;
            --text-muted: #6B7280;
            --text-disabled: #9CA3AF;
            --text-input: #111827;
        }

        html.dark,
        body.theme-dark {
            --text-primary: #F9FAFB;
            --text-secondary: #D1D5DB;
            --text-muted: #9CA3AF;
            --text-disabled: #6B7280;
            --text-input: #F9FAFB;
        }

        /* 1. Primary Text: page titles, headings, product names, prices, and important information */
        h1, h2, h3, h4, h5, h6,
        .text-primary-std,
        .text-slate-900,
        .text-slate-800,
        .text-gray-900,
        .text-gray-800,
        .text-on-surface,
        .product-title,
        .product-name,
        .product-price,
        .price,
        .item-price {
            color: var(--text-primary) !important;
        }

        /* 2. Secondary Text: descriptions, labels, table headers, and supporting text */
        label,
        .form-label,
        th,
        table thead th,
        .text-secondary-std,
        .text-slate-700,
        .text-slate-600,
        .text-gray-700,
        .text-gray-600,
        .text-on-surface-variant {
            color: var(--text-secondary) !important;
        }

        /* 3. Muted Text: timestamps, placeholders, helper text, and less important details */
        .text-muted-std,
        .text-slate-500,
        .text-gray-500,
        .text-secondary,
        small.text-secondary,
        .text-outline,
        .helper-text,
        .timestamp {
            color: var(--text-muted) !important;
        }

        input::placeholder,
        textarea::placeholder,
        select::placeholder {
            color: var(--text-muted) !important;
        }

        /* 4. Disabled Text: disabled fields and unavailable actions */
        :disabled,
        [disabled],
        .disabled,
        .is-disabled,
        .cursor-not-allowed,
        .text-disabled-std,
        .text-slate-400,
        .text-gray-400 {
            color: var(--text-disabled) !important;
        }

        /* 5. Input Text: text entered in forms, search fields, and other inputs */
        input:not([type="button"]):not([type="submit"]):not([type="reset"]):not([type="checkbox"]):not([type="radio"]),
        select,
        textarea,
        .form-input,
        .form-select,
        .form-textarea {
            color: var(--text-input) !important;
        }

        /* Explicitly apply disabled text to disabled form inputs */
        input:disabled,
        select:disabled,
        textarea:disabled,
        .form-input:disabled,
        .form-select:disabled,
        .form-textarea:disabled {
            color: var(--text-disabled) !important;
        }

        /* Preserve Button Text and Status Indicators */
        .text-white,
        button.text-white,
        a.text-white,
        .btn-primary,
        .btn-gradient,
        .primary-gradient,
        .signature-cta,
        .cta-gradient,
        .action-btn.bg-primary,
        .action-btn.bg-\[\#EC1760\],
        .bg-\[\#EC1760\] {
            color: #ffffff !important;
        }

        /* =========================
           DARK MODE STYLES
        ========================= */
        html.dark,
        body.theme-dark {
            background-color: #0f172a !important;
            color: var(--text-primary) !important;
        }

        html.dark .content-shell,
        body.theme-dark .content-shell {
            background-color: #0f172a !important;
            color: #f8fafc !important;
        }

        html.dark header,
        body.theme-dark header {
            background: rgba(15, 23, 42, 0.92) !important;
            border-color: #334155 !important;
        }

        html.dark .panel,
        html.dark .metric-card,
        html.dark .table-wrap,
        html.dark .product-card,
        html.dark .order-card,
        html.dark #productModal > div,
        html.dark #salesHistoryModal > div,
        html.dark #logHistoryModal > div,
        body.theme-dark .panel,
        body.theme-dark .metric-card,
        body.theme-dark .table-wrap,
        body.theme-dark .product-card,
        body.theme-dark .order-card,
        body.theme-dark #productModal > div,
        body.theme-dark #salesHistoryModal > div,
        body.theme-dark #logHistoryModal > div {
            background-color: #111827 !important;
            color: #f8fafc !important;
            border-color: #334155 !important;
        }

        /* Background utility overrides for Dark Mode */
        html.dark .bg-white,
        html.dark .bg-surface-container-lowest,
        html.dark .bg-surface-container-low,
        html.dark .bg-surface-container,
        html.dark .bg-surface-container-high,
        html.dark .bg-surface-container-low\/60,
        body.theme-dark .bg-white,
        body.theme-dark .bg-surface-container-lowest,
        body.theme-dark .bg-surface-container-low,
        body.theme-dark .bg-surface-container,
        body.theme-dark .bg-surface-container-high,
        body.theme-dark .bg-surface-container-low\/60 {
            background-color: #111827 !important;
            color: #f8fafc !important;
        }

        html.dark .bg-slate-50,
        html.dark .bg-slate-100,
        html.dark .bg-slate-50\/30,
        html.dark .bg-slate-100\/50,
        html.dark .bg-slate-50\/50,
        body.theme-dark .bg-slate-50,
        body.theme-dark .bg-slate-100,
        body.theme-dark .bg-slate-50\/30,
        body.theme-dark .bg-slate-100\/50,
        body.theme-dark .bg-slate-50\/50 {
            background-color: #1e293b !important;
            color: #e2e8f0 !important;
        }

        /* Border overrides */
        html.dark .border-slate-50,
        html.dark .border-slate-100,
        html.dark .border-slate-200,
        html.dark .border-slate-300,
        html.dark .border-outline-variant,
        html.dark .border-outline-variant\/10,
        html.dark .border-outline-variant\/15,
        html.dark .border-red-200,
        html.dark .border-green-200,
        body.theme-dark .border-slate-50,
        body.theme-dark .border-slate-100,
        body.theme-dark .border-slate-200,
        body.theme-dark .border-slate-300,
        body.theme-dark .border-outline-variant,
        body.theme-dark .border-outline-variant\/10,
        body.theme-dark .border-outline-variant\/15,
        body.theme-dark .border-red-200,
        body.theme-dark .border-green-200 {
            border-color: #334155 !important;
        }

        /* Text Readability Overrides in Dark Mode */
        html.dark h1, html.dark h2, html.dark h3, html.dark h4, html.dark h5, html.dark h6,
        body.theme-dark h1, body.theme-dark h2, body.theme-dark h3, body.theme-dark h4, body.theme-dark h5, body.theme-dark h6 {
            color: var(--text-primary) !important;
        }

        html.dark .text-slate-900,
        html.dark .text-slate-800,
        html.dark .text-gray-900,
        html.dark .text-gray-800,
        body.theme-dark .text-slate-900,
        body.theme-dark .text-slate-800,
        body.theme-dark .text-gray-900,
        body.theme-dark .text-gray-800 {
            color: var(--text-primary) !important;
        }

        html.dark .text-slate-700,
        html.dark .text-slate-600,
        html.dark .text-gray-700,
        html.dark .text-gray-600,
        html.dark .text-on-surface,
        body.theme-dark .text-slate-700,
        body.theme-dark .text-slate-600,
        body.theme-dark .text-gray-700,
        body.theme-dark .text-gray-600,
        body.theme-dark .text-on-surface {
            color: var(--text-secondary) !important;
        }

        html.dark .text-slate-500,
        html.dark .text-gray-500,
        html.dark .text-secondary,
        html.dark small.text-secondary,
        html.dark .text-on-surface-variant,
        html.dark .text-outline,
        body.theme-dark .text-slate-500,
        body.theme-dark .text-gray-500,
        body.theme-dark .text-secondary,
        body.theme-dark small.text-secondary,
        body.theme-dark .text-on-surface-variant,
        body.theme-dark .text-outline {
            color: var(--text-muted) !important;
        }

        html.dark .form-label,
        body.theme-dark .form-label {
            color: var(--text-secondary) !important;
        }

        html.dark :disabled,
        html.dark [disabled],
        html.dark .text-slate-400,
        html.dark .text-gray-400,
        body.theme-dark :disabled,
        body.theme-dark [disabled],
        body.theme-dark .text-slate-400,
        body.theme-dark .text-gray-400 {
            color: var(--text-disabled) !important;
        }

        /* Status & Alert Colors in Dark Mode */
        html.dark .text-emerald-700, html.dark .text-emerald-800, html.dark .text-green-700, html.dark .text-green-800, html.dark .text-green-600,
        body.theme-dark .text-emerald-700, body.theme-dark .text-emerald-800, body.theme-dark .text-green-700, body.theme-dark .text-green-800, body.theme-dark .text-green-600 {
            color: #34d399 !important;
        }

        html.dark .text-amber-700, html.dark .text-amber-800, html.dark .text-yellow-700, html.dark .text-yellow-800, html.dark .text-yellow-600,
        body.theme-dark .text-amber-700, body.theme-dark .text-amber-800, body.theme-dark .text-yellow-700, body.theme-dark .text-yellow-800, body.theme-dark .text-yellow-600 {
            color: #fbbf24 !important;
        }

        html.dark .text-red-700, html.dark .text-red-800, html.dark .text-red-600,
        body.theme-dark .text-red-700, body.theme-dark .text-red-800, body.theme-dark .text-red-600 {
            color: #f87171 !important;
        }

        html.dark .text-indigo-700, html.dark .text-indigo-800, html.dark .text-blue-700, html.dark .text-blue-800, html.dark .text-indigo-600,
        body.theme-dark .text-indigo-700, body.theme-dark .text-indigo-800, body.theme-dark .text-blue-700, body.theme-dark .text-blue-800, body.theme-dark .text-indigo-600 {
            color: #818cf8 !important;
        }

        /* Form Controls in Dark Mode */
        html.dark input,
        html.dark select,
        html.dark textarea,
        body.theme-dark input,
        body.theme-dark select,
        body.theme-dark textarea {
            background-color: #0f172a !important;
            color: var(--text-input) !important;
            border-color: #334155 !important;
        }

        html.dark input:disabled,
        html.dark select:disabled,
        html.dark textarea:disabled,
        body.theme-dark input:disabled,
        body.theme-dark select:disabled,
        body.theme-dark textarea:disabled {
            color: var(--text-disabled) !important;
        }

        html.dark select option,
        body.theme-dark select option {
            background-color: #1e293b !important;
            color: var(--text-input) !important;
        }

        html.dark input::placeholder,
        html.dark textarea::placeholder,
        body.theme-dark input::placeholder,
        body.theme-dark textarea::placeholder {
            color: var(--text-muted) !important;
        }

        /* Tables in Dark Mode */
        html.dark table thead,
        html.dark thead.bg-surface-container-low\/60,
        html.dark thead.bg-surface-container-low,
        body.theme-dark table thead,
        body.theme-dark thead.bg-surface-container-low\/60,
        body.theme-dark thead.bg-surface-container-low {
            background-color: #1e293b !important;
        }

        html.dark th,
        body.theme-dark th {
            color: var(--text-secondary) !important;
        }

        html.dark td,
        body.theme-dark td {
            color: var(--text-primary) !important;
        }

        /* Table Row Highlights & Hovers */
        html.dark tr.bg-yellow-50\/70, html.dark tr.bg-yellow-50, body.theme-dark tr.bg-yellow-50\/70, body.theme-dark tr.bg-yellow-50 {
            background-color: rgba(234, 179, 8, 0.15) !important;
        }
        html.dark tr.bg-orange-50\/70, html.dark tr.bg-orange-50, body.theme-dark tr.bg-orange-50\/70, body.theme-dark tr.bg-orange-50 {
            background-color: rgba(249, 115, 22, 0.15) !important;
        }
        html.dark tr.bg-red-50\/70, html.dark tr.bg-red-50, body.theme-dark tr.bg-red-50\/70, body.theme-dark tr.bg-red-50 {
            background-color: rgba(239, 68, 68, 0.15) !important;
        }
        html.dark tr:hover, body.theme-dark tr:hover {
            background-color: rgba(255, 255, 255, 0.05) !important;
        }

        /* Links and Dropdowns */
        html.dark .small-link, body.theme-dark .small-link {
            color: #6ffbbe !important;
        }

        html.dark .modal-shell, body.theme-dark .modal-shell {
            background: rgba(2, 6, 23, 0.75) !important;
        }

        html.dark #keywordSuggestions, body.theme-dark #keywordSuggestions {
            background-color: #1e293b !important;
            border-color: #334155 !important;
            color: #f8fafc !important;
        }

        html.dark #keywordSuggestions li, body.theme-dark #keywordSuggestions li {
            border-color: #334155 !important;
            color: #e2e8f0 !important;
        }

        html.dark #keywordSuggestions li:hover, body.theme-dark #keywordSuggestions li:hover {
            background-color: #334155 !important;
        }

        /* Hide spinner up/down arrows on number inputs */
        input[type="number"]::-webkit-inner-spin-button,
        input[type="number"]::-webkit-outer-spin-button {
            -webkit-appearance: none !important;
            margin: 0 !important;
        }
        input[type="number"] {
            -moz-appearance: textfield !important;
        }
    </style>
</head>
<body class="theme-<?= e($activeTheme) ?> bg-background text-on-surface font-body min-h-screen">

<?php
// ── SKELETON HELPERS ───────────────────────────────────────────────────────
// Shared sidebar + topbar chrome used by every portal skeleton
$_skSidebar = '
    <div class="hidden lg:flex w-64 bg-[#0f172a] p-5 flex-col shrink-0 border-r border-slate-800/60 justify-between">
        <div class="space-y-6">
            <div class="flex items-center gap-3 px-2 py-1">
                <div class="w-10 h-10 rounded-xl bg-pink-500/20 skeleton-shimmer shrink-0"></div>
                <div class="space-y-1.5 flex-1">
                    <div class="w-28 h-5 rounded-md skeleton-shimmer"></div>
                    <div class="w-16 h-3 rounded skeleton-shimmer"></div>
                </div>
            </div>
            <div class="space-y-2 pt-2">
                <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
            </div>
        </div>
        <div class="h-14 w-full rounded-2xl skeleton-shimmer"></div>
    </div>';

$_skTopbar = '
    <div class="h-18 px-6 py-4 border-b border-slate-200/60 dark:border-slate-800/80 bg-white dark:bg-[#111827] flex items-center justify-between gap-4 shrink-0">
        <div class="w-60 sm:w-80 md:w-96 h-10 rounded-2xl skeleton-shimmer"></div>
        <div class="flex items-center gap-3">
            <div class="w-9 h-9 rounded-full skeleton-shimmer"></div>
            <div class="w-9 h-9 rounded-full skeleton-shimmer"></div>
            <div class="w-10 h-10 rounded-2xl skeleton-shimmer"></div>
        </div>
    </div>';

// ── Page-title + action-button row (shared by most body skeletons)
$_skTitleRow = '
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div class="space-y-2">
            <div class="w-48 sm:w-64 h-9 rounded-xl skeleton-shimmer"></div>
            <div class="w-32 sm:w-48 h-4 rounded-md skeleton-shimmer"></div>
        </div>
        <div class="w-32 sm:w-36 h-11 rounded-2xl skeleton-shimmer"></div>
    </div>';

// Body content per skeleton type
switch ($skeletonType) {

    // ── DASHBOARD: KPI metrics + financial summary + main grid (alerts, charts, feeds) ──
    case 'dashboard':
        $skBody = '
        <div class="flex-1 p-4 md:p-8 space-y-7 overflow-hidden">' . $_skTitleRow . '
            <!-- 3 METRIC CARDS -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div class="p-6 rounded-2xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-3 shadow-xs">
                    <div class="w-24 h-4 rounded-md skeleton-shimmer"></div>
                    <div class="w-36 h-10 rounded-lg skeleton-shimmer"></div>
                    <div class="w-28 h-3 rounded skeleton-shimmer"></div>
                </div>
                <div class="p-6 rounded-2xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-3 shadow-xs">
                    <div class="w-28 h-4 rounded-md skeleton-shimmer"></div>
                    <div class="w-24 h-10 rounded-lg skeleton-shimmer"></div>
                    <div class="w-32 h-3 rounded skeleton-shimmer"></div>
                </div>
                <div class="p-6 rounded-2xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-3 shadow-xs">
                    <div class="w-24 h-4 rounded-md skeleton-shimmer"></div>
                    <div class="w-20 h-10 rounded-lg skeleton-shimmer"></div>
                    <div class="w-32 h-3 rounded skeleton-shimmer"></div>
                </div>
            </div>

            <!-- FINANCIAL SUMMARY ROW -->
            <div class="p-6 md:p-8 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-4 shadow-xs">
                <div class="flex items-center justify-between mb-2">
                    <div class="w-56 h-6 rounded-lg skeleton-shimmer"></div>
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                </div>
                <div class="grid grid-cols-2 xl:grid-cols-4 gap-4">
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 space-y-2">
                        <div class="w-24 h-3 rounded skeleton-shimmer"></div>
                        <div class="w-32 h-7 rounded-lg skeleton-shimmer"></div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 space-y-2">
                        <div class="w-24 h-3 rounded skeleton-shimmer"></div>
                        <div class="w-28 h-7 rounded-lg skeleton-shimmer"></div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 space-y-2">
                        <div class="w-28 h-3 rounded skeleton-shimmer"></div>
                        <div class="w-32 h-7 rounded-lg skeleton-shimmer"></div>
                    </div>
                    <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/50 space-y-2">
                        <div class="w-20 h-3 rounded skeleton-shimmer"></div>
                        <div class="w-36 h-7 rounded-lg skeleton-shimmer"></div>
                    </div>
                </div>
            </div>

            <!-- MAIN GRID -->
            <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 md:gap-7 items-start">
                <!-- Left (xl:col-span-8): Stock Alerts + Category Breakdown -->
                <div class="xl:col-span-8 space-y-6">
                    <!-- Stock Alerts -->
                    <div class="rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 overflow-hidden shadow-xs">
                        <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl skeleton-shimmer"></div>
                                <div class="space-y-1.5">
                                    <div class="w-32 h-5 rounded skeleton-shimmer"></div>
                                    <div class="w-40 h-3 rounded skeleton-shimmer"></div>
                                </div>
                            </div>
                            <div class="w-28 h-7 rounded-full skeleton-shimmer"></div>
                        </div>
                        <div class="divide-y divide-slate-100 dark:divide-slate-800">
                            <div class="px-6 py-4 flex items-center justify-between"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl skeleton-shimmer"></div><div class="space-y-1"><div class="w-36 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-3 rounded skeleton-shimmer"></div></div></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                            <div class="px-6 py-4 flex items-center justify-between"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl skeleton-shimmer"></div><div class="space-y-1"><div class="w-40 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-3 rounded skeleton-shimmer"></div></div></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                            <div class="px-6 py-4 flex items-center justify-between"><div class="flex items-center gap-3"><div class="w-10 h-10 rounded-xl skeleton-shimmer"></div><div class="space-y-1"><div class="w-32 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-3 rounded skeleton-shimmer"></div></div></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                        </div>
                    </div>

                    <!-- Category Chart Area -->
                    <div class="p-6 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 shadow-xs">
                        <div class="w-44 h-6 rounded-lg skeleton-shimmer mb-6"></div>
                        <div class="h-56 w-full rounded-2xl skeleton-shimmer"></div>
                    </div>
                </div>

                <!-- Right (xl:col-span-4): Top Selling & Recent Activity -->
                <div class="xl:col-span-4 space-y-6">
                    <div class="p-6 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-4 shadow-xs">
                        <div class="w-36 h-5 rounded-lg skeleton-shimmer mb-2"></div>
                        <div class="h-14 w-full rounded-xl skeleton-shimmer"></div>
                        <div class="h-14 w-full rounded-xl skeleton-shimmer"></div>
                        <div class="h-14 w-full rounded-xl skeleton-shimmer"></div>
                    </div>
                    <div class="p-6 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-4 shadow-xs">
                        <div class="w-32 h-5 rounded-lg skeleton-shimmer mb-2"></div>
                        <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                        <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                        <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    </div>
                </div>
            </div>
        </div>';
        break;

    // ── CUSTOMER DASHBOARD: Welcome banner + Recent orders + Recommended grid ──
    case 'customer_dashboard':
        $skBody = '
        <div class="flex-1 p-4 md:p-6 xl:p-8 max-w-[1380px] mx-auto space-y-8 overflow-hidden w-full">
            <!-- WELCOME HERO BANNER -->
            <div class="bg-white dark:bg-[#111827] rounded-[2rem] p-6 md:p-10 flex flex-col md:flex-row md:justify-between md:items-center gap-6 shadow-xs border border-slate-200/70 dark:border-slate-800">
                <div class="space-y-3">
                    <div class="w-64 sm:w-80 h-10 rounded-2xl skeleton-shimmer"></div>
                    <div class="w-40 sm:w-52 h-5 rounded-md skeleton-shimmer"></div>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <div class="w-36 h-12 rounded-xl skeleton-shimmer"></div>
                    <div class="w-36 h-12 rounded-xl skeleton-shimmer"></div>
                </div>
            </div>

            <!-- RECENT ORDERS PANEL -->
            <div class="p-6 md:p-8 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800 shadow-xs space-y-5">
                <div class="flex items-center justify-between mb-4">
                    <div class="w-36 h-6 rounded-lg skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                </div>
                <div class="space-y-4">
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                        <div class="space-y-1.5"><div class="w-28 h-5 rounded skeleton-shimmer"></div><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex items-center gap-3"><div class="w-24 h-8 rounded-lg skeleton-shimmer"></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                        <div class="space-y-1.5"><div class="w-28 h-5 rounded skeleton-shimmer"></div><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex items-center gap-3"><div class="w-24 h-8 rounded-lg skeleton-shimmer"></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                    </div>
                    <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/50 flex flex-col sm:flex-row sm:justify-between sm:items-center gap-3">
                        <div class="space-y-1.5"><div class="w-28 h-5 rounded skeleton-shimmer"></div><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex items-center gap-3"><div class="w-24 h-8 rounded-lg skeleton-shimmer"></div><div class="w-20 h-6 rounded-full skeleton-shimmer"></div></div>
                    </div>
                </div>
            </div>

            <!-- RECOMMENDED FOR YOU GRID -->
            <div class="space-y-4">
                <div class="flex items-center justify-between">
                    <div class="w-48 h-6 rounded-lg skeleton-shimmer"></div>
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                </div>
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4 md:gap-6">
                    ' . implode('', array_fill(0, 4, '
                    <div class="rounded-3xl p-4 bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800 space-y-3 shadow-xs">
                        <div class="aspect-square w-full rounded-2xl skeleton-shimmer"></div>
                        <div class="h-3 w-16 rounded-md skeleton-shimmer"></div>
                        <div class="h-4 w-3/4 rounded-md skeleton-shimmer"></div>
                        <div class="flex items-center justify-between pt-1">
                            <div class="h-5 w-20 rounded-md skeleton-shimmer"></div>
                            <div class="h-8 w-8 rounded-full skeleton-shimmer"></div>
                        </div>
                    </div>')) . '
                </div>
            </div>
        </div>';
        break;

    // ── TABLE: search bar + filter chips + realistic data table ─────────────
    case 'table':
        $skBody = '
        <div class="flex-1 p-4 md:p-8 space-y-5 overflow-hidden">' . $_skTitleRow . '
            <!-- Toolbar -->
            <div class="flex flex-wrap gap-2.5 items-center mb-3">
                <div class="w-20 h-9 rounded-xl skeleton-shimmer"></div>
                <div class="w-24 h-9 rounded-xl skeleton-shimmer"></div>
                <div class="w-20 h-9 rounded-xl skeleton-shimmer"></div>
                <div class="w-28 h-9 rounded-xl skeleton-shimmer"></div>
                <div class="ml-auto w-48 sm:w-64 h-9 rounded-2xl skeleton-shimmer"></div>
            </div>
            <!-- Table panel -->
            <div class="rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 overflow-hidden shadow-xs">
                <!-- Header -->
                <div class="h-12 w-full border-b border-slate-100 dark:border-slate-800/60 px-6 flex items-center gap-6 bg-slate-50/50 dark:bg-slate-800/30">
                    <div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div>
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-40 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-24 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                    <div class="ml-auto w-20 h-4 rounded skeleton-shimmer"></div>
                </div>
                <!-- Rows -->
                <div class="divide-y divide-slate-100 dark:divide-slate-800/50">
                    <div class="h-14 w-full px-6 flex items-center gap-6"><div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-48 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-6 rounded-full skeleton-shimmer"></div><div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div></div>
                    <div class="h-14 w-full px-6 flex items-center gap-6"><div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-40 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-6 rounded-full skeleton-shimmer"></div><div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div></div>
                    <div class="h-14 w-full px-6 flex items-center gap-6"><div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-52 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-6 rounded-full skeleton-shimmer"></div><div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div></div>
                    <div class="h-14 w-full px-6 flex items-center gap-6"><div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-36 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-6 rounded-full skeleton-shimmer"></div><div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div></div>
                    <div class="h-14 w-full px-6 flex items-center gap-6"><div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-44 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-6 rounded-full skeleton-shimmer"></div><div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div></div>
                    <div class="h-14 w-full px-6 flex items-center gap-6"><div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-40 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-6 rounded-full skeleton-shimmer"></div><div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div></div>
                    <div class="h-14 w-full px-6 flex items-center gap-6"><div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-48 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-6 rounded-full skeleton-shimmer"></div><div class="ml-auto w-20 h-8 rounded-xl skeleton-shimmer"></div></div>
                </div>
                <!-- Footer pagination -->
                <div class="h-14 w-full border-t border-slate-100 dark:border-slate-800/60 px-6 flex items-center justify-between">
                    <div class="w-36 h-4 rounded skeleton-shimmer"></div>
                    <div class="flex gap-2"><div class="w-16 h-8 rounded-lg skeleton-shimmer"></div><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div><div class="w-8 h-8 rounded-lg skeleton-shimmer"></div><div class="w-16 h-8 rounded-lg skeleton-shimmer"></div></div>
                </div>
            </div>
        </div>';
        break;

    // ── CARDS: category filter + product card grid ─────────────────────────
    case 'cards':
        $skBody = '
        <div class="flex-1 p-4 md:p-8 space-y-6 overflow-hidden">' . $_skTitleRow . '
            <div class="flex flex-wrap gap-2.5 items-center mb-6">
                <div class="w-16 h-9 rounded-full skeleton-shimmer shrink-0"></div>
                <div class="w-24 h-9 rounded-full skeleton-shimmer shrink-0"></div>
                <div class="w-20 h-9 rounded-full skeleton-shimmer shrink-0"></div>
                <div class="w-24 h-9 rounded-full skeleton-shimmer shrink-0"></div>
                <div class="w-28 h-9 rounded-full skeleton-shimmer shrink-0"></div>
                <div class="ml-auto w-48 sm:w-64 h-9 rounded-2xl skeleton-shimmer"></div>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-4 md:gap-5">
                ' . implode('', array_fill(0, 10, '
                <div class="rounded-3xl p-4 bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-3 shadow-xs">
                    <div class="aspect-square w-full rounded-2xl skeleton-shimmer"></div>
                    <div class="flex items-center justify-between">
                        <div class="h-3 w-16 rounded-full skeleton-shimmer"></div>
                        <div class="h-3 w-10 rounded skeleton-shimmer"></div>
                    </div>
                    <div class="h-4 w-3/4 rounded-md skeleton-shimmer"></div>
                    <div class="flex items-center justify-between pt-1">
                        <div class="h-5 w-20 rounded-md skeleton-shimmer"></div>
                        <div class="h-8 w-8 rounded-full skeleton-shimmer"></div>
                    </div>
                </div>')) . '
            </div>
        </div>';
        break;

    // ── POS / ORDER MANAGEMENT: left product list + right order/summary panel
    case 'pos':
        $skBody = '
        <div class="flex-1 flex overflow-hidden">
            <!-- Left: product/order list -->
            <div class="flex-1 flex flex-col p-4 md:p-6 overflow-hidden border-r border-slate-200/70 dark:border-slate-800/80 space-y-4">
                <!-- Tabs + search -->
                <div class="flex flex-wrap gap-2 items-center">
                    <div class="w-20 h-9 rounded-xl skeleton-shimmer"></div>
                    <div class="w-24 h-9 rounded-xl skeleton-shimmer"></div>
                    <div class="w-20 h-9 rounded-xl skeleton-shimmer"></div>
                    <div class="ml-auto w-44 h-9 rounded-2xl skeleton-shimmer"></div>
                </div>
                <!-- Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 overflow-hidden">
                    ' . implode('', array_fill(0, 6, '
                    <div class="rounded-2xl p-4 bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 flex gap-4 items-start shadow-xs">
                        <div class="w-16 h-16 rounded-xl skeleton-shimmer shrink-0"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-4 w-3/4 rounded-md skeleton-shimmer"></div>
                            <div class="h-3 w-1/2 rounded skeleton-shimmer"></div>
                            <div class="h-5 w-24 rounded-lg skeleton-shimmer"></div>
                        </div>
                        <div class="w-20 h-8 rounded-xl skeleton-shimmer shrink-0"></div>
                    </div>')) . '
                </div>
            </div>
            <!-- Right: order/summary panel -->
            <div class="hidden lg:flex w-80 xl:w-96 flex-col p-5 bg-white dark:bg-[#111827] border-l border-slate-200/70 dark:border-slate-800/80 space-y-4">
                <div class="w-36 h-7 rounded-lg skeleton-shimmer"></div>
                <div class="space-y-3 flex-1">
                    <div class="h-16 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-16 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-16 w-full rounded-xl skeleton-shimmer"></div>
                </div>
                <div class="space-y-3 pt-4 border-t border-slate-100 dark:border-slate-800/60">
                    <div class="flex justify-between"><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-24 h-4 rounded skeleton-shimmer"></div></div>
                    <div class="flex justify-between"><div class="w-16 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div></div>
                    <div class="h-12 w-full rounded-2xl skeleton-shimmer mt-2"></div>
                </div>
            </div>
        </div>';
        break;

    // ── DETAIL / FORM: breadcrumb + big info panel + form fields ──────────
    case 'detail':
        $skBody = '
        <div class="flex-1 p-4 md:p-8 space-y-6 overflow-hidden">
            <!-- Breadcrumb -->
            <div class="flex items-center gap-2">
                <div class="w-20 h-4 rounded skeleton-shimmer"></div>
                <div class="w-3 h-3 rounded skeleton-shimmer"></div>
                <div class="w-32 h-4 rounded skeleton-shimmer"></div>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Main detail card -->
                <div class="lg:col-span-2 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 p-6 space-y-5 shadow-xs">
                    <div class="flex gap-5 items-start">
                        <div class="w-24 h-24 rounded-2xl skeleton-shimmer shrink-0"></div>
                        <div class="flex-1 space-y-3">
                            <div class="w-48 h-7 rounded-lg skeleton-shimmer"></div>
                            <div class="w-32 h-4 rounded skeleton-shimmer"></div>
                            <div class="flex gap-2">
                                <div class="w-20 h-7 rounded-full skeleton-shimmer"></div>
                                <div class="w-20 h-7 rounded-full skeleton-shimmer"></div>
                            </div>
                        </div>
                        <div class="w-24 h-10 rounded-xl skeleton-shimmer shrink-0"></div>
                    </div>
                    <div class="border-t border-slate-100 dark:border-slate-800/60 pt-5 space-y-4">
                        <div class="grid grid-cols-2 gap-4">
                            <div class="space-y-1"><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                            <div class="space-y-1"><div class="w-24 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                            <div class="space-y-1"><div class="w-16 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                            <div class="space-y-1"><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                        </div>
                    </div>
                </div>
                <!-- Side panel -->
                <div class="rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 p-6 space-y-4 shadow-xs">
                    <div class="w-28 h-5 rounded-lg skeleton-shimmer"></div>
                    <div class="h-32 w-full rounded-2xl skeleton-shimmer"></div>
                    <div class="space-y-2 pt-2">
                        <div class="flex justify-between"><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex justify-between"><div class="w-24 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex justify-between"><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-4 rounded skeleton-shimmer"></div></div>
                    </div>
                    <div class="h-11 w-full rounded-2xl skeleton-shimmer mt-2"></div>
                </div>
            </div>
        </div>';
        break;

    // ── CART: item list on left + order summary on right ──────────────────
    case 'cart':
        $skBody = '
        <div class="flex-1 p-4 md:p-8 overflow-hidden">
            <div class="w-48 h-9 rounded-xl skeleton-shimmer mb-6"></div>
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                <!-- Cart items -->
                <div class="lg:col-span-2 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 divide-y divide-slate-100 dark:divide-slate-800/60 overflow-hidden shadow-xs">
                    ' . implode('', array_fill(0, 4, '
                    <div class="p-5 flex gap-4 items-center">
                        <div class="w-5 h-5 rounded skeleton-shimmer shrink-0"></div>
                        <div class="w-16 h-16 rounded-xl skeleton-shimmer shrink-0"></div>
                        <div class="flex-1 space-y-2">
                            <div class="w-3/4 h-4 rounded skeleton-shimmer"></div>
                            <div class="w-1/2 h-3 rounded skeleton-shimmer"></div>
                        </div>
                        <div class="w-24 h-8 rounded-xl skeleton-shimmer shrink-0"></div>
                        <div class="w-20 h-5 rounded skeleton-shimmer shrink-0"></div>
                    </div>')) . '
                </div>
                <!-- Order summary -->
                <div class="rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 p-6 space-y-4 shadow-xs">
                    <div class="w-32 h-6 rounded-lg skeleton-shimmer"></div>
                    <div class="space-y-3">
                        <div class="flex justify-between"><div class="w-20 h-4 rounded skeleton-shimmer"></div><div class="w-20 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex justify-between"><div class="w-16 h-4 rounded skeleton-shimmer"></div><div class="w-16 h-4 rounded skeleton-shimmer"></div></div>
                        <div class="flex justify-between border-t border-slate-100 dark:border-slate-800/60 pt-3"><div class="w-16 h-5 rounded skeleton-shimmer"></div><div class="w-24 h-5 rounded skeleton-shimmer"></div></div>
                    </div>
                    <div class="h-12 w-full rounded-2xl skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-2xl skeleton-shimmer"></div>
                </div>
            </div>
        </div>';
        break;

    // ── NOTIFICATIONS / FEED: list of notification rows ───────────────────
    case 'notifications':
        $skBody = '
        <div class="flex-1 p-4 md:p-8 space-y-5 overflow-hidden">' . $_skTitleRow . '
            <div class="flex flex-wrap gap-2 mb-4">
                <div class="w-16 h-8 rounded-xl skeleton-shimmer"></div>
                <div class="w-28 h-8 rounded-xl skeleton-shimmer"></div>
                <div class="w-20 h-8 rounded-xl skeleton-shimmer"></div>
                <div class="w-24 h-8 rounded-xl skeleton-shimmer"></div>
            </div>
            <div class="rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 overflow-hidden divide-y divide-slate-100 dark:divide-slate-800/60 shadow-xs">
                ' . implode('', array_fill(0, 6, '
                <div class="p-5 flex gap-4 items-start">
                    <div class="w-11 h-11 rounded-2xl skeleton-shimmer shrink-0"></div>
                    <div class="flex-1 space-y-2">
                        <div class="w-3/4 h-4 rounded skeleton-shimmer"></div>
                        <div class="w-full h-3 rounded skeleton-shimmer"></div>
                        <div class="w-1/2 h-3 rounded skeleton-shimmer"></div>
                        <div class="w-28 h-8 rounded-xl skeleton-shimmer mt-1"></div>
                    </div>
                    <div class="w-28 h-3 rounded skeleton-shimmer shrink-0"></div>
                </div>')) . '
            </div>
        </div>';
        break;

    // ── SETTINGS: tabs + form panels stacked vertically ───────────────────
    case 'settings':
        $skBody = '
        <div class="flex-1 p-4 md:p-8 space-y-6 overflow-hidden">
            <div class="w-36 h-9 rounded-xl skeleton-shimmer mb-2"></div>
            <!-- Tabs -->
            <div class="flex gap-2 border-b border-slate-200 dark:border-slate-800 pb-3">
                <div class="w-28 h-9 rounded-xl skeleton-shimmer"></div>
                <div class="w-28 h-9 rounded-xl skeleton-shimmer"></div>
                <div class="w-24 h-9 rounded-xl skeleton-shimmer"></div>
                <div class="w-24 h-9 rounded-xl skeleton-shimmer"></div>
            </div>
            <!-- Profile / Business Header Panel -->
            <div class="rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 p-6 space-y-5 shadow-xs">
                <div class="flex items-center gap-4">
                    <div class="w-20 h-20 rounded-full skeleton-shimmer shrink-0"></div>
                    <div class="space-y-2">
                        <div class="w-40 h-6 rounded-lg skeleton-shimmer"></div>
                        <div class="w-28 h-4 rounded skeleton-shimmer"></div>
                    </div>
                </div>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-3 border-t border-slate-100 dark:border-slate-800">
                    <div class="space-y-1"><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                    <div class="space-y-1"><div class="w-24 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                    <div class="space-y-1"><div class="w-20 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                    <div class="space-y-1"><div class="w-28 h-3 rounded skeleton-shimmer"></div><div class="h-11 w-full rounded-xl skeleton-shimmer"></div></div>
                </div>
                <div class="h-11 w-32 rounded-2xl skeleton-shimmer ml-auto"></div>
            </div>
            <!-- Secondary Panel -->
            <div class="rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 p-6 space-y-5 shadow-xs">
                <div class="w-36 h-5 rounded-lg skeleton-shimmer"></div>
                <div class="space-y-4">
                    <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-11 w-full rounded-xl skeleton-shimmer"></div>
                </div>
                <div class="h-11 w-32 rounded-2xl skeleton-shimmer ml-auto"></div>
            </div>
        </div>';
        break;

    // ── DEFAULT: generic title + single content block ─────────────────────
    default:
        $skBody = '
        <div class="flex-1 p-4 md:p-8 space-y-6 overflow-hidden">' . $_skTitleRow . '
            <div class="p-6 rounded-3xl bg-white dark:bg-[#111827] border border-slate-200/70 dark:border-slate-800/80 space-y-4 shadow-xs">
                <div class="flex justify-between items-center border-b border-slate-100 dark:border-slate-800/60 pb-4">
                    <div class="flex gap-3">
                        <div class="w-20 h-8 rounded-xl skeleton-shimmer"></div>
                        <div class="w-20 h-8 rounded-xl skeleton-shimmer"></div>
                        <div class="w-20 h-8 rounded-xl skeleton-shimmer"></div>
                    </div>
                    <div class="w-48 h-8 rounded-xl skeleton-shimmer"></div>
                </div>
                <div class="space-y-3 pt-2">
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                    <div class="h-12 w-full rounded-xl skeleton-shimmer"></div>
                </div>
            </div>
        </div>';
        break;
}
?>
<!-- GLOBAL PORTAL SKELETON LOADER (ADMIN, STAFF, CUSTOMER) -->
<div id="portalPageSkeleton" class="page-skeleton-overlay fixed inset-0 z-[9999] bg-[#f8fafc] dark:bg-[#0f172a] flex overflow-hidden pointer-events-none select-none" aria-hidden="true">
    <?php echo $_skSidebar; ?>
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden bg-[#f8fafc] dark:bg-[#0f172a]">
        <?php echo $_skTopbar; ?>
        <?php echo $skBody; ?>
    </div>
</div>
<script>
    (function(){
        var dismissed = false;
        function dismissPortalSkeleton(){
            if (dismissed) return;
            var el = document.getElementById('portalPageSkeleton');
            if (el && !el.classList.contains('skeleton-fade-out')) {
                el.classList.add('skeleton-fade-out');
                setTimeout(function(){
                    if (el && el.parentNode) el.parentNode.removeChild(el);
                }, 350);
            }
            dismissed = true;
        }

        if (document.readyState === 'complete' || document.readyState === 'interactive') {
            setTimeout(dismissPortalSkeleton, 180);
        } else {
            window.addEventListener('DOMContentLoaded', function(){
                setTimeout(dismissPortalSkeleton, 180);
            });
            window.addEventListener('load', function(){
                setTimeout(dismissPortalSkeleton, 180);
            });
        }
        // Safety fallback timer so skeleton never permanently hangs
        setTimeout(dismissPortalSkeleton, 1800);
    })();
</script>
<?php
}

function sidebar_link_class(string $page, string $current): string
{
    $active = $page === $current;

    if ($active) {
        return 'flex items-center gap-3 px-4 py-3 mx-2 rounded-xl bg-[#e91e63] text-white font-bold shadow-lg shadow-[#e91e63]/30 transition-all scale-[1.02]';
    }

    return 'flex items-center gap-3 px-4 py-3 mx-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all duration-200';
}

function sidebar_sublink_class(string $page, string $current): string
{
    $active = $page === $current;

    if ($active) {
        return 'flex items-center gap-3 pl-8 pr-4 py-2 mx-2 rounded-xl bg-[#e91e63] text-white font-bold shadow-md shadow-[#e91e63]/25 transition-all scale-[1.01]';
    }

    return 'flex items-center gap-3 pl-8 pr-4 py-2 mx-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all duration-150';
}

function render_sidebar(string $current): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    global $pdo;
    $business = get_business_profile($pdo);

    $userType = $_SESSION['user']['user_type'] ?? 'admin';

    $isAdmin = $userType === 'admin';
    $isCustomer = $userType === 'customer';
    $isStaff = $userType === 'staff';
?>
<style>
/* Sidebar collapse styles */
.app-sidebar { transition: width 0.3s cubic-bezier(0.4,0,0.2,1), transform 0.3s cubic-bezier(0.4,0,0.2,1); }
.app-sidebar.sidebar-collapsed { width: 68px !important; }
.app-sidebar.sidebar-collapsed .sidebar-label,
.app-sidebar.sidebar-collapsed .sidebar-portal-badge { display: none !important; }
.app-sidebar.sidebar-collapsed .sidebar-header { padding-left: 0.5rem !important; padding-right: 0.5rem !important; margin-bottom: 1rem !important; }
.app-sidebar.sidebar-collapsed .sidebar-logo-wrap { margin-bottom: 0 !important; max-width: 44px !important; }
.app-sidebar.sidebar-collapsed .sidebar-icon-only { justify-content: center !important; padding-left: 0 !important; padding-right: 0 !important; }
.app-sidebar.sidebar-collapsed details summary .material-symbols-outlined.sidebar-chevron { display: none !important; }
.app-sidebar.sidebar-collapsed details[open] > div { display: none !important; }
.app-sidebar.sidebar-collapsed nav a,
.app-sidebar.sidebar-collapsed nav summary,
.app-sidebar.sidebar-collapsed .sidebar-logout { justify-content: center !important; padding-left: 0 !important; padding-right: 0 !important; gap: 0 !important; }
.content-shell { transition: margin-left 0.3s cubic-bezier(0.4,0,0.2,1); }
#sidebarToggleTab { transition: left 0.3s cubic-bezier(0.4,0,0.2,1); left: 256px; display: flex; }
.sidebar-collapsed-tab { left: 68px !important; }
@media (max-width: 1023px) { #sidebarToggleTab { display: none !important; } }
</style>
<div id="sidebarOverlay" class="fixed inset-0 bg-slate-900/50 z-40 hidden transition-opacity duration-300"></div>
    <!-- Floating toggle button removed -->
<aside id="mobileSidebar" class="app-sidebar h-[100dvh] pt-4 pb-8 sm:pb-4 w-64 fixed left-0 top-0 bg-[#0f172a] flex flex-col shadow-2xl z-50 overflow-y-auto transform -translate-x-full lg:translate-x-0 transition-transform duration-300">
    <!-- Sidebar Header: Logo + Portal Badge -->
    <div class="sidebar-header px-5 mb-8 flex flex-col items-center text-center relative transition-all duration-300">

        <div class="sidebar-logo-wrap w-full max-w-[140px] mb-4 flex items-center justify-center transition-all duration-300">
            <?php
                $dashLink = 'dashboard.php';
                if ($isStaff)    $dashLink = 'staff_dashboard.php';
                elseif ($isCustomer) $dashLink = 'customer_dashboard.php';
            ?>
            <a href="<?= $dashLink ?>" title="Go to Dashboard">
                <img src="<?= e($business['business_logo']) ?>" alt="<?= e($business['business_name']) ?>" class="w-full max-h-24 object-contain drop-shadow-md hover:opacity-80 transition-opacity">
            </a>
        </div>
        <p class="sidebar-portal-badge text-white text-[10px] font-black uppercase tracking-[0.2em] px-3 py-1 rounded-full bg-white/5 border border-white/5">
            <?php if ($isAdmin): ?>
                Admin Portal
            <?php elseif ($isCustomer): ?>
                Customer Portal
            <?php elseif ($isStaff): ?>
                Staff Portal
            <?php else: ?>
                User Portal
            <?php endif; ?>
        </p>
    </div>

    <nav class="flex-1 space-y-1">
        <?php if ($isAdmin): ?>
            <a class="<?= sidebar_link_class('dashboard.php', $current) ?> sidebar-icon-only" href="dashboard.php">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="sidebar-label">Dashboard</span>
            </a>

            <a class="<?= sidebar_link_class('products.php', $current) ?> sidebar-icon-only" href="products.php">
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="sidebar-label">POS</span>
            </a>

            <?php 
            $isSalesActive = in_array($current, ['sales.php', 'sales_analysis.php'], true);
            ?>
            <details class="group" <?= $isSalesActive ? 'open' : '' ?>>
                <summary class="flex items-center justify-between px-4 py-3 mx-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all duration-200 cursor-pointer list-none [&::-webkit-details-marker]:hidden sidebar-icon-only <?= $isSalesActive ? 'text-white bg-white/5 font-semibold' : '' ?>">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined">payments</span>
                        <span class="sidebar-label">Sales</span>
                    </div>
                    <span class="material-symbols-outlined transition-transform duration-200 group-open:rotate-180 text-slate-500 group-hover:text-white sidebar-chevron sidebar-label">keyboard_arrow_down</span>
                </summary>
                <div class="mt-1 space-y-1">
                    <a class="<?= sidebar_sublink_class('sales.php', $current) ?> sidebar-icon-only" href="sales.php">
                        <span class="material-symbols-outlined text-[20px]">payments</span>
                        <span class="sidebar-label">Sales Summary</span>
                    </a>
                    <a class="<?= sidebar_sublink_class('sales_analysis.php', $current) ?> sidebar-icon-only" href="sales_analysis.php">
                        <span class="material-symbols-outlined text-[20px]">insights</span>
                        <span class="sidebar-label">Sales Analysis</span>
                    </a>
                </div>
            </details>

            <a class="<?= sidebar_link_class('transactions.php', $current) ?> sidebar-icon-only" href="transactions.php">
                <span class="material-symbols-outlined">receipt_long</span>
                <span class="sidebar-label">Transactions</span>
            </a>

            <?php 
            $isInventoryActive = in_array($current, ['inventory.php', 'price_management.php', 'bulk_restock.php', 'damaged_inventory.php'], true);
            ?>
            <details class="group" <?= $isInventoryActive ? 'open' : '' ?>>
                <summary class="flex items-center justify-between px-4 py-3 mx-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all duration-200 cursor-pointer list-none [&::-webkit-details-marker]:hidden sidebar-icon-only <?= $isInventoryActive ? 'text-white bg-white/5 font-semibold' : '' ?>">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined">warehouse</span>
                        <span class="sidebar-label">Inventory</span>
                    </div>
                    <span class="material-symbols-outlined transition-transform duration-200 group-open:rotate-180 text-slate-500 group-hover:text-white sidebar-chevron sidebar-label">keyboard_arrow_down</span>
                </summary>
                <div class="mt-1 space-y-1">
                    <a class="<?= sidebar_sublink_class('inventory.php', $current) ?> sidebar-icon-only" href="inventory.php">
                        <span class="material-symbols-outlined text-[20px]">inventory</span>
                        <span class="sidebar-label">Stock Overview</span>
                    </a>
                    <a class="<?= sidebar_sublink_class('price_management.php', $current) ?> sidebar-icon-only" href="price_management.php">
                        <span class="material-symbols-outlined text-[20px]">sell</span>
                        <span class="sidebar-label">Price Management</span>
                    </a>
                    <a class="<?= sidebar_sublink_class('bulk_restock.php', $current) ?> sidebar-icon-only" href="bulk_restock.php">
                        <span class="material-symbols-outlined text-[20px]">local_shipping</span>
                        <span class="sidebar-label">Bulk Restock</span>
                    </a>
                    <a class="<?= sidebar_sublink_class('damaged_inventory.php', $current) ?> sidebar-icon-only" href="damaged_inventory.php">
                        <span class="material-symbols-outlined text-[20px]">assignment_late</span>
                        <span class="sidebar-label">Damaged Items</span>
                    </a>
                </div>
            </details>



            <a class="<?= sidebar_link_class('archived.php', $current) ?> sidebar-icon-only" href="archived.php">
                <span class="material-symbols-outlined">archive</span>
                <span class="sidebar-label">Archive</span>
            </a>

            <a class="<?= sidebar_link_class('activity_logs.php', $current) ?> sidebar-icon-only" href="activity_logs.php">
                <span class="material-symbols-outlined">history</span>
                <span class="sidebar-label">Activity Logs</span>
            </a>

            <?php 
            $isSettingsActive = in_array($current, ['settings.php', 'accounts.php'], true);
            ?>
            <details class="group" <?= $isSettingsActive ? 'open' : '' ?>>
                <summary class="flex items-center justify-between px-4 py-3 mx-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all duration-200 cursor-pointer list-none [&::-webkit-details-marker]:hidden sidebar-icon-only <?= $isSettingsActive ? 'text-white bg-white/5 font-semibold' : '' ?>">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined">settings</span>
                        <span class="sidebar-label">Settings</span>
                    </div>
                    <span class="material-symbols-outlined transition-transform duration-200 group-open:rotate-180 text-slate-500 group-hover:text-white sidebar-chevron sidebar-label">keyboard_arrow_down</span>
                </summary>
                <div class="mt-1 space-y-1">
                    <a class="<?= sidebar_sublink_class('settings.php', $current) ?> sidebar-icon-only" href="settings.php">
                        <span class="material-symbols-outlined text-[20px]">tune</span>
                        <span class="sidebar-label">General Settings</span>
                    </a>
                    <a class="<?= sidebar_sublink_class('accounts.php', $current) ?> sidebar-icon-only" href="accounts.php">
                        <span class="material-symbols-outlined text-[20px]">manage_accounts</span>
                        <span class="sidebar-label">Account Management</span>
                    </a>
                </div>
            </details>

        <?php elseif ($isCustomer): ?>
            <a class="<?= sidebar_link_class('customer_dashboard.php', $current) ?> sidebar-icon-only" href="customer_dashboard.php">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="sidebar-label">Dashboard</span>
            </a>

            <a class="<?= sidebar_link_class('customer_product.php', $current) ?> sidebar-icon-only" href="customer_product.php">
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="sidebar-label">Products</span>
            </a>

            <a class="<?= sidebar_link_class('customer_order.php', $current) ?> sidebar-icon-only" href="customer_order.php">
                <span class="material-symbols-outlined">receipt_long</span>
                <span class="sidebar-label">Orders</span>
            </a>

            <a class="<?= sidebar_link_class('customer_cart.php', $current) ?> sidebar-icon-only" href="customer_cart.php">
                <span class="material-symbols-outlined">shopping_cart</span>
                <span class="sidebar-label">Cart</span>
            </a>

            <a class="<?= sidebar_link_class('customer_settings.php', $current) ?> sidebar-icon-only" href="customer_settings.php">
                <span class="material-symbols-outlined">settings</span>
                <span class="sidebar-label">Settings</span>
            </a>

        <?php elseif ($isStaff): ?>
            <a class="<?= sidebar_link_class('staff_dashboard.php', $current) ?> sidebar-icon-only" href="staff_dashboard.php">
                <span class="material-symbols-outlined">dashboard</span>
                <span class="sidebar-label">Dashboard</span>
            </a>

            <a class="<?= sidebar_link_class('staff_products.php', $current) ?> sidebar-icon-only" href="staff_products.php">
                <span class="material-symbols-outlined">inventory_2</span>
                <span class="sidebar-label">POS</span>
            </a>

            <?php 
            $isStaffInventoryActive = in_array($current, ['staff_inventory.php', 'bulk_restock.php'], true);
            ?>
            <details class="group" <?= $isStaffInventoryActive ? 'open' : '' ?>>
                <summary class="flex items-center justify-between px-4 py-3 mx-2 rounded-xl text-slate-400 hover:text-white hover:bg-white/5 transition-all duration-200 cursor-pointer list-none [&::-webkit-details-marker]:hidden sidebar-icon-only <?= $isStaffInventoryActive ? 'text-white bg-white/5 font-semibold' : '' ?>">
                    <div class="flex items-center gap-3">
                        <span class="material-symbols-outlined">warehouse</span>
                        <span class="sidebar-label">Inventory</span>
                    </div>
                    <span class="material-symbols-outlined transition-transform duration-200 group-open:rotate-180 text-slate-500 group-hover:text-white sidebar-chevron sidebar-label">keyboard_arrow_down</span>
                </summary>
                <div class="mt-1 space-y-1">
                    <a class="<?= sidebar_sublink_class('staff_inventory.php', $current) ?> sidebar-icon-only" href="staff_inventory.php">
                        <span class="material-symbols-outlined text-[20px]">inventory</span>
                        <span class="sidebar-label">Stock Overview</span>
                    </a>
                    <a class="<?= sidebar_sublink_class('bulk_restock.php', $current) ?> sidebar-icon-only" href="bulk_restock.php">
                        <span class="material-symbols-outlined text-[20px]">local_shipping</span>
                        <span class="sidebar-label">Bulk Restock</span>
                    </a>
                </div>
            </details>

            <a class="<?= sidebar_link_class('staff_sales.php', $current) ?> sidebar-icon-only" href="staff_sales.php">
                <span class="material-symbols-outlined">payments</span>
                <span class="sidebar-label">Sales Summary</span>
            </a>

            <a class="<?= sidebar_link_class('staff_pickup_delivery.php', $current) ?> sidebar-icon-only" href="staff_pickup_delivery.php">
                <span class="material-symbols-outlined">local_shipping</span>
                <span class="sidebar-label">Pick Up & Delivery</span>
            </a>

            <a class="<?= sidebar_link_class('staff_settings.php', $current) ?> sidebar-icon-only" href="staff_settings.php">
                <span class="material-symbols-outlined">settings</span>
                <span class="sidebar-label">Settings</span>
            </a>
            
        <?php endif; ?>
    </nav>

    <div class="px-3 mt-auto space-y-3">
        <button onclick="openGlobalLogoutModal()" class="sidebar-logout flex w-full items-center gap-3 text-slate-400 px-4 py-3 hover:text-white hover:bg-white/5 transition-all duration-200 rounded-xl font-semibold">
            <span class="material-symbols-outlined">logout</span>
            <span class="sidebar-label">Logout</span>
        </button>
    </div>
</aside>
<script>
(function() {
    var sidebar  = document.getElementById('mobileSidebar');
    var content  = null; 
    
    // Default desktop state
    var collapsed = true;

    function getPageWrappers() {
        if (!content) return [];
        var results = [];
        var children = content.children;
        for (var i = 0; i < children.length; i++) {
            var el = children[i];
            if (el.tagName !== 'HEADER' && el.tagName !== 'SCRIPT') {
                results.push(el);
                var inner = el.querySelector('.mx-auto');
                if (inner && inner !== el) results.push(inner);
            }
        }
        var allMxAuto = content.querySelectorAll(':scope > div.mx-auto, :scope > div > div.mx-auto');
        allMxAuto.forEach(function(el) {
            if (results.indexOf(el) === -1) results.push(el);
        });
        return results;
    }

    function applyState() {
        content = document.querySelector('.content-shell');
        var isDesktop = window.innerWidth >= 1024;

        if (isDesktop) {
            if (collapsed) {
                if (sidebar) sidebar.classList.add('sidebar-collapsed');
                if (content) {
                    content.style.marginLeft = '68px';
                    getPageWrappers().forEach(function(el) {
                        el.style.maxWidth = 'none';
                        el.style.width = '100%';
                    });
                }
            } else {
                if (sidebar) sidebar.classList.remove('sidebar-collapsed');
                if (content) {
                    // Match the 256px (w-64) sidebar width
                    content.style.marginLeft = '256px';
                    getPageWrappers().forEach(function(el) {
                        el.style.maxWidth = '';
                        el.style.width = '';
                    });
                }
            }
        } else {
            // Mobile resets
            if (sidebar) sidebar.classList.remove('sidebar-collapsed');
            if (content) content.style.marginLeft = '';
        }
    }

    // Apply sidebar visual state immediately before DOM content loads
    if (window.innerWidth >= 1024 && sidebar) {
        sidebar.classList.add('sidebar-collapsed');
    }
    
    window.applySidebarState = applyState;

    document.addEventListener('DOMContentLoaded', applyState);
    window.addEventListener('resize', applyState);

    if (sidebar) {
        sidebar.addEventListener('mouseenter', function() {
            if (window.innerWidth >= 1024) {
                collapsed = false;
                applyState();
            }
        });
        sidebar.addEventListener('mouseleave', function() {
            if (window.innerWidth >= 1024) {
                collapsed = true;
                applyState();
            }
        });
    }

    // Mobile toggle (existing hamburger)
    var toggleBtn = document.getElementById('sidebarToggle');
    var overlay   = document.getElementById('sidebarOverlay');
    if (toggleBtn) {
        toggleBtn.addEventListener('click', function() {
            sidebar.classList.toggle('-translate-x-full');
            overlay.classList.toggle('hidden');
        });
    }
    if (overlay) {
        overlay.addEventListener('click', function() {
            sidebar.classList.add('-translate-x-full');
            overlay.classList.add('hidden');
        });
    }
})();
</script>
<?php
}

function render_topbar(string $placeholder = 'Search archive...', bool $showNotifications = true): void
{
    global $pdo;
    $user = current_user();
    $userType = strtolower($user['user_type'] ?? '');
    $isCustomer = ($user && $userType === 'customer');
?>
<header class="flex justify-between items-center px-4 md:px-8 py-4 w-full bg-[#f7f9fb]/80 backdrop-blur-xl sticky top-0 z-40">
    <div class="flex items-center gap-4 flex-1">
        <button id="sidebarToggle" class="lg:hidden p-2 rounded-xl hover:bg-slate-200/50 dark:hover:bg-slate-800 text-slate-500 hover:text-slate-900 dark:hover:text-white transition-colors flex items-center justify-center mr-1" aria-label="Toggle Sidebar">
            <span class="material-symbols-outlined text-2xl">menu</span>
        </button>
        <?php if ($placeholder !== ''): ?>
        <div class="relative w-full max-w-md">
            <span class="material-symbols-outlined absolute left-3 top-1/2 -translate-y-1/2 text-slate-400">search</span>
            <input class="w-full pl-10 pr-4 py-2.5 bg-surface-container-lowest rounded-xl border border-outline-variant/10 focus:ring-2 focus:ring-primary/20 text-sm" placeholder="<?= e($placeholder) ?>" type="text" data-search-input />
        </div>
        <?php endif; ?>
    </div>
    <div class="flex items-center gap-6">
        <?php if ($showNotifications): ?>
            <?php 
                $isCustomer = ($user && ($user['user_type'] ?? '') === 'customer');
                $userType = $user['user_type'] ?? '';
                $unreadCount = 0;
                if ($isCustomer) {
                    $unreadCount = fetch_one($pdo, "SELECT COUNT(*) as total FROM customer_notifications WHERE customer_id = ? AND is_read = 0", [(int)$user['id']])['total'] ?? 0;
                } else if ($userType === 'staff') {
                    $unreadCount = fetch_one($pdo, "SELECT COUNT(*) as total FROM system_notifications WHERE (target_role = 'staff' OR target_role = 'all') AND title != 'New Payment Verification' AND is_read = 0")['total'] ?? 0;
                } else if ($userType === 'admin') {
                    if (function_exists('check_and_notify_stock_alerts')) {
                        try {
                            check_and_notify_stock_alerts($pdo);
                        } catch (Throwable $e) {}
                    }
                    $unreadCount = fetch_one($pdo, "SELECT COUNT(*) as total FROM system_notifications WHERE (target_role = 'admin' OR target_role = 'all') AND is_read = 0")['total'] ?? 0;
                }
            ?>
            <div class="notification-wrapper relative">
                <button
                    id="notificationBtn"
                    class="text-outline hover:text-primary transition-colors relative w-10 h-10 flex items-center justify-center"
                    type="button"
                    aria-label="Notifications"
                    data-is-customer="<?= $isCustomer ? 'true' : 'false' ?>"
                    data-user-type="<?= e($user['user_type'] ?? '') ?>"
                >
                    <span class="material-symbols-outlined">notifications</span>
                    <span
                        id="notificationCount"
                        class="<?= $unreadCount > 0 ? 'flex' : 'hidden' ?> absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-error text-white text-[10px] font-bold items-center justify-center leading-none"
                    ><?= (int)$unreadCount ?></span>
                </button>

                <div
                    id="notificationDropdown"
                    class="hidden fixed top-[80px] left-4 right-4 sm:absolute sm:top-auto sm:left-auto sm:right-0 sm:mt-3 w-auto sm:w-[420px] bg-white rounded-2xl shadow-xl border border-surface-container-high z-[95] overflow-hidden flex flex-col"
                >
                    <div class="px-5 py-4 border-b border-outline-variant/15 flex justify-between items-center">
                        <div>
                            <h4 class="font-semibold text-lg"><?= $isCustomer ? 'Your Notifications' : 'Notifications' ?></h4>
                            <p class="text-xs text-secondary mt-1"><?= $isCustomer ? 'Order updates and payment alerts' : 'System alerts and stock updates' ?></p>
                        </div>
                        <button onclick="markAllRead()" class="text-[10px] font-bold text-primary hover:underline">Mark all read</button>
                    </div>

                    <!-- Category Filter Tabs -->
                    <div class="px-3 py-2.5 border-b border-outline-variant/10 bg-surface-container-lowest/50">
                        <div id="notificationTabs" class="flex flex-wrap items-center gap-1.5 text-[11px] sm:text-xs">
                            <button type="button" data-filter="all" onclick="filterNotifications('all')" class="notif-tab active px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl font-bold transition-all text-white bg-[#EC1760] shadow-xs">
                                All
                            </button>
                            <?php if (!$isCustomer): ?>
                            <button type="button" data-filter="stock_alerts" onclick="filterNotifications('stock_alerts')" class="notif-tab px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl font-medium transition-all text-secondary hover:text-on-surface hover:bg-surface-container-low">
                                Stock Alerts
                            </button>
                            <?php endif; ?>
                            <?php if ($user && ($user['user_type'] ?? '') === 'staff'): ?>
                            <button type="button" data-filter="order_preparation" onclick="filterNotifications('order_preparation')" class="notif-tab px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl font-medium transition-all text-secondary hover:text-on-surface hover:bg-surface-container-low">
                                Order Preparation
                            </button>
                            <?php else: ?>
                            <button type="button" data-filter="online_payments" onclick="filterNotifications('online_payments')" class="notif-tab px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl font-medium transition-all text-secondary hover:text-on-surface hover:bg-surface-container-low">
                                Online Payments
                            </button>
                            <button type="button" data-filter="orders" onclick="filterNotifications('orders')" class="notif-tab px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl font-medium transition-all text-secondary hover:text-on-surface hover:bg-surface-container-low">
                                Orders
                            </button>
                            <?php endif; ?>
                            <?php if (!$isCustomer && ($user['user_type'] ?? '') !== 'staff'): ?>
                            <button type="button" data-filter="customers" onclick="filterNotifications('customers')" class="notif-tab px-2.5 py-1 sm:px-3 sm:py-1.5 rounded-lg sm:rounded-xl font-medium transition-all text-secondary hover:text-on-surface hover:bg-surface-container-low">
                                Customers
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div id="notificationList" class="max-h-[360px] overflow-y-auto">
                        <div class="px-5 py-4 text-secondary text-sm">Loading...</div>
                    </div>

                    <div class="px-5 py-3 border-t border-outline-variant/15 bg-surface-container-lowest text-center">
                        <a href="<?= $isCustomer ? 'customer_notifications_all.php' : 'system_notifications_all.php' ?>" class="text-xs font-bold text-primary hover:underline">See all notifications</a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($user && ($user['user_type'] ?? '') === 'customer'): ?>
            <a href="customer_inbox.php" class="text-outline hover:text-primary transition-colors relative w-10 h-10 flex items-center justify-center" title="Inbox / Support">
                <span class="material-symbols-outlined">chat</span>
                <?php
                // Temporary static count, will implement real count when table is created
                $inboxCount = 0;
                try {
                    $inboxCount = fetch_one($pdo, "SELECT COUNT(*) as total FROM chat_messages WHERE receiver_id = ? AND is_read = 0", [(int)$user['id']])['total'] ?? 0;
                } catch(Throwable $e) {}
                ?>
                <span class="<?= $inboxCount > 0 ? 'flex' : 'hidden' ?> topbar-inbox-count absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-blue-500 text-white text-[10px] font-bold items-center justify-center leading-none"><?= (int)$inboxCount ?></span>
            </a>

            <a href="customer_cart.php" class="text-outline hover:text-primary transition-colors relative w-10 h-10 flex items-center justify-center">
                <span class="material-symbols-outlined">shopping_cart</span>
                <?php
                $cartCount = fetch_one($pdo, "SELECT COUNT(*) as total FROM cart_items WHERE customer_id = ?", [(int)$user['id']])['total'] ?? 0;
                ?>
                <span class="<?= $cartCount > 0 ? 'flex' : 'hidden' ?> topbar-cart-count absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-emerald-500 text-white text-[10px] font-bold items-center justify-center leading-none"><?= (int)$cartCount ?></span>
            </a>
        <?php elseif ($user && ($user['user_type'] ?? '') === 'admin'): ?>
            <a href="admin_inbox.php" class="text-outline hover:text-primary transition-colors relative w-10 h-10 flex items-center justify-center" title="Customer Inquiries">
                <span class="material-symbols-outlined">forum</span>
                <?php
                $adminInboxCount = 0;
                try {
                    // Count unique customers with unread messages sent to admin (receiver_id is null or admin's id)
                    $adminInboxCount = fetch_one($pdo, "SELECT COUNT(DISTINCT sender_id) as total FROM chat_messages WHERE (receiver_id IS NULL OR receiver_id = ?) AND is_read = 0", [(int)$user['id']])['total'] ?? 0;
                } catch(Throwable $e) {}
                ?>
                <span class="<?= $adminInboxCount > 0 ? 'flex' : 'hidden' ?> topbar-inbox-count absolute -top-1 -right-1 min-w-[18px] h-[18px] px-1 rounded-full bg-primary text-white text-[10px] font-bold items-center justify-center leading-none"><?= (int)$adminInboxCount ?></span>
            </a>
        <?php endif; ?>

        <?php
        $settingsPage = 'settings.php';
        if ($user) {
            $userType = strtolower($user['user_type'] ?? '');
            if ($userType === 'staff') {
                $settingsPage = 'staff_settings.php';
            } elseif ($userType === 'customer') {
                $settingsPage = 'customer_settings.php';
            }
        }
        ?>

        <!-- Refresh Button Removed for Real-Time Sync -->

        <?php if ($isCustomer): ?>
            <!-- Customer Profile Dropdown Wrapper -->
            <div class="relative pl-4 md:pl-6 border-l border-outline-variant/15" id="customerProfileDropdownWrapper">
                <button
                    type="button"
                    id="customerProfileMenuBtn"
                    class="flex items-center gap-3 text-left focus:outline-hidden group cursor-pointer"
                    aria-expanded="false"
                    aria-haspopup="true"
                    aria-label="Customer profile menu"
                >
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-on-surface group-hover:text-primary transition-colors leading-tight"><?= e($user['full_name'] ?? 'Customer') ?></p>
                        <p class="text-[10px] uppercase tracking-wider text-secondary font-bold leading-tight mt-0.5">Customer</p>
                    </div>
                    <div class="relative">
                        <img
                            alt="Customer Avatar"
                            class="w-10 h-10 rounded-full object-cover ring-2 ring-primary/20 group-hover:ring-primary/60 transition-all shadow-xs"
                            src="<?= e(!empty($user['avatar_url']) ? $user['avatar_url'] : current_avatar()) ?>"
                            onerror="this.onerror=null; this.src='assets/images/default_facebook_avatar.svg';"
                        />
                        <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 bg-emerald-500 border-2 border-white rounded-full"></span>
                    </div>
                    <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-transform duration-200 text-lg hidden sm:inline-block" id="customerProfileChevron">expand_more</span>
                </button>

                <!-- Customer Dropdown Menu -->
                <div
                    id="customerProfileDropdown"
                    class="hidden fixed top-[72px] left-4 right-4 sm:absolute sm:top-full sm:left-auto sm:right-0 sm:mt-2.5 w-auto sm:w-72 bg-white rounded-2xl shadow-xl border border-slate-100 z-[95] overflow-hidden transition-all duration-200 animate-in fade-in zoom-in-95"
                >
                    <!-- 1. Profile Information Header -->
                    <div class="p-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-3.5">
                        <img
                            alt="Profile Avatar"
                            class="w-12 h-12 rounded-full object-cover ring-2 ring-primary/20 shrink-0"
                            src="<?= e(!empty($user['avatar_url']) ? $user['avatar_url'] : current_avatar()) ?>"
                            onerror="this.onerror=null; this.src='assets/images/default_facebook_avatar.svg';"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-900 truncate"><?= e($user['full_name'] ?? 'Customer') ?></p>
                            <p class="text-xs text-slate-500 truncate" title="<?= e($user['email'] ?? '') ?>"><?= e($user['email'] ?? 'No email') ?></p>
                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-pink-50 text-[#EC1760]">
                                <span class="w-1.5 h-1.5 rounded-full bg-[#EC1760]"></span>
                                Customer Account
                            </span>
                        </div>
                    </div>

                    <!-- Menu Items -->
                    <div class="p-2 space-y-1">
                        <!-- Settings -->
                        <a
                            href="customer_settings.php"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 hover:text-[#EC1760] hover:bg-pink-50/60 transition-colors group"
                        >
                            <span class="w-8 h-8 rounded-lg bg-slate-100 group-hover:bg-pink-100 group-hover:text-[#EC1760] text-slate-600 flex items-center justify-center transition-colors">
                                <span class="material-symbols-outlined text-lg">settings</span>
                            </span>
                            <div class="flex-1">
                                <p class="leading-tight">Settings</p>
                                <p class="text-[11px] font-normal text-slate-400 group-hover:text-pink-600/80">Profile, addresses & security</p>
                            </div>
                        </a>
                    </div>

                    <!-- Divider -->
                    <div class="border-t border-slate-100 my-0.5"></div>

                    <!-- 4. Logout -->
                    <div class="p-2">
                        <button
                            type="button"
                            onclick="openGlobalLogoutModal()"
                            class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-red-600 hover:bg-red-50/80 transition-colors group text-left cursor-pointer"
                        >
                            <span class="w-8 h-8 rounded-lg bg-red-50 group-hover:bg-red-100 text-red-500 flex items-center justify-center transition-colors">
                                <span class="material-symbols-outlined text-lg">logout</span>
                            </span>
                            <div class="flex-1">
                                <p class="leading-tight font-bold">Logout</p>
                                <p class="text-[11px] font-normal text-red-400">Sign out of your account</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <?php
            $roleLabel = ($userType === 'admin') ? 'Administrator' : 'Staff Member';
            $badgeBg = ($userType === 'admin') ? 'bg-purple-50 text-purple-700' : 'bg-blue-50 text-blue-700';
            $badgeDot = ($userType === 'admin') ? 'bg-purple-600' : 'bg-blue-600';
            $settingsUrl = ($userType === 'admin') ? 'settings.php' : 'staff_settings.php';
            ?>
            <!-- Admin / Staff Profile Dropdown Wrapper -->
            <div class="relative pl-4 md:pl-6 border-l border-outline-variant/15" id="staffProfileDropdownWrapper">
                <button
                    type="button"
                    id="staffProfileMenuBtn"
                    class="flex items-center gap-3 text-left focus:outline-hidden group cursor-pointer"
                    aria-expanded="false"
                    aria-haspopup="true"
                    aria-label="<?= e($roleLabel) ?> profile menu"
                >
                    <div class="text-right hidden sm:block">
                        <p class="text-sm font-semibold text-on-surface group-hover:text-primary transition-colors leading-tight"><?= e($user['full_name'] ?? 'User') ?></p>
                        <p class="text-[10px] uppercase tracking-wider text-secondary font-bold leading-tight mt-0.5"><?= e($user['user_type'] ?? 'Access') ?></p>
                    </div>
                    <div class="relative">
                        <img
                            alt="User Avatar"
                            class="w-10 h-10 rounded-full object-cover ring-2 ring-primary-container/20 group-hover:ring-primary/60 transition-all shadow-xs"
                            src="<?= e(current_avatar()) ?>"
                            onerror="this.onerror=null; this.src='assets/images/default_facebook_avatar.svg';"
                        />
                        <span class="absolute -bottom-0.5 -right-0.5 w-3.5 h-3.5 <?= $userType === 'admin' ? 'bg-purple-500' : 'bg-blue-500' ?> border-2 border-white rounded-full"></span>
                    </div>
                    <span class="material-symbols-outlined text-slate-400 group-hover:text-primary transition-transform duration-200 text-lg hidden sm:inline-block" id="staffProfileChevron">expand_more</span>
                </button>

                <!-- Admin / Staff Dropdown Menu -->
                <div
                    id="staffProfileDropdown"
                    class="hidden fixed top-[72px] left-4 right-4 sm:absolute sm:top-full sm:left-auto sm:right-0 sm:mt-2.5 w-auto sm:w-72 bg-white rounded-2xl shadow-xl border border-slate-100 z-[95] overflow-hidden transition-all duration-200 animate-in fade-in zoom-in-95"
                >
                    <!-- 1. Profile Information Header -->
                    <div class="p-4 bg-slate-50/70 border-b border-slate-100 flex items-center gap-3.5">
                        <img
                            alt="Profile Avatar"
                            class="w-12 h-12 rounded-full object-cover ring-2 ring-primary/20 shrink-0"
                            src="<?= e(current_avatar()) ?>"
                            onerror="this.onerror=null; this.src='assets/images/default_facebook_avatar.svg';"
                        />
                        <div class="min-w-0 flex-1">
                            <p class="text-sm font-bold text-slate-900 truncate"><?= e($user['full_name'] ?? 'User') ?></p>
                            <p class="text-xs text-slate-500 truncate" title="<?= e($user['email'] ?? '') ?>"><?= e($user['email'] ?? 'No email') ?></p>
                            <span class="inline-flex items-center gap-1 mt-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?= $badgeBg ?>">
                                <span class="w-1.5 h-1.5 rounded-full <?= $badgeDot ?>"></span>
                                <?= e($roleLabel) ?>
                            </span>
                        </div>
                    </div>

                    <!-- Menu Items -->
                    <div class="p-2 space-y-1">
                        <!-- Settings -->
                        <a
                            href="<?= e($settingsUrl) ?>"
                            class="flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 hover:text-[#EC1760] hover:bg-pink-50/60 transition-colors group"
                        >
                            <span class="w-8 h-8 rounded-lg bg-slate-100 group-hover:bg-pink-100 group-hover:text-[#EC1760] text-slate-600 flex items-center justify-center transition-colors">
                                <span class="material-symbols-outlined text-lg">settings</span>
                            </span>
                            <div class="flex-1">
                                <p class="leading-tight"><?= $userType === 'admin' ? 'General Settings' : 'Settings' ?></p>
                                <p class="text-[11px] font-normal text-slate-400 group-hover:text-pink-600/80"><?= $userType === 'admin' ? 'System, business & categories' : 'Preferences & system options' ?></p>
                            </div>
                        </a>
                    </div>

                    <!-- Divider -->
                    <div class="border-t border-slate-100 my-0.5"></div>

                    <!-- 4. Logout -->
                    <div class="p-2">
                        <button
                            type="button"
                            onclick="openGlobalLogoutModal()"
                            class="w-full flex items-center gap-3 px-3.5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold text-red-600 hover:bg-red-50/80 transition-colors group text-left cursor-pointer"
                        >
                            <span class="w-8 h-8 rounded-lg bg-red-50 group-hover:bg-red-100 text-red-500 flex items-center justify-center transition-colors">
                                <span class="material-symbols-outlined text-lg">logout</span>
                            </span>
                            <div class="flex-1">
                                <p class="leading-tight font-bold">Logout</p>
                                <p class="text-[11px] font-normal text-red-400">Sign out of your session</p>
                            </div>
                        </button>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</header>

<?php
}

function render_flash(): void
{
    if (!isset($_GET['message'])) return;

    $message = (string)$_GET['message'];
    $type = $_GET['type'] ?? 'success';

    if ($type === 'error') {
        // TRIGGER POPUP FOR ERRORS
        $modalTitle = !empty($_GET['title']) ? (string)$_GET['title'] : 'System Error';
        if (stripos($message, 'Admin verification required') !== false || stripos($message, 'Restricted') !== false) {
            $modalTitle = 'Restricted';
        }
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof showErrorModal === 'function') {
                    showErrorModal(" . json_encode($modalTitle) . ", " . json_encode($message) . ");
                }
                // Clear URL parameters to prevent re-pop on refresh
                if (window.history.replaceState) {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('message');
                    url.searchParams.delete('type');
                    url.searchParams.delete('title');
                    window.history.replaceState({}, document.title, url.toString());
                }
            });
        </script>";
    } else {
        // TRIGGER POPUP FOR SUCCESS
        echo "
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                if (typeof showSuccessModal === 'function') {
                    showSuccessModal('Success', " . json_encode($message) . ");
                }
                if (window.history.replaceState) {
                    const url = new URL(window.location.href);
                    url.searchParams.delete('message');
                    url.searchParams.delete('type');
                    window.history.replaceState({}, document.title, url.toString());
                }
            });
        </script>";
    }
}

function render_product_modal(?array $product = null, array $categories = []): void
{
    global $pdo;
    $product = ensure_product_defaults($product ?? []);
    $invOptions = get_inventory_options($pdo);

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $userType = strtolower((string)($_SESSION['user']['user_type'] ?? 'admin'));
    $formAction = $userType === 'staff' ? 'actions/staff_save_product.php' : 'actions/save_product.php';
    $returnPage = basename($_SERVER['PHP_SELF']);
    if (!empty($_SERVER['QUERY_STRING'])) {
        $returnPage .= '?' . $_SERVER['QUERY_STRING'];
    }

    $existingImage = trim((string)($product['image_url'] ?? ''));
    $hasExistingImage = $existingImage !== '';
?>
<div id="productModal" class="modal-shell fixed inset-0 z-[80] hidden items-center justify-center bg-slate-900/55 p-4">
    <div class="w-full max-w-2xl bg-white rounded-[2rem] shadow-2xl overflow-hidden flex flex-col max-h-[90vh]">

        <div class="flex items-center justify-between px-7 py-5 border-b border-outline-variant/15 shrink-0">
            <div>
                <h3 id="productModalTitle" class="font-headline text-3xl font-bold">
                    <?= $product['id'] ? 'Edit Item' : 'Add New Item' ?>
                </h3>
                
            </div>

            <button type="button" onclick="closeProductModal()" class="w-10 h-10 rounded-full bg-surface-container-low flex items-center justify-center hover:bg-surface-container-high transition" data-close-modal>
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="productModalForm"
              action="<?= e($formAction) ?>"
              method="post"
              enctype="multipart/form-data"
              class="p-7 grid md:grid-cols-2 gap-5 overflow-y-auto">

            <input type="hidden" name="return_page" value="<?= e($returnPage) ?>">
            <input type="hidden" name="id" id="modal_id" value="<?= e((string)$product['id']) ?>">
            <input type="hidden" name="existing_image_url" id="modal_existing_image_url" value="<?= e($product['image_url']) ?>">

            <!-- Hidden fields for staff locking -->
            <input type="hidden" name="name" id="hidden_name" disabled>
            <input type="hidden" name="category" id="hidden_category" disabled>
            <input type="hidden" name="color" id="hidden_color" disabled>
            <input type="hidden" name="size" id="hidden_size" disabled>
            <input type="hidden" name="price" id="hidden_price" disabled>
            <input type="hidden" name="details" id="hidden_details" disabled>

            <!-- 1. PRODUCT NAME -->
            <div class="md:col-span-2">
                <label class="form-label">Product Name</label>
                <input class="form-input" name="name" id="modal_name" required value="<?= e($product['name']) ?>" placeholder="e.g. Cotton, Needle No.14, Nipper, Juki Oil...">
            </div>

            <!-- 2. CATEGORY -->
            <div>
                <label class="form-label">Category</label>
                <select class="form-select" name="category" id="modal_category">
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= e($category['name']) ?>" <?= $product['category'] === $category['name'] ? 'selected' : '' ?>>
                            <?= e($category['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- 3. PRODUCT TYPE -->
            <div>
                <label class="form-label">Product Type</label>
                <select class="form-select" name="product_type" id="modal_product_type">
                    <!-- Populated dynamically based on category -->
                </select>
            </div>

            <!-- 4. RELEVANT ATTRIBUTES -->
            <div class="md:col-span-2 p-4 bg-slate-50 border border-slate-200/80 rounded-2xl">
                <h4 class="text-xs font-bold uppercase tracking-wider text-slate-500 mb-3 flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-sm">tune</span> Relevant Attributes
                </h4>
                <div class="grid md:grid-cols-2 gap-4">
                    <div id="modal_color_group">
                        <label id="modal_color_label" class="form-label">Color</label>
                        <input class="form-input" name="color" id="modal_color" value="<?= e($product['color']) ?>" list="inventory_color_list" placeholder="Select or type color...">
                        <datalist id="inventory_color_list">
                            <?php if (!empty($invOptions['raw']['colors'])): ?>
                                <?php foreach ($invOptions['raw']['colors'] as $opt): ?>
                                    <option value="<?= e($opt['option_value']) ?>" data-category="<?= e($opt['category_name'] ?? 'All Categories') ?>" data-item-type="<?= e($opt['item_type'] ?? 'All') ?>"></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($invOptions['colors'] as $colorVal): ?>
                                    <option value="<?= e($colorVal) ?>" data-category="All Categories" data-item-type="All"></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </datalist>
                    </div>

                    <div id="modal_size_group">
                        <label id="modal_size_label" class="form-label">Size / Length</label>
                        <input class="form-input" name="size" id="modal_size" value="<?= e($product['size']) ?>" list="inventory_size_list" placeholder="Select or type size...">
                        <datalist id="inventory_size_list">
                            <?php if (!empty($invOptions['raw']['sizes'])): ?>
                                <?php foreach ($invOptions['raw']['sizes'] as $opt): ?>
                                    <option value="<?= e($opt['option_value']) ?>" data-category="<?= e($opt['category_name'] ?? 'All Categories') ?>" data-item-type="<?= e($opt['item_type'] ?? 'All') ?>"></option>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <?php foreach ($invOptions['sizes'] as $sizeVal): ?>
                                    <option value="<?= e($sizeVal) ?>" data-category="All Categories" data-item-type="All"></option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </datalist>
                        <select class="form-select hidden" id="modal_size_select">
                            <?php foreach ($invOptions['sizes'] as $sizeVal): ?>
                                <option value="<?= e($sizeVal) ?>"><?= e($sizeVal) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
            </div>

            <!-- STOCKS & TOTAL STOCKS -->
            <div>
                <label class="form-label">Stocks</label>
                <input class="form-input" type="number" min="0" max="1000" name="stock_quantity" id="modal_stock_quantity" required value="<?= e((string)$product['stock_quantity']) ?>" placeholder="0 – 1000" oninput="if(this.value > 1000) this.value = 1000; if(this.value < 0) this.value = 0;">
            </div>

            <div>
                <label class="form-label">Total Stocks</label>
                <input class="form-input" type="number" min="1" max="1000" name="max_stock" id="modal_max_stock" required value="<?= e((string)$product['max_stock']) ?>" placeholder="1 – 1000" oninput="if(this.value > 1000) this.value = 1000; if(this.value < 1) this.value = 1;">
            </div>

            <!-- PRICE -->
            <div class="md:col-span-1">
                <label class="form-label">Price (₱)</label>
                <input class="form-input" type="number" min="0" max="1000" step="0.01" name="price" id="modal_price" required value="<?= e((string)$product['price']) ?>" placeholder="0.00 – 1000.00" oninput="if(this.value > 1000) this.value = 1000; if(this.value < 0) this.value = 0;">
            </div>
            
            <!-- COST PRICE -->
            <div class="md:col-span-1">
                <label class="form-label">Cost Price (₱)</label>
                <input class="form-input" type="number" min="0" max="1000" step="0.01" name="cost_price" id="modal_cost_price" required value="<?= e((string)($product['cost_price'] ?? '0.00')) ?>" placeholder="0.00 – 1000.00" oninput="if(this.value > 1000) this.value = 1000; if(this.value < 0) this.value = 0;">
            </div>

            <!-- IMAGE & DETAILS -->
            <div class="md:col-span-2 grid md:grid-cols-2 gap-5 items-start">
                <div>
                    <label class="form-label block mb-3">Select Image</label>

                    <input
                        type="file"
                        name="product_image"
                        id="modal_product_image"
                        accept="image/*"
                        class="block w-full rounded-xl border border-outline-variant/30 px-4 py-3 bg-white"
                    >

                    <p id="selectedFileText" class="text-sm text-secondary mt-2">
                        <?= $hasExistingImage ? e(basename($existingImage)) : 'No file selected.' ?>
                    </p>

                    <div class="mt-4 flex justify-center md:justify-start">
                        <img
                            id="imagePreview"
                            src="<?= $hasExistingImage ? e(product_image($existingImage)) : '' ?>"
                            alt="Preview"
                            class="w-28 h-28 rounded-2xl object-cover border border-outline-variant/30 bg-surface-container-lowest <?= $hasExistingImage ? '' : 'hidden' ?>"
                        >
                    </div>
                </div>

                <div>
                    <label class="form-label">Details</label>
                    <textarea
                        class="form-textarea min-h-[190px]"
                        name="details"
                        id="modal_details"
                    ><?= e($product['details']) ?></textarea>
                </div>
            </div>

            <div class="md:col-span-2 flex justify-end gap-3 pt-2">
                <button type="button"
                        onclick="closeProductModal()"
                        class="px-6 py-3 rounded-xl border border-outline-variant text-on-surface-variant font-semibold"
                        data-close-modal>
                    Cancel
                </button>

                <button id="productModalSubmitBtn" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 px-8 rounded-xl shadow-md shadow-[#EC1760]/30 hover:scale-[1.01] active:scale-95 transition-all">
                    <?= $product['id'] ? 'Save Changes' : 'Add Item' ?>
                </button>
            </div>
        </form>
    </div>
</div>

<div id="restockModal" class="modal-shell fixed inset-0 z-[80] hidden items-center justify-center bg-slate-900/55 p-4">
    <div class="w-full max-w-lg bg-white rounded-[2rem] shadow-2xl overflow-hidden">
        <div class="flex items-center justify-between px-7 py-5 border-b border-outline-variant/15">
            <div>
                <h3 class="font-headline text-3xl font-bold">Update Stocks</h3>
            </div>
            <button type="button" class="w-10 h-10 rounded-full bg-surface-container-low flex items-center justify-center" data-close-restock-modal>
                <span class="material-symbols-outlined">close</span>
            </button>
        </div>

        <form id="restockModalForm" action="<?= $userType === 'staff' ? 'actions/staff_restock_product.php' : 'actions/restock_product.php' ?>" method="post" class="p-7">
            <input type="hidden" name="return_page" value="<?= e($returnPage) ?>">
            <input type="hidden" name="id" id="restock_modal_id" value="">
            <input type="hidden" name="update_total_stocks" id="restock_update_total_stocks" value="0">
            <input type="hidden" id="restock_current_max_stock" value="">
            <input type="hidden" id="restock_current_stock" value="">

            <div class="mb-5">
                <p class="text-secondary font-medium">Product: <span id="restock_product_name" class="font-bold text-on-surface"></span></p>
                <div class="flex gap-4 mt-2">
                    <p class="text-sm">Current Stock: <span id="restock_display_current" class="font-bold"></span></p>
                    <p class="text-sm">Total Stocks: <span id="restock_display_total" class="font-bold"></span></p>
                </div>
            </div>

            <div class="mb-6">
                <label class="form-label">Quantity to Add (Restock)</label>
                <input class="form-input" type="number" min="1" max="1000" name="added_stock" id="restock_added_stock" required placeholder="Enter amount delivered" oninput="if(this.value > 1000) this.value = 1000;">
            </div>

            <div class="flex justify-end gap-3">
                <button type="button" class="px-6 py-3 rounded-xl border border-outline-variant text-on-surface-variant font-semibold" data-close-restock-modal>Cancel</button>
                <button type="submit" class="bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 px-7 rounded-xl shadow-md shadow-[#EC1760]/30 transition-colors">Confirm Restock</button>
            </div>
        </form>
    </div>
</div>

<!-- Restock Confirmation Dialog -->
<div id="restockConfirmDialog" class="modal-shell fixed inset-0 z-[90] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-2xl p-6 text-center animate-in zoom-in-95 duration-200">
        <span class="material-symbols-outlined text-5xl text-orange-500 mb-4 block">warning</span>
        <h4 class="text-xl font-bold mb-2">Exceeds Total Stocks</h4>
        <p class="text-secondary text-sm mb-6">The new stock quantity will exceed the defined Total Stocks capacity. How would you like to handle this?</p>
        
        <div class="flex flex-col gap-3">
            <button type="button" id="btnRestockImprove" class="w-full bg-[#EC1760] hover:bg-[#d61355] text-white font-bold py-3 px-6 rounded-xl shadow-md shadow-[#EC1760]/30 transition-colors">
                Improve Total Stocks
                <span class="block text-[10px] font-normal mt-0.5 text-white/80">Permanently increase capacity</span>
            </button>
            <button type="button" id="btnRestockOverstock" class="w-full bg-surface-container-low text-on-surface hover:bg-surface-container-high transition font-bold py-3 px-6 rounded-xl">
                Just Overstock for Now
                <span class="block text-[10px] font-normal mt-0.5 text-secondary">Keep original capacity limit</span>
            </button>
            <button type="button" id="btnRestockCancel" class="mt-2 text-sm text-secondary hover:text-on-surface underline font-medium">
                Cancel
            </button>
        </div>
    </div>
</div>

<script>
window.openProductModal = function() {
    const modal = document.getElementById('productModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
};

window.closeProductModal = function() {
    const modal = document.getElementById('productModal');
    const modalId = document.getElementById('modal_id');
    const modalColor = document.getElementById('modal_color');
    const modalSize = document.getElementById('modal_size');
    const productModalForm = document.getElementById('productModalForm');
    const fileInput = document.getElementById('modal_product_image');

    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }
    if (modalId) modalId.value = '';
    
    // Unlock everything on close to reset state
    if (productModalForm) {
        const allInputs = productModalForm.querySelectorAll('input, select, textarea');
        allInputs.forEach(el => {
            el.disabled = false;
            el.readOnly = false;
            el.classList.remove('bg-surface-container-low', 'cursor-not-allowed', 'opacity-70');
        });
        
        // Hide all hidden lock inputs
        productModalForm.querySelectorAll('input[type="hidden"][id^="hidden_"]').forEach(el => el.disabled = true);
    }
};

window.resetProductModal = function() {
    const modalTitle = document.getElementById('productModalTitle');
    const modalId = document.getElementById('modal_id');
    const modalExistingImage = document.getElementById('modal_existing_image_url');
    const modalName = document.getElementById('modal_name');
    const modalCategory = document.getElementById('modal_category');
    const modalColor = document.getElementById('modal_color');
    const modalSize = document.getElementById('modal_size');
    const modalStockQuantity = document.getElementById('modal_stock_quantity');
    const modalMaxStock = document.getElementById('modal_max_stock');
    const modalPrice = document.getElementById('modal_price');
    const modalCostPrice = document.getElementById('modal_cost_price');
    const modalDetails = document.getElementById('modal_details');
    const selectedFileText = document.getElementById('selectedFileText');
    const imagePreview = document.getElementById('imagePreview');
    const fileInput = document.getElementById('modal_product_image');

    if (modalTitle) modalTitle.textContent = 'Add New Item';
    if (modalId) modalId.value = '';
    if (modalExistingImage) modalExistingImage.value = '';
    if (modalName) modalName.value = '';
    if (modalCategory) modalCategory.value = 'Threads';
    if (modalColor) modalColor.value = '';
    if (modalSize) modalSize.value = '';
    if (modalStockQuantity) modalStockQuantity.value = '';
    if (modalMaxStock) modalMaxStock.value = '100';
    if (modalPrice) modalPrice.value = '';
    if (modalCostPrice) modalCostPrice.value = '';
    if (modalDetails) modalDetails.value = '';

    const submitBtn = document.getElementById('productModalSubmitBtn');
    if (submitBtn) submitBtn.textContent = 'Add Item';

    if (fileInput) fileInput.value = '';
    if (imagePreview) {
        imagePreview.src = '';
        imagePreview.classList.add('hidden');
    }

    if (selectedFileText) {
        selectedFileText.textContent = 'No file selected.';
    }

    if (typeof window.syncFormProductTypesAndAttributes === 'function') {
        window.syncFormProductTypesAndAttributes();
    }
};

document.addEventListener('DOMContentLoaded', function () {
    const productModal = document.getElementById('productModal');
    if (!productModal) return;

    const modalTitle = document.getElementById('productModalTitle');
    const modalId = document.getElementById('modal_id');
    const modalExistingImage = document.getElementById('modal_existing_image_url');
    const modalName = document.getElementById('modal_name');
    const modalCategory = document.getElementById('modal_category');
    const modalProductType = document.getElementById('modal_product_type');
    const modalColor = document.getElementById('modal_color');
    const modalColorLabel = document.getElementById('modal_color_label');
    const modalColorGroup = document.getElementById('modal_color_group');
    const modalSize = document.getElementById('modal_size');
    const modalSizeLabel = document.getElementById('modal_size_label');
    const modalSizeGroup = document.getElementById('modal_size_group');
    const modalStockQuantity = document.getElementById('modal_stock_quantity');
    const modalPrice = document.getElementById('modal_price');
    const modalDetails = document.getElementById('modal_details');
    const selectedFileText = document.getElementById('selectedFileText');
    const imagePreview = document.getElementById('imagePreview');
    const fileInput = document.getElementById('modal_product_image');

    const productTypeMap = {
        'Threads': ['Cotton', 'Polyester', 'Nylon', 'Denim/Jeans', 'Shoe Thread'],
        'Accessories': ['Needle', 'Nipper', 'Zipper'],
        'Supplies': ['Juki Oil']
    };

    function updateProductTypeOptions(selectedValue = '') {
        if (!modalCategory || !modalProductType) return;
        const selectedCat = (modalCategory.value || 'Threads').trim();
        const types = productTypeMap[selectedCat] || ['General'];

        modalProductType.innerHTML = '';
        let matched = false;

        types.forEach(t => {
            const opt = document.createElement('option');
            opt.value = t;
            opt.textContent = t;
            if (selectedValue && (selectedValue.toLowerCase() === t.toLowerCase() || t.toLowerCase().includes(selectedValue.toLowerCase()))) {
                opt.selected = true;
                matched = true;
            }
            modalProductType.appendChild(opt);
        });

        const otherOpt = document.createElement('option');
        otherOpt.value = 'Other';
        otherOpt.textContent = 'Other / Custom';
        if (selectedValue && !matched) {
            otherOpt.selected = true;
        }
        modalProductType.appendChild(otherOpt);
    }

    function setDatalistOptions(listId, items) {
        const dl = document.getElementById(listId);
        if (!dl) return;
        dl.innerHTML = '';
        items.forEach(val => {
            const opt = document.createElement('option');
            opt.value = val;
            dl.appendChild(opt);
        });
    }

    function updateFormAttributes() {
        if (!modalCategory || !modalProductType) return;
        const cat = (modalCategory.value || 'Threads').trim().toLowerCase();
        const type = (modalProductType.value || '').trim().toLowerCase();

        if (modalColorGroup) modalColorGroup.classList.remove('hidden');
        if (modalSizeGroup) modalSizeGroup.classList.remove('hidden');

        // 1. NEEDLE (Accessory)
        if (type === 'needle' || (cat === 'accessories' && type.includes('needle'))) {
            if (modalColorLabel) modalColorLabel.textContent = 'Origin / Variation';
            if (modalColor) modalColor.placeholder = 'e.g. Local, Original';
            setDatalistOptions('inventory_color_list', ['Local', 'Original']);

            if (modalSizeLabel) modalSizeLabel.textContent = 'Size / Unit';
            if (modalSize) modalSize.placeholder = 'e.g. Pack';
            setDatalistOptions('inventory_size_list', ['Pack', 'Piece']);
            if (modalSize && (!modalSize.value || modalSize.value.toLowerCase() === 'n/a')) {
                modalSize.value = 'Pack';
            }
        }
        // 2. NIPPER (Accessory)
        else if (type === 'nipper' || (cat === 'accessories' && type.includes('nipper'))) {
            if (modalColorGroup) modalColorGroup.classList.add('hidden');
            if (modalColor) modalColor.value = 'N/A';

            if (modalSizeLabel) modalSizeLabel.textContent = 'Size';
            if (modalSize) modalSize.placeholder = 'e.g. Small, Medium, Big';
            setDatalistOptions('inventory_size_list', ['Small', 'Medium', 'Big']);
        }
        // 3. ZIPPER (Accessory)
        else if (type === 'zipper' || (cat === 'accessories' && type.includes('zipper'))) {
            if (modalColorLabel) modalColorLabel.textContent = 'Color / Variation';
            if (modalColor) modalColor.placeholder = 'e.g. N/A, Black, Silver';
            setDatalistOptions('inventory_color_list', ['N/A', 'Black', 'Silver', 'White']);

            if (modalSizeLabel) modalSizeLabel.textContent = 'Size / Unit';
            if (modalSize) modalSize.placeholder = 'e.g. 1 Kilo, Kilo, Yard';
            setDatalistOptions('inventory_size_list', ['1 Kilo', 'Kilo', 'Yard', 'Roll']);
        }
        // 4. JUKI OIL / SUPPLIES
        else if (type === 'juki oil' || cat === 'supplies' || type.includes('oil')) {
            if (modalColorGroup) modalColorGroup.classList.add('hidden');
            if (modalColor) modalColor.value = 'N/A';

            if (modalSizeLabel) modalSizeLabel.textContent = 'Volume / Size';
            if (modalSize) modalSize.placeholder = 'e.g. 1 Gallon, 1 Liter';
            setDatalistOptions('inventory_size_list', ['1 Gallon', '1/2 Gallon', '1 Liter', '1/2 Liter']);
        }
        // 5. THREADS
        else if (cat === 'threads' || ['cotton', 'polyester', 'nylon', 'denim/jeans', 'shoe thread'].includes(type)) {
            if (modalColorLabel) modalColorLabel.textContent = 'Color';
            if (modalColor) modalColor.placeholder = 'Select or type color...';
            setDatalistOptions('inventory_color_list', ['White', 'Black', 'Red', 'Pink', 'Yellow', 'Blue', 'Green', 'Orange', 'Maroon', 'Rainbow', 'Colored', 'Light', 'Silver']);

            if (modalSizeLabel) modalSizeLabel.textContent = 'Length / Size';
            if (modalSize) modalSize.placeholder = 'Select or type length...';

            let sizes = ['2500m', '3500m', '5000m', 'Jumbo', 'Ticket-120'];
            if (type === 'nylon') {
                sizes = ['2500m', '3500m', '5000m', 'Ticket-120'];
                if (modalSize && modalSize.value === 'Jumbo') {
                    modalSize.value = '2500m';
                }
            }
            setDatalistOptions('inventory_size_list', sizes);
        }
        // 6. OTHER
        else {
            if (modalColorLabel) modalColorLabel.textContent = 'Color / Variation';
            if (modalColor) modalColor.placeholder = 'Enter color or variation';
            if (modalSizeLabel) modalSizeLabel.textContent = 'Size / Unit';
            if (modalSize) modalSize.placeholder = 'Enter size or unit';
        }
    }

    window.syncFormProductTypesAndAttributes = function(selectedTypeValue = '') {
        updateProductTypeOptions(selectedTypeValue);
        updateFormAttributes();
    };

    if (modalCategory) {
        modalCategory.addEventListener('change', function() {
            updateProductTypeOptions();
            updateFormAttributes();
            if (modalName && modalProductType) {
                const typeVal = modalProductType.value;
                if (!modalName.value || Object.values(productTypeMap).flat().includes(modalName.value)) {
                    modalName.value = typeVal !== 'Other' ? typeVal : '';
                }
            }
        });
    }

    if (modalProductType) {
        modalProductType.addEventListener('change', function() {
            updateFormAttributes();
            if (modalName) {
                const typeVal = this.value;
                if (!modalName.value || Object.values(productTypeMap).flat().includes(modalName.value)) {
                    modalName.value = typeVal !== 'Other' ? typeVal : '';
                }
            }
        });
    }

    // Initial sync
    window.syncFormProductTypesAndAttributes();

    function resetFileInput() {
        if (fileInput) {
            fileInput.value = '';
        }
    }

    function hidePreview() {
        if (imagePreview) {
            imagePreview.src = '';
            imagePreview.classList.add('hidden');
        }
    }

    function showPreview(src) {
        if (imagePreview) {
            imagePreview.src = src;
            imagePreview.classList.remove('hidden');
        }
    }

    if (fileInput && imagePreview && selectedFileText) {
        fileInput.addEventListener('change', function () {
            const file = this.files && this.files[0];

            if (file) {
                const isImage = file.type.startsWith('image/');
                const fileName = file.name.toLowerCase();
                const allowedExtensions = ['.jpg', '.jpeg', '.png', '.webp'];
                const hasValidExt = allowedExtensions.some(ext => fileName.endsWith(ext));

                if (!isImage || !hasValidExt || file.type === 'image/gif') {
                    showErrorModal('Invalid File Selection', 'Please select a valid image file. Only JPG, PNG, and WEBP formats are accepted.');
                    this.value = '';
                    selectedFileText.textContent = 'No file selected.';
                    hidePreview();
                    return;
                }

                selectedFileText.textContent = file.name;

                const reader = new FileReader();
                reader.onload = function (e) {
                    showPreview(e.target.result);
                };
                reader.readAsDataURL(file);
            } else {
                selectedFileText.textContent = 'No file selected.';
                hidePreview();
            }
        });
    }

    document.querySelectorAll('[data-close-modal]').forEach(function (button) {
        button.addEventListener('click', closeProductModal);
    });

    document.querySelectorAll('[data-open-modal="productModal"]').forEach(function (button) {
        button.addEventListener('click', function () {
            const mode = this.getAttribute('data-modal-mode') || 'create';

            if (mode === 'edit') {
                if (modalTitle) modalTitle.textContent = 'Edit Item';
                const submitBtn = document.getElementById('productModalSubmitBtn');
                if (submitBtn) submitBtn.textContent = 'Save Changes';
                if (modalId) modalId.value = this.getAttribute('data-id') || '';
                if (modalExistingImage) modalExistingImage.value = this.getAttribute('data-image-url') || '';
                
                const nameVal = this.getAttribute('data-name') || '';
                const catVal = this.getAttribute('data-category') || 'Threads';
                const colorVal = this.getAttribute('data-color') || '';
                const sizeVal = this.getAttribute('data-size') || '';
                const priceVal = this.getAttribute('data-price') || '';
                const detailsVal = this.getAttribute('data-details') || '';
                const stockVal = this.getAttribute('data-stock-quantity') || '';

                if (modalName) modalName.value = nameVal;
                if (modalCategory) modalCategory.value = catVal;

                window.syncFormProductTypesAndAttributes(nameVal);

                if (modalColor) modalColor.value = colorVal;
                if (modalSize) modalSize.value = sizeVal;
                if (modalStockQuantity) modalStockQuantity.value = stockVal;
                if (modalPrice) modalPrice.value = priceVal;
                if (modalDetails) modalDetails.value = detailsVal;

                // Staff Locking Logic
                const isStaff = <?= json_encode($userType === 'staff') ?>;
                if (isStaff) {
                    const fieldsToLock = [
                        { visible: modalName, hidden: 'hidden_name', val: nameVal },
                        { visible: modalCategory, hidden: 'hidden_category', val: catVal },
                        { visible: modalColor, hidden: 'hidden_color', val: colorVal },
                        { visible: modalSize, hidden: 'hidden_size', val: sizeVal },
                        { visible: modalPrice, hidden: 'hidden_price', val: priceVal },
                        { visible: modalDetails, hidden: 'hidden_details', val: detailsVal }
                    ];

                    fieldsToLock.forEach(field => {
                        if (field.visible) {
                            field.visible.disabled = true;
                            field.visible.classList.add('bg-surface-container-low', 'cursor-not-allowed', 'opacity-70');
                            const hiddenEl = document.getElementById(field.hidden);
                            if (hiddenEl) {
                                hiddenEl.value = field.val;
                                hiddenEl.disabled = false;
                            }
                        }
                    });

                    if (fileInput) {
                        fileInput.disabled = true;
                        fileInput.classList.add('bg-surface-container-low', 'cursor-not-allowed', 'opacity-70');
                    }
                }

                resetFileInput();

                const imageValue = this.getAttribute('data-image-url') || '';

                if (imageValue) {
                    showPreview(imageValue);
                } else {
                    hidePreview();
                }

                if (selectedFileText) {
                    selectedFileText.textContent = imageValue ? imageValue.split('/').pop() : 'No file selected.';
                }
            } else {
                resetProductModal();
            }

            openProductModal();
        });
    });

    resetProductModal();
});
</script>
<?php
}

function render_footer(): void
{ ?>
<!-- SYSTEM ERROR MODAL (GLOBAL) -->
<div id="systemErrorModal" class="modal-shell fixed inset-0 z-[200] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden p-8 text-center animate-in zoom-in duration-200">
        <div class="w-16 h-16 bg-red-100 text-red-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-3xl">warning</span>
        </div>
        <h3 id="errorModalTitle" class="text-2xl font-bold mb-2 text-slate-900">Error</h3>
        <p id="errorModalMessage" class="text-secondary text-sm mb-8 leading-relaxed"></p>
        
        <button 
            type="button" 
            onclick="closeErrorModal()" 
            class="w-full py-4 bg-slate-900 text-white font-bold rounded-2xl hover:bg-slate-800 transition-all shadow-lg active:scale-95"
        >
            I Understand
        </button>
    </div>
</div>

<!-- SYSTEM SUCCESS MODAL (GLOBAL) -->
<div id="systemSuccessModal" class="modal-shell fixed inset-0 z-[200] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden p-8 text-center animate-in zoom-in duration-200">
        <div class="w-16 h-16 bg-green-100 text-green-500 rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-3xl">check_circle</span>
        </div>
        <h3 id="successModalTitle" class="text-2xl font-bold mb-2 text-slate-900">Success</h3>
        <p id="successModalMessage" class="text-secondary text-sm mb-8 leading-relaxed"></p>
        
        <button 
            type="button" 
            onclick="closeSuccessModal()" 
            class="w-full py-4 bg-slate-900 text-white font-bold rounded-2xl hover:bg-slate-800 transition-all shadow-lg active:scale-95"
        >
            Continue
        </button>
    </div>
</div>

<!-- SYSTEM CONFIRMATION MODAL (GLOBAL) -->
<div id="systemConfirmModal" class="modal-shell fixed inset-0 z-[190] hidden items-center justify-center bg-slate-900/60 p-4">
    <div class="w-full max-w-sm bg-white rounded-3xl shadow-2xl overflow-hidden p-8 text-center animate-in zoom-in duration-200">
        <div class="w-16 h-16 bg-primary/10 text-primary rounded-full flex items-center justify-center mx-auto mb-6">
            <span class="material-symbols-outlined text-3xl">help_outline</span>
        </div>
        <h3 id="confirmModalTitle" class="text-2xl font-bold mb-2 text-slate-900">Confirm Action</h3>
        <p id="confirmModalMessage" class="text-secondary text-sm mb-8 leading-relaxed"></p>
        
        <div class="flex flex-col gap-3">
            <button 
                type="button" 
                id="confirmModalActionBtn"
                class="w-full py-4 bg-[#EC1760] hover:bg-[#d61355] text-white font-bold rounded-2xl hover:scale-[1.02] active:scale-95 transition-all shadow-lg shadow-[#EC1760]/20"
            >
                Yes, Continue
            </button>
            <button 
                type="button" 
                onclick="closeConfirmModal()" 
                class="w-full py-4 text-slate-500 font-bold text-sm hover:text-slate-700 transition"
            >
                Cancel
            </button>
        </div>
    </div>
</div>

<?php 
$currentRole = strtolower($_SESSION['user']['user_type'] ?? $_SESSION['user_type'] ?? '');
if (in_array($currentRole, ['customer', 'admin', 'staff'], true)): 
?>
<!-- FLOATING CLOTHING FABRIC ASSISTANT CHATBOT (customer, admin, staff) -->
<div id="thread-bot-widget" class="fixed bottom-6 right-6 z-[150] select-none">
    <!-- Trigger Button -->
    <button type="button" id="threadBotTrigger" class="flex items-center justify-center bg-indigo-600 hover:bg-indigo-700 text-white shadow-xl transition-transform hover:scale-105 active:scale-95 w-14 h-14 rounded-full cursor-grab active:cursor-grabbing touch-none select-none" title="Fabric & Thread Guide">
        <span class="material-symbols-outlined text-2xl pointer-events-none select-none">apparel</span>
    </button>

    <!-- Chat Window Modal -->
    <div id="thread-bot-window" class="hidden absolute bottom-16 right-0 w-[calc(100vw-24px)] max-w-[calc(100vw-24px)] sm:w-80 sm:max-w-none max-h-[82vh] bg-white dark:bg-slate-900 rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-800 flex flex-col overflow-hidden transition-all">
        <!-- Header -->
        <div class="bg-indigo-600 text-white p-3.5 flex justify-between items-center">
            <div class="flex items-center gap-2">
                
                <div>
                    <h3 class="font-bold text-xs sm:text-sm">Clothing Fabric Helper</h3>
                    <p class="text-[10px] text-indigo-100">Find the right thread & needle for clothes</p>
                </div>
            </div>
            <button type="button" onclick="toggleThreadBot()" class="text-white hover:text-indigo-200 transition">
                <span class="material-symbols-outlined text-lg">close</span>
            </button>
        </div>

        <!-- Body / Chat History -->
        <div id="bot-messages" class="p-3.5 flex-1 max-h-72 overflow-y-auto space-y-2.5 text-xs text-slate-700 dark:text-slate-200">
            <div class="bg-slate-100 dark:bg-slate-800 p-3 rounded-xl">
                What type of clothing fabric are you sewing? Select below:
            </div>

            <!-- Simple Clothing Fabric Choices -->
            <div id="fabric-options" class="grid grid-cols-1 gap-2 pt-1">
                <button type="button" onclick="recommendFor('cotton')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                    <div>
                        <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Cotton / Shirts / Tops</strong>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400">Everyday cotton garments</span>
                    </div>
                </button>
                <button type="button" onclick="recommendFor('denim')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                    <div>
                        <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Denim / Jeans / Jackets</strong>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400">Pants, heavy denim tops</span>
                    </div>
                </button>
                <button type="button" onclick="recommendFor('polyester')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                    <div>
                        <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Polyester & Uniforms</strong>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400">Synthetic dresses & workwear</span>
                    </div>
                </button>
                <button type="button" onclick="recommendFor('silk')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                    <div>
                        <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Silk / Satin / Delicates</strong>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400">Lightweight & formal wear</span>
                    </div>
                </button>
                <button type="button" onclick="recommendFor('stretch')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                    <div>
                        <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Stretch & Activewear</strong>
                        <span class="text-[10px] text-slate-500 dark:text-slate-400">Spandex, leggings, stretchy tops</span>
                    </div>
                </button>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-2 border-t border-slate-200 dark:border-slate-800 text-center bg-slate-50 dark:bg-slate-900">
            <button type="button" onclick="resetThreadBot()" class="text-[11px] font-semibold text-indigo-600 dark:text-indigo-400 hover:underline flex items-center justify-center gap-1 mx-auto">
                <span class="material-symbols-outlined text-xs">refresh</span> Reset Options
            </button>
        </div>
    </div>
</div>

<?php
$targetProductPage = 'products.php';
if ($currentRole === 'staff') {
    $targetProductPage = 'staff_products.php';
} elseif ($currentRole === 'customer') {
    $targetProductPage = 'customer_product.php';
} else {
    $targetProductPage = 'products.php';
}
?>
<script>
function toggleThreadBot() {
    const win = document.getElementById('thread-bot-window');
    if (!win) return;
    const isNowOpening = win.classList.contains('hidden');
    win.classList.toggle('hidden');
    if (window.__updateThreadBotWindowPosition) {
        window.__updateThreadBotWindowPosition(isNowOpening);
    }
}

const targetProductPage = <?= json_encode($targetProductPage) ?>;

const botKnowledge = {
    cotton: {
        title: "Cotton / Shirts",
        thread: "Cotton Thread",
        threadQ: "cotton",
        needle: "Medium Needle (Needle Medium)",
        needleQ: "Needle"
    },
    denim: {
        title: "Denim & Jeans",
        thread: "Polyester Thread",
        threadQ: "polyester",
        needle: "Heavy Needle (Needle Medium / Big)",
        needleQ: "Needle"
    },
    polyester: {
        title: "Polyester & Uniforms",
        thread: "Polyester Thread",
        threadQ: "polyester",
        needle: "Medium Needle (Needle Medium)",
        needleQ: "Needle"
    },
    silk: {
        title: "Silk & Delicates",
        thread: "Nylon Thread",
        threadQ: "nylon",
        needle: "Fine Needle (Needle)",
        needleQ: "Needle"
    },
    stretch: {
        title: "Stretch & Activewear",
        thread: "Nylon Thread",
        threadQ: "nylon",
        needle: "Needle (Needle)",
        needleQ: "Needle"
    }
};

function recommendFor(type) {
    const data = botKnowledge[type];
    if (!data) return;
    
    const messages = document.getElementById('bot-messages');
    const options = document.getElementById('fabric-options');
    if (options) options.classList.add('hidden');

    const userBubble = `
        <div class="flex justify-end">
            <div class="bg-indigo-600 text-white px-3 py-1.5 rounded-xl font-medium">
                ${data.title}
            </div>
        </div>
    `;

    const botBubble = `
        <div class="bg-indigo-50 dark:bg-slate-800 p-3 rounded-xl border border-indigo-100 dark:border-slate-700 space-y-2 text-slate-800 dark:text-slate-200">
            <div class="font-bold text-indigo-700 dark:text-indigo-300">
                ✅ Best Match:
            </div>
            <div class="space-y-2 text-xs">
                <div>
                    <p><strong>Thread:</strong> ${data.thread}</p>
                    <a href="${targetProductPage}?category=threads&search=${encodeURIComponent(data.threadQ)}" class="inline-block mt-1 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold px-2 py-1 rounded transition">View Thread Options →</a>
                </div>
                <div class="pt-1">
                    <p><strong>Needle:</strong> ${data.needle}</p>
                    <a href="${targetProductPage}?category=accessories&search=${encodeURIComponent(data.needleQ)}" class="inline-block mt-1 bg-indigo-600 hover:bg-indigo-700 text-white text-[10px] font-bold px-2 py-1 rounded transition">View Needle Options →</a>
                </div>
            </div>
        </div>
    `;

    messages.insertAdjacentHTML('beforeend', userBubble + botBubble);
    messages.scrollTop = messages.scrollHeight;
}

function resetThreadBot() {
    const messages = document.getElementById('bot-messages');
    if (!messages) return;
    messages.innerHTML = `
        <div class="bg-slate-100 dark:bg-slate-800 p-3 rounded-xl">
            What type of clothing fabric are you sewing? Select below:
        </div>
        <div id="fabric-options" class="grid grid-cols-1 gap-2 pt-1">
            <button type="button" onclick="recommendFor('cotton')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                <div>
                    <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Cotton / Shirts / Tops</strong>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Everyday cotton garments</span>
                </div>
            </button>
            <button type="button" onclick="recommendFor('denim')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                <div>
                    <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Denim / Jeans / Jackets</strong>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Pants, heavy denim tops</span>
                </div>
            </button>
            <button type="button" onclick="recommendFor('polyester')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                <div>
                    <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Polyester & Uniforms</strong>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Synthetic dresses & workwear</span>
                </div>
            </button>
            <button type="button" onclick="recommendFor('silk')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                <div>
                    <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Silk / Satin / Delicates</strong>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Lightweight & formal wear</span>
                </div>
            </button>
            <button type="button" onclick="recommendFor('stretch')" class="w-full text-left bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700/80 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 transition flex items-center gap-2">
                <div>
                    <strong class="block text-slate-800 dark:text-slate-100 font-semibold">Stretch & Activewear</strong>
                    <span class="text-[10px] text-slate-500 dark:text-slate-400">Spandex, leggings, stretchy tops</span>
                </div>
            </button>
        </div>
    `;
}

// ─── AssistiveTouch drag system (Mobile, Tablet & Desktop) ───────────────────
(function () {
    const STORAGE_KEY = 'threadbot_pos';
    const DRAG_THRESHOLD = 6;       // px movement before treating as drag
    const BTN_SIZE = 56;            // w-14 h-14 = 56px
    const EDGE_MARGIN = 16;         // px from screen edge
    const BOTTOM_SAFE_MOBILE = 80;  // height reserved for mobile sticky bars
    const BOTTOM_SAFE_DESKTOP = 24; // margin for desktop/laptop

    const widget  = document.getElementById('thread-bot-widget');
    const trigger = document.getElementById('threadBotTrigger');
    const win     = document.getElementById('thread-bot-window');
    if (!widget || !trigger) return;

    const isMobile = () => window.innerWidth < 1024;
    const getBottomSafe = () => isMobile() ? BOTTOM_SAFE_MOBILE : BOTTOM_SAFE_DESKTOP;

    function applyPosition(x, y) {
        widget.style.left   = x + 'px';
        widget.style.top    = y + 'px';
        widget.style.right  = 'auto';
        widget.style.bottom = 'auto';
    }

    function clampPosition(x, y) {
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const maxY = vh - BTN_SIZE - getBottomSafe();
        return {
            x: Math.min(Math.max(x, EDGE_MARGIN), Math.max(EDGE_MARGIN, vw - BTN_SIZE - EDGE_MARGIN)),
            y: Math.min(Math.max(y, EDGE_MARGIN), Math.max(EDGE_MARGIN, maxY))
        };
    }

    function snapToEdge(x, y) {
        const vw = window.innerWidth;
        const snapX = (x + BTN_SIZE / 2 < vw / 2)
            ? EDGE_MARGIN
            : (vw - BTN_SIZE - EDGE_MARGIN);
        return clampPosition(snapX, y);
    }

    function savePos(x, y) {
        try { localStorage.setItem(STORAGE_KEY, JSON.stringify({ x, y })); } catch (_) {}
    }

    function loadPos() {
        try { return JSON.parse(localStorage.getItem(STORAGE_KEY)); } catch (_) { return null; }
    }

    function initPosition() {
        const saved = loadPos();
        const vw = window.innerWidth, vh = window.innerHeight;
        let pos;
        if (saved && typeof saved.x === 'number' && typeof saved.y === 'number') {
            pos = clampPosition(saved.x, saved.y);
        } else {
            pos = clampPosition(vw - BTN_SIZE - EDGE_MARGIN, vh - BTN_SIZE - getBottomSafe() - EDGE_MARGIN);
        }
        widget.style.transition = 'none';
        applyPosition(pos.x, pos.y);
    }

    function positionWindow() {
        if (!win) return;
        const vw = window.innerWidth;
        const vh = window.innerHeight;
        const modalMargin = 12;
        const isMob = isMobile();
        const modalWidth = isMob ? Math.min(340, vw - (modalMargin * 2)) : 320;
        const r = widget.getBoundingClientRect();

        // Horizontal positioning: align towards the screen interior
        let targetLeft;
        if (r.left + BTN_SIZE / 2 > vw / 2) {
            // Widget is on the right half: place modal to the left of / aligned with widget's right edge
            targetLeft = r.right - modalWidth;
        } else {
            // Widget is on the left half: place modal aligned with widget's left edge
            targetLeft = r.left;
        }

        // Clamp horizontally within viewport
        const minLeft = modalMargin;
        const maxLeft = Math.max(minLeft, vw - modalWidth - modalMargin);
        targetLeft = Math.max(minLeft, Math.min(targetLeft, maxLeft));

        // Vertical positioning:
        const winHeight = win.offsetHeight || 380;
        let targetTop;

        // Check if there is room above the button (preferred)
        const spaceAbove = r.top - modalMargin;
        const spaceBelow = vh - r.bottom - modalMargin;

        if (spaceAbove >= winHeight || spaceAbove >= spaceBelow) {
            // Place above button
            targetTop = r.top - winHeight - 12;
        } else {
            // Place below button
            targetTop = r.bottom + 12;
        }

        // Clamp vertically within screen
        const minTop = modalMargin;
        const maxTop = Math.max(minTop, vh - winHeight - modalMargin);
        targetTop = Math.max(minTop, Math.min(targetTop, maxTop));

        win.style.position = 'fixed';
        win.style.left = targetLeft + 'px';
        win.style.top = targetTop + 'px';
        win.style.right = 'auto';
        win.style.bottom = 'auto';
        win.style.width = modalWidth + 'px';
        win.style.maxWidth = 'calc(100vw - 24px)';
    }

    window.__updateThreadBotWindowPosition = function (isOpening) {
        if (isOpening) {
            positionWindow();
        }
    };

    window.addEventListener('resize', () => {
        initPosition();
        if (win && !win.classList.contains('hidden')) {
            positionWindow();
        }
    });

    // Initialize position across all devices on page load
    initPosition();

    // ── Unified Drag & Click Logic (Touch + Mouse) ───────────────────────────
    let startX = 0, startY = 0, startLeft = 0, startTop = 0;
    let isDragging = false, hasDragged = false;

    // --- Touch Handlers ---
    trigger.addEventListener('touchstart', function (e) {
        const t = e.touches[0];
        startX = t.clientX;
        startY = t.clientY;
        const r = widget.getBoundingClientRect();
        startLeft = r.left;
        startTop = r.top;
        isDragging = true;
        hasDragged = false;
        widget.style.transition = 'none';
    }, { passive: true });

    document.addEventListener('touchmove', function (e) {
        if (!isDragging) return;
        const t = e.touches[0];
        const dx = t.clientX - startX;
        const dy = t.clientY - startY;
        if (!hasDragged && Math.hypot(dx, dy) < DRAG_THRESHOLD) return;
        hasDragged = true;
        e.preventDefault();
        applyPosition(...Object.values(clampPosition(startLeft + dx, startTop + dy)));
        if (win && !win.classList.contains('hidden')) {
            positionWindow();
        }
    }, { passive: false });

    document.addEventListener('touchend', function (e) {
        if (!isDragging) return;
        isDragging = false;
        widget.style.transition = 'left 0.28s cubic-bezier(0.34,1.56,0.64,1), top 0.18s ease';
        if (hasDragged) {
            const r = widget.getBoundingClientRect();
            const snapped = snapToEdge(r.left, r.top);
            applyPosition(snapped.x, snapped.y);
            savePos(snapped.x, snapped.y);
            if (win && !win.classList.contains('hidden')) {
                setTimeout(positionWindow, 300);
            }
        } else {
            if (e.cancelable) e.preventDefault();
            toggleThreadBot();
        }
    });

    // --- Mouse Handlers (Desktop, Laptop, PC) ---
    trigger.addEventListener('mousedown', function (e) {
        if (e.button !== 0) return; // Only primary (left) button
        startX = e.clientX;
        startY = e.clientY;
        const r = widget.getBoundingClientRect();
        startLeft = r.left;
        startTop = r.top;
        isDragging = true;
        hasDragged = false;
        widget.style.transition = 'none';
        document.body.style.userSelect = 'none'; // Prevent text selection while dragging
    });

    document.addEventListener('mousemove', function (e) {
        if (!isDragging) return;
        const dx = e.clientX - startX;
        const dy = e.clientY - startY;
        if (!hasDragged && Math.hypot(dx, dy) < DRAG_THRESHOLD) return;
        hasDragged = true;
        e.preventDefault();
        applyPosition(...Object.values(clampPosition(startLeft + dx, startTop + dy)));
        if (win && !win.classList.contains('hidden')) {
            positionWindow();
        }
    });

    document.addEventListener('mouseup', function (e) {
        if (!isDragging) return;
        isDragging = false;
        document.body.style.userSelect = '';
        widget.style.transition = 'left 0.28s cubic-bezier(0.34,1.56,0.64,1), top 0.18s ease';

        if (hasDragged) {
            const r = widget.getBoundingClientRect();
            const snapped = snapToEdge(r.left, r.top);
            applyPosition(snapped.x, snapped.y);
            savePos(snapped.x, snapped.y);
            if (win && !win.classList.contains('hidden')) {
                setTimeout(positionWindow, 300);
            }
        } else {
            toggleThreadBot();
        }
    });
})();
</script>
<?php endif; // customer, admin, staff ThreadBot ?>

<script>
window.showErrorModal = function(title, message) {
    const modal = document.getElementById('systemErrorModal');
    const titleEl = document.getElementById('errorModalTitle');
    const messageEl = document.getElementById('errorModalMessage');
    
    if (modal && titleEl && messageEl) {
        titleEl.textContent = title;
        messageEl.textContent = message;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
};

window.closeErrorModal = function() {
    const modal = document.getElementById('systemErrorModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};

window.showSuccessModal = function(title, message) {
    const modal = document.getElementById('systemSuccessModal');
    const titleEl = document.getElementById('successModalTitle');
    const messageEl = document.getElementById('successModalMessage');
    
    if (modal && titleEl && messageEl) {
        titleEl.textContent = title;
        messageEl.textContent = message;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }
};

window.closeSuccessModal = function() {
    const modal = document.getElementById('systemSuccessModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};

window.showConfirmModal = function(title, message, onConfirm) {
    const modal = document.getElementById('systemConfirmModal');
    const titleEl = document.getElementById('confirmModalTitle');
    const messageEl = document.getElementById('confirmModalMessage');
    const confirmBtn = document.getElementById('confirmModalActionBtn');
    
    if (modal && titleEl && messageEl && confirmBtn) {
        titleEl.textContent = title;
        messageEl.textContent = message;
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        
        // Reset confirm button state
        confirmBtn.disabled = false;
        confirmBtn.innerHTML = 'Yes, Continue';
        confirmBtn.classList.remove('opacity-75', 'cursor-not-allowed');
        
        // Use a new listener each time
        const newConfirmBtn = confirmBtn.cloneNode(true);
        confirmBtn.parentNode.replaceChild(newConfirmBtn, confirmBtn);
        
        newConfirmBtn.addEventListener('click', function() {
            newConfirmBtn.disabled = true;
            newConfirmBtn.classList.add('opacity-75', 'cursor-not-allowed');
            newConfirmBtn.innerHTML = `
                <div class="flex items-center justify-center gap-2">
                    <svg class="animate-spin h-5 w-5 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                    <span>Processing...</span>
                </div>
            `;
            if (typeof onConfirm === 'function') onConfirm();
        });
    }
};

window.closeConfirmModal = function() {
    const modal = document.getElementById('systemConfirmModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }
};
</script>
<script src="assets/js/app.js?v=<?= time() ?>"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebarToggle = document.getElementById('sidebarToggle');
    const mobileSidebar = document.getElementById('mobileSidebar');
    const sidebarOverlay = document.getElementById('sidebarOverlay');

    if (sidebarToggle && mobileSidebar && sidebarOverlay) {
        function openSidebar() {
            mobileSidebar.classList.remove('-translate-x-full');
            sidebarOverlay.classList.remove('hidden');
            setTimeout(() => {
                sidebarOverlay.classList.add('opacity-100');
            }, 50);
            document.body.style.overflow = 'hidden';
        }

        function closeSidebar() {
            mobileSidebar.classList.add('-translate-x-full');
            sidebarOverlay.classList.remove('opacity-100');
            setTimeout(() => {
                if (mobileSidebar.classList.contains('-translate-x-full')) {
                    sidebarOverlay.classList.add('hidden');
                }
            }, 300);
            document.body.style.overflow = '';
        }

        sidebarToggle.addEventListener('click', function(e) {
            e.stopPropagation();
            if (mobileSidebar.classList.contains('-translate-x-full')) {
                openSidebar();
            } else {
                closeSidebar();
            }
        });

        sidebarOverlay.addEventListener('click', closeSidebar);
        
        // Close sidebar if window resized to desktop
        window.addEventListener('resize', function() {
            if (window.innerWidth >= 1024) {
                closeSidebar();
            }
        });
    }
});
</script>
<div id="globalLogoutModal" class="fixed inset-0 z-[100] hidden items-center justify-center bg-slate-950/60 px-4 transition-opacity">
    <div class="bg-white rounded-3xl p-6 sm:p-8 max-w-sm w-full text-center shadow-2xl relative transform transition-all scale-95 opacity-0 duration-200" id="globalLogoutModalContent">
        <div class="w-16 h-16 rounded-full bg-red-50 text-red-600 flex items-center justify-center mx-auto mb-5">
            <span class="material-symbols-outlined text-3xl">logout</span>
        </div>
        <h3 class="text-2xl font-bold text-slate-900 mb-2">Ready to Leave?</h3>
        <p class="text-slate-500 text-sm mb-8 font-medium">Are you sure you want to log out of your account?</p>
        <div class="flex gap-3">
            <button type="button" onclick="closeGlobalLogoutModal()" class="flex-1 py-3.5 bg-slate-50 border border-slate-200 text-slate-600 font-bold rounded-2xl hover:bg-slate-100 hover:text-slate-900 transition-all">Cancel</button>
            <a href="logout.php" class="flex-1 py-3.5 bg-red-600 text-white font-bold rounded-2xl shadow-lg shadow-red-200 hover:bg-red-700 hover:scale-[1.02] active:scale-95 transition-all">Log Out</a>
        </div>
    </div>
</div>

<script>
function openGlobalLogoutModal() {
    const modal = document.getElementById('globalLogoutModal');
    const content = document.getElementById('globalLogoutModalContent');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
    // slight delay for transition
    requestAnimationFrame(() => {
        content.classList.remove('scale-95', 'opacity-0');
        content.classList.add('scale-100', 'opacity-100');
    });
}

function closeGlobalLogoutModal() {
    const modal = document.getElementById('globalLogoutModal');
    const content = document.getElementById('globalLogoutModalContent');
    content.classList.remove('scale-100', 'opacity-100');
    content.classList.add('scale-95', 'opacity-0');
    setTimeout(() => {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }, 200);
}

function openReceiptModal(url, title = 'Sales Invoice') {
    const existing = document.getElementById('dynamicReceiptModal');
    if (existing) existing.remove();
    
    const modalHtml = `
        <div id="dynamicReceiptModal" class="fixed inset-0 z-[250] flex items-center justify-center bg-black/70 backdrop-blur-xs px-4 transition-opacity">
            <div class="w-full max-w-2xl bg-white dark:bg-slate-900 rounded-3xl shadow-2xl flex flex-col" style="height: 90vh;">
                <div class="px-6 py-4 border-b border-slate-100 dark:border-slate-800 flex items-center justify-between bg-white dark:bg-slate-900 rounded-t-3xl shrink-0">
                    <h3 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <span class="material-symbols-outlined text-[#EC1760]">receipt_long</span>
                        ${title}
                    </h3>
                    <button type="button" onclick="closeReceiptModal()" class="w-9 h-9 rounded-full bg-slate-100 hover:bg-[#EC1760]/10 text-slate-500 hover:text-[#EC1760] flex items-center justify-center transition-colors text-xl font-bold">&times;</button>
                </div>
                <div class="flex-1 overflow-hidden relative bg-slate-100 dark:bg-slate-950">
                    <iframe id="dynamicReceiptIframe" src="${url}" class="w-full h-full border-0"></iframe>
                </div>
                <div class="px-6 py-4 border-t border-slate-100 dark:border-slate-800 flex justify-end items-center gap-3 bg-white dark:bg-slate-900 rounded-b-3xl shrink-0">
                    <button type="button" onclick="closeReceiptModal()" class="py-3 px-6 rounded-xl border-2 border-[#EC1760] text-[#EC1760] font-bold hover:bg-[#EC1760] hover:text-white transition shadow-sm text-sm">Close</button>
                    <button type="button" onclick="document.getElementById('dynamicReceiptIframe').contentWindow.print()" class="py-3 px-6 rounded-xl bg-[#EC1760] hover:bg-[#d61355] text-white font-bold hover:scale-[1.02] active:scale-95 shadow-lg shadow-[#EC1760]/20 transition flex items-center gap-2 text-sm"><span class="material-symbols-outlined text-base">print</span> Print Invoice</button>
                </div>
            </div>
        </div>
    `;
    document.body.insertAdjacentHTML('beforeend', modalHtml);
}

function closeReceiptModal() {
    const dynModal = document.getElementById('dynamicReceiptModal');
    if (dynModal) {
        dynModal.remove();
    }
    const rModal = document.getElementById('receiptModal');
    if (rModal) {
        rModal.classList.add('hidden');
        rModal.classList.remove('flex');
        const rIframe = document.getElementById('receiptIframe');
        if (rIframe) rIframe.src = '';
    }
    document.body.style.overflow = '';
}

document.addEventListener('DOMContentLoaded', function() {
    // Intercept View Receipt / Invoice Links
    document.addEventListener('click', function(e) {
        const link = e.target.closest('a[href^="receipt.php?sale_code="]');
        if (link) {
            e.preventDefault();
            const url = new URL(link.href, window.location.origin);
            url.searchParams.set('modal', '1');
            openReceiptModal(url.href, 'Sales Invoice');
        }
    });

    // Check URL for checkout completion
    const urlParams = new URLSearchParams(window.location.search);
    const receiptCode = urlParams.get('receipt_code');
    if (receiptCode) {
        // Clean URL
        const newUrl = new URL(window.location.href);
        newUrl.searchParams.delete('receipt_code');
        window.history.replaceState({}, document.title, newUrl);
        
        // Open Modal
        openReceiptModal('receipt.php?sale_code=' + encodeURIComponent(receiptCode) + '&modal=1', 'Sales Invoice - Transaction Complete');
    }
});
</script>

<?php
    $configuredTimeoutMinutes = function_exists('get_session_timeout_minutes') ? get_session_timeout_minutes($pdo ?? null) : 30;
    $configuredTimeoutSeconds = $configuredTimeoutMinutes * 60;
    // Show warning 5 minutes before expiration, or halfway if timeout is <= 5 minutes
    $configuredWarningSeconds = ($configuredTimeoutMinutes > 5) ? ($configuredTimeoutSeconds - 300) : max(30, (int)($configuredTimeoutSeconds / 2));
?>
<script>
// Session Inactivity Tracking
(function() {
    let inactiveTime = 0;
    const warningTime = <?= (int)$configuredWarningSeconds ?>;
    const logoutTime = <?= (int)$configuredTimeoutSeconds ?>;
    const totalMinutes = <?= (int)$configuredTimeoutMinutes ?>;
    let warningShown = false;
    
    function resetInactivity() {
        inactiveTime = 0;
        if (warningShown) {
            warningShown = false;
            const warningModal = document.getElementById('sessionWarningModal');
            if (warningModal) warningModal.classList.add('hidden');
        }
    }
    
    // Listen for user interactions
    ['mousemove', 'keydown', 'click', 'scroll', 'touchstart'].forEach(evt => {
        document.addEventListener(evt, resetInactivity, { passive: true });
    });
    
    // Inactivity checker runs every second
    setInterval(() => {
        inactiveTime++;
        
        if (inactiveTime === warningTime) {
            warningShown = true;
            const minsLeft = Math.max(1, Math.round((logoutTime - warningTime) / 60));
            alert("Warning: Your session will expire in " + minsLeft + " minute" + (minsLeft > 1 ? "s" : "") + " due to inactivity. Please interact with the page to keep your session active.");
        }
        
        if (inactiveTime >= logoutTime) {
            window.location.href = "logout.php?reason=timeout";
        }
    }, 1000);
})();
</script>
</body>
</html>
<?php
}

if (!function_exists('render_footer')) {
    function render_footer(): void {
        // Safe no-op if already rendered by render_sidebar, or closes tags if needed
    }
}
