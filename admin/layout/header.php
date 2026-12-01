<?php
// Bagian atas halaman: <head>, sidebar, dan header.
// Sebelum include file ini, isi variabel $title.

$user = current_user();
$currentPage = basename($_SERVER['SCRIPT_NAME']);
$title = $title ?? 'SPA Monitoring';

$icons = [
    'home' => 'M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6',
    'calendar' => 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
    'users' => 'M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z',
    'sparkles' => 'M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z',
    'user-check' => 'M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z',
    'credit-card' => 'M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z',
    'door' => 'M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4',
    'plus-circle' => 'M12 9v3m0 0v3m0-3h3m-3 0H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z',
    'list' => 'M4 6h16M4 10h16M4 14h16M4 18h16',
    'star' => 'M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z',
    'trending-up' => 'M13 7h8m0 0v8m0-8l-8 8-4-4-6 6',
];

// Menu sidebar per peran. 'pages' = file lain yang membuat menu ini aktif.
$menus = [
    'owner' => [
        ['label' => 'Dashboard', 'icon' => 'home', 'url' => 'dashboard.php', 'pages' => []],
        ['label' => 'Bookings', 'icon' => 'calendar', 'url' => 'bookings.php', 'pages' => ['booking_form.php', 'booking_detail.php']],
        ['label' => 'Customers', 'icon' => 'users', 'url' => 'customers.php', 'pages' => ['customer_form.php', 'customer_detail.php']],
        ['label' => 'Layanan', 'icon' => 'sparkles', 'url' => 'services.php', 'pages' => ['service_form.php'], 'children' => [
            ['label' => 'Daftar Layanan', 'url' => 'services.php', 'pages' => ['service_form.php']],
            ['label' => 'Kategori', 'url' => 'categories.php', 'pages' => ['category_form.php']],
        ]],
        ['label' => 'Terapis', 'icon' => 'user-check', 'url' => 'therapists.php', 'pages' => ['therapist_form.php', 'therapist_detail.php', 'therapist_schedule.php']],
        ['label' => 'Ruangan', 'icon' => 'door', 'url' => 'rooms.php', 'pages' => ['room_form.php']],
        ['label' => 'Transaksi', 'icon' => 'credit-card', 'url' => 'transactions.php', 'pages' => ['transaction_detail.php', 'transaction_manual.php']],
    ],
    'staff' => [
        ['label' => 'Bookings', 'icon' => 'calendar', 'url' => 'bookings.php', 'pages' => ['booking_detail.php']],
        ['label' => '+ Booking Baru', 'icon' => 'plus-circle', 'url' => 'booking_form.php', 'pages' => [], 'highlight' => true],
        ['label' => 'Customers', 'icon' => 'users', 'url' => 'customers.php', 'pages' => ['customer_form.php', 'customer_detail.php']],
        ['label' => 'Transaksi', 'icon' => 'credit-card', 'url' => 'transactions.php', 'pages' => ['transaction_detail.php', 'transaction_manual.php']],
    ],
    'therapist' => [
        ['label' => 'Jadwal Saya', 'icon' => 'calendar', 'url' => 'my_schedule.php', 'pages' => []],
        ['label' => 'Booking Saya', 'icon' => 'list', 'url' => 'my_bookings.php', 'pages' => ['booking_detail.php']],
        ['label' => 'Rating Saya', 'icon' => 'star', 'url' => 'my_ratings.php', 'pages' => []],
        ['label' => 'Performa', 'icon' => 'trending-up', 'url' => 'my_performance.php', 'pages' => []],
    ],
];
$menu = $user ? $menus[$user['role']] : [];

function menu_active($item, $currentPage)
{
    if ($item['url'] === $currentPage || in_array($currentPage, $item['pages'] ?? [])) {
        return true;
    }
    foreach ($item['children'] ?? [] as $child) {
        if (menu_active($child, $currentPage)) {
            return true;
        }
    }
    return false;
}

function menu_icon($icons, $name)
{
    return '<svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="' . $icons[$name] . '"/></svg>';
}

$unreadCount = $user ? (int) fetch_value('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0', [$user['id']]) : 0;
$flash = get_flash();

// Class Tailwind yang sama untuk semua input form
$inputClass = 'w-full bg-white px-3 py-2.5 border border-gray-300 rounded-xl focus:ring-2 focus:ring-primary-500 focus:border-primary-500 text-sm';
?>
<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= esc($title) ?> - SPA Monitoring</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#fafbea', 100: '#f0f2cc', 200: '#e0e49a', 300: '#c9cf60',
                            400: '#b5bc3c', 500: '#A4AA26', 600: '#8c911d', 700: '#717517',
                            800: '#5a5d12', 900: '#44460e',
                        }
                    }
                }
            }
        }
    </script>
    <link rel="stylesheet" href="../assets/css/custom.css">
</head>
<body class="bg-gray-50 min-h-screen">

