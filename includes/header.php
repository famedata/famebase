<?php
/**
 * modules/famebase/includes/header.php
 * Master Header - Unified Dynamic Branding
 */
global $meta; 

// 1. Pull dynamic branding values from database
// We use get_fd_option(key, fallback) to ensure the site looks good even if DB is fresh
$site_name     = get_fd_option('site_name', 'FameData');
$site_tagline  = get_fd_option('site_tagline', 'The Free Knowledge Base');
$site_logo     = get_fd_option('site_logo', '/assets/img/branding/logo_logo.svg');
$site_favicon  = get_fd_option('site_favicon', '/assets/img/branding/site_favicon.ico');
$site_icon     = get_fd_option('site_icon', '/assets/img/branding/logo_icon.png');
$fallback_avtr = get_fd_option('user_fallback_avatar', '/assets/img/branding/user_fallback_avatar.png');

// 2. User Authentication State
$is_logged_in = is_logged_in();
$user_pic     = $_SESSION['user_picture'] ?? $_SESSION['user_image_url'] ?? $fallback_avtr;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <title><?= htmlspecialchars($meta['title'] ?? $site_name) ?> | <?= htmlspecialchars($site_tagline) ?></title>
    
    <link rel="icon" href="<?= htmlspecialchars($site_favicon) ?>">
    <link rel="apple-touch-icon" href="<?= htmlspecialchars($site_icon) ?>">
    
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" />
    
    <?php 
    /**
     * FameData Head Hook
     * Loads SEO metadata, Schema JSON-LD, and Custom Theme Styles
     */
    if(function_exists('do_action')) do_action('famedata_head'); 
    ?>
</head>
<body class="bg-slate-50">

<header class="site-header">
    <div class="header-inner">
        <div class="flex items-center gap-4">
            <button onclick="toggleCommonsMenu()" class="header-icon-btn" aria-label="Menu Toggle">
                <i class="fa-solid fa-bars"></i>
            </button>
            <a href="/" class="flex items-center gap-3 group">
                <img src="<?= htmlspecialchars($site_icon) ?>" 
                     alt="<?= htmlspecialchars($site_name) ?>" 
                     class="logo-img transition-transform group-hover:scale-105">
                
                <span class="hidden sm:block font-black italic text-slate-900 tracking-tighter uppercase">
                    <?= htmlspecialchars($site_name) ?>
                </span>
            </a>
        </div>

        <div class="flex items-center gap-2">
            <a href="/explore/" class="header-icon-btn" title="Explore Graph">
                <i class="fa-solid fa-magnifying-glass"></i>
            </a>
            <a href="https://commons.famedata.org/upload/" class="header-icon-btn" title="Upload Media">
                <i class="fa-solid fa-cloud-arrow-up"></i>
            </a>

            <?php if ($is_logged_in): ?>
                <a href="/admin/" class="p-1 hover:bg-slate-100 rounded-full transition shadow-sm border border-slate-100">
                    <img src="<?= htmlspecialchars($user_pic) ?>" 
                         class="user-avatar-sm" 
                         alt="User Profile"
                         onerror="this.src='<?= $fallback_avtr ?>'">
                </a>
            <?php else: ?>
                <a href="/sso-login.php" class="header-icon-btn" title="Login">
                    <i class="fa-solid fa-circle-user"></i>
                </a>
            <?php endif; ?>
        </div>
    </div>
</header>