<div class="min-h-screen flex">
    <!-- Sidebar (desktop) -->
    <aside id="sidebar-desktop" class="hidden lg:flex lg:flex-col lg:w-64 bg-primary-500 text-white flex-shrink-0">
        <div class="p-6 border-b border-white/10">
            <h1 id="sidebar-brand" class="text-xl font-bold whitespace-nowrap">SPA Monitoring</h1>
            <p class="text-white/60 text-sm mt-1 sidebar-label"><?= $user ? esc(role_label($user['role'])) : '' ?></p>
        </div>
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            <?php include __DIR__ . '/menu.php'; ?>
        </nav>
        <div class="p-4 border-t border-white/10">
            <a href="logout.php" class="w-full flex items-center gap-3 px-3 py-2 text-white/70 hover:text-white hover:bg-white/10 rounded-lg transition">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/></svg>
                <span class="sidebar-label">Keluar</span>
            </a>
        </div>
    </aside>

    <!-- Sidebar (mobile) -->
    <div id="sidebar-overlay" class="hidden fixed inset-0 bg-black/50 z-40 lg:hidden" onclick="toggleMobileMenu()"></div>
    <aside id="sidebar-mobile" class="hidden fixed top-0 left-0 bottom-0 w-72 bg-primary-500 text-white z-50 flex flex-col">
        <div class="p-6 border-b border-white/10 flex items-center justify-between">
            <h1 class="text-xl font-bold">SPA Monitoring</h1>
            <button type="button" onclick="toggleMobileMenu()" class="p-1 hover:bg-white/10 rounded">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <nav class="flex-1 overflow-y-auto py-4 px-3 space-y-1">
            <?php include __DIR__ . '/menu.php'; ?>
        </nav>
        <div class="p-4 border-t border-white/10">
            <a href="logout.php" class="flex items-center gap-3 px-3 py-2 text-white/70 hover:text-white hover:bg-white/10 rounded-lg">Keluar</a>
        </div>
    </aside>

    <!-- Konten utama -->
    <div class="flex-1 flex flex-col min-w-0">
        <header class="bg-white shadow-sm border-b border-gray-200 sticky top-0 z-30">
            <div class="flex items-center justify-between px-4 py-3 lg:px-6">
                <div class="flex items-center gap-3">
                    <button type="button" onclick="toggleMobileMenu()" class="lg:hidden p-2 rounded-lg hover:bg-gray-100">
                        <svg class="w-5 h-5 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <button type="button" onclick="toggleSidebar()" class="hidden lg:flex items-center justify-center w-9 h-9 rounded-lg hover:bg-gray-100">
                        <svg id="sidebar-toggle-icon" class="w-5 h-5 text-gray-600 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    </button>
                    <h2 class="text-lg font-semibold text-gray-800"><?= esc($title) ?></h2>
                </div>
                <?php if ($user): ?>
                <div class="flex items-center gap-3">
                    <a href="notifications.php" class="relative p-2 rounded-lg hover:bg-gray-100">
                        <svg class="w-6 h-6 text-gray-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
                        <?php if ($unreadCount > 0): ?>
                            <span class="absolute -top-1 -right-1 w-5 h-5 bg-red-500 text-white text-xs rounded-full flex items-center justify-center font-bold"><?= $unreadCount > 9 ? '9+' : $unreadCount ?></span>
                        <?php endif; ?>
                    </a>
                    <div class="relative" id="user-menu">
                        <button type="button" onclick="document.getElementById('user-dropdown').classList.toggle('hidden')" class="flex items-center gap-2 p-2 rounded-lg hover:bg-gray-100">
                            <div class="w-8 h-8 bg-primary-100 text-primary-700 rounded-full flex items-center justify-center font-semibold text-sm"><?= esc(strtoupper(substr($user['full_name'], 0, 1))) ?></div>
                            <span class="hidden sm:block text-sm font-medium text-gray-700"><?= esc($user['full_name']) ?></span>
                            <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>
                        <div id="user-dropdown" class="hidden absolute right-0 mt-2 w-52 bg-white rounded-xl shadow-lg border border-gray-200 py-1 z-50">
                            <div class="px-4 py-2 border-b border-gray-100">
                                <p class="text-sm font-medium text-gray-800"><?= esc($user['full_name']) ?></p>
                                <p class="text-xs text-gray-500"><?= esc(role_label($user['role'])) ?></p>
                            </div>
                            <a href="change_password.php" class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">Ganti Password</a>
                            <a href="logout.php" class="block px-4 py-2 text-sm text-red-600 hover:bg-red-50">Keluar</a>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </header>

        <main class="flex-1 p-4 lg:p-6">
            <?php if ($flash): ?>
                <div class="mb-4 px-4 py-3 rounded-xl text-sm <?= $flash['type'] === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-green-50 text-green-700 border border-green-200' ?>">
                    <?= esc($flash['message']) ?>
                </div>
            <?php endif; ?>
