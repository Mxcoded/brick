<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="light">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">

    @php
        $siteName = (string) setting('hotel_name', 'Your Hotel');
        $siteCity = (string) setting('city', '');
        $siteCountry = (string) setting('country', '');
        $siteDescription = (string) setting('description', '');
        $siteKeywords = (string) setting('keywords', '');
        $sitePhone = (string) setting('phone', '');
        $siteEmail = (string) setting('email', '');
        $siteAddress = (string) setting('address', '');
        $pageTitle = trim((string) $__env->yieldContent('title')) ?: 'Home';
        $resolvedTitle = site_title($pageTitle);
        $descriptionText = $meta_description ?? $description ?? $siteDescription;
        $keywordsText = $meta_keywords ?? $keywords ?? $siteKeywords;
        $ogTitle = $og_title ?? $resolvedTitle;
        $ogDescription = $og_description ?? $descriptionText;
        $ogImage = setting_image_url($og_image ?? setting('share_image') ?? setting('logo'));
        $faviconUrl = setting_image_url(setting('favicon'), 'favicon.ico');
        $latitude = (string) setting('geo_latitude', '');
        $longitude = (string) setting('geo_longitude', '');
    @endphp

    <title>{{ $resolvedTitle }}</title>

    <meta name="description" content="{{ $descriptionText }}">
    <meta name="keywords" content="{{ $keywordsText }}">
    <meta name="author" content="{{ $author ?? $siteName }}">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="{{ url()->current() }}">

    <!-- Hreflang -->
    <link rel="alternate" href="{{ url()->current() }}" hreflang="en-NG">
    <link rel="alternate" href="{{ url()->current() }}" hreflang="en">

    <!-- Open Graph -->
    <meta property="og:type" content="website">
    <meta property="og:site_name" content="{{ $siteName }}">
    <meta property="og:title" content="{{ $ogTitle }}">
    <meta property="og:description" content="{{ $ogDescription }}">
    <meta property="og:url" content="{{ url()->current() }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta property="og:locale" content="en_NG">
    @if ($sitePhone !== '')
        <meta property="og:phone_number" content="{{ $sitePhone }}">
    @endif
    @if ($siteAddress !== '')
        <meta property="og:street_address" content="{{ $siteAddress }}">
    @endif
    @if ($siteCity !== '')
        <meta property="og:locality" content="{{ $siteCity }}">
    @endif
    @if ($siteCountry !== '')
        <meta property="og:country_name" content="{{ $siteCountry }}">
    @endif

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $ogTitle }}">
    <meta name="twitter:description" content="{{ $ogDescription }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <!-- Geo Tags -->
    @if (setting('geo_region'))
        <meta name="geo.region" content="{{ setting('geo_region') }}">
    @endif
    @if ($siteCity !== '')
        <meta name="geo.placename" content="{{ $siteCity }}">
    @endif
    @if ($latitude !== '' && $longitude !== '')
        <meta name="geo.position" content="{{ $latitude }};{{ $longitude }}">
        <meta name="ICBM" content="{{ $latitude }}, {{ $longitude }}">
    @endif

    <!-- Favicon -->
    <link rel="icon" href="{{ $faviconUrl }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ $faviconUrl }}">
    <link rel="manifest" href="{{ route('website.manifest') }}">

    <!-- Preconnect to CDNs -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="preconnect" href="https://cdn.jsdelivr.net">

    <!-- Critical CSS (render-blocking, above-the-fold) -->
    @vite(['resources/sass/app.scss'])
    <link rel="preload"
        href="https://fonts.bunny.net/css?family=Montserrat:400,500,600,700|Playfair+Display:400,500,700&display=swap"
        as="style" onload="this.onload=null;this.rel='stylesheet'">
    <noscript>
        <link
            href="https://fonts.bunny.net/css?family=Montserrat:400,500,600,700|Playfair+Display:400,500,700&display=swap"
            rel="stylesheet">
    </noscript>

    <style>
        /* Design System Tokens */
        :root {
            --color-white: #FFFFFF;
            --color-gold: #C8A165;
            --color-dark-gray: #333333;
            --color-soft-neutral: #F5F5F0;

            --font-primary: 'Proxima Nova', Arial, Helvetica, sans-serif;

            /* Brand aliases (shared with booking flow) */
            --brand-gold: var(--color-gold);
            --brand-gold-light: #d4b07a;
            --brand-gold-dark: #b08c54;
            --brand-dark: #1a1a2e;
            --brand-cream: #faf8f5;
        }

        /* Typography */
        @font-face {
            font-family: 'Proxima Nova';
            src: url("{{ asset('fonts/Proxima Nova Regular.ttf') }}") format('truetype');
            font-weight: normal;
            font-style: normal;
            font-display: swap;
        }

        body {
            font-family: var(--font-primary);
            background-color: var(--color-white);
            color: var(--color-dark-gray);
        }

        h1,
        h2,
        h3,
        h4,
        h5,
        h6 {
            font-family: var(--font-primary);
            color: var(--color-dark-gray);
        }

        /* Component Overrides */
        .bg-dark {
            background-color: var(--color-dark-gray) !important;
        }

        .bg-light {
            background-color: var(--color-soft-neutral) !important;
        }

        .text-primary {
            color: var(--color-gold) !important;
        }

        .btn-primary {
            background-color: var(--color-gold);
            border-color: var(--color-gold);
            color: var(--color-dark-gray);
            /* Dark text for contrast on Gold */
            font-weight: 600;
        }

        .btn-primary:hover {
            background-color: #b08d55;
            /* Darker Gold */
            border-color: #b08d55;
            color: var(--color-white);
        }

        .btn-outline-primary {
            color: var(--color-gold);
            border-color: var(--color-gold);
        }

        .btn-outline-primary:hover {
            background-color: var(--color-gold);
            border-color: var(--color-gold);
            color: var(--color-dark-gray);
        }

        .btn-outline-light:hover {
            color: var(--color-dark-gray);
        }

        /* ===== Scroll Progress Bar ===== */
        .scroll-progress {
            position: fixed;
            top: 0;
            left: 0;
            height: 3px;
            background: linear-gradient(to right, #C8A165, #d4b070);
            z-index: 99999;
            width: 0%;
            transition: width 0.1s linear;
            box-shadow: 0 0 8px rgba(200, 161, 101, 0.4);
        }

        /* ===== Dropdown Enhancements ===== */
        .navbar .dropdown-menu {
            background: #1e1e1e;
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 10px;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.4);
            padding: 0.5rem;
            margin-top: 0.5rem;
            z-index: 9999;
            transition: opacity 0.2s ease, transform 0.2s ease;
        }

        .navbar .dropdown-menu.show {
            animation: dropdownIn 0.25s ease;
        }

        @keyframes dropdownIn {
            from {
                opacity: 0;
                transform: translateY(-6px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @media (min-width: 992px) {
            .navbar .dropdown-menu {
                display: block;
                opacity: 0;
                transform: translateY(8px);
                pointer-events: none;
            }

            .navbar .dropdown:hover>.dropdown-menu,
            .navbar .dropdown:focus-within>.dropdown-menu,
            .navbar .dropdown-menu.show {
                opacity: 1;
                transform: translateY(0);
                pointer-events: auto;
            }
        }

        /* ===== Enhanced Navbar ===== */
        .navbar {
            padding-top: 0.75rem;
            padding-bottom: 0.75rem;
            transition: all 0.3s ease;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            background: rgba(26, 26, 26, 0.92) !important;
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
        }

        .navbar.navbar-shrink {
            padding-top: 0.35rem;
            padding-bottom: 0.35rem;
            box-shadow: 0 2px 20px rgba(0, 0, 0, 0.3);
            border-bottom-color: rgba(200, 161, 101, 0.15);
        }

        .navbar-brand {
            padding: 0;
            position: relative;
            z-index: 1060;
        }

        .site-brand-text {
            display: inline-block;
            color: #fff;
            font-family: 'Playfair Display', serif;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            line-height: 1.1;
        }

        .footer-logo.site-brand-text {
            font-size: 1.5rem;
            max-width: 220px;
        }

        .navbar-brand img {
            height: 80px;
            width: auto;
            transition: all 0.3s ease;
            filter: drop-shadow(0 2px 4px rgba(0, 0, 0, 0.2));
        }

        .navbar.navbar-shrink .navbar-brand img {
            height: 55px;
        }

        .navbar-brand img:hover {
            transform: scale(1.05);
        }

        .navbar-toggler {
            z-index: 2;
            position: relative;
            border: none;
            padding: 0;
            width: 36px;
            height: 36px;
        }

        /* Nav link base */
        .nav-link {
            font-weight: 500;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            font-size: 0.8rem;
            padding: 0.5rem 1.1rem !important;
            transition: all 0.3s ease;
            position: relative;
            color: rgba(255, 255, 255, 0.8) !important;
        }

        .nav-link::after {
            content: '';
            position: absolute;
            bottom: 2px;
            left: 1.1rem;
            right: 1.1rem;
            height: 2px;
            background: var(--color-gold);
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .nav-link:hover {
            color: #fff !important;
        }

        .nav-link:hover::after {
            transform: scaleX(1);
        }

        .nav-link.active {
            color: var(--color-gold) !important;
            text-shadow: 0 0 12px rgba(200, 161, 101, 0.3);
        }

        .nav-link.active::after {
            transform: scaleX(1);
        }

        /* Navbar CTA buttons */
        .btn-nav-auth {
            font-size: 0.78rem;
            font-weight: 600;
            letter-spacing: 0.5px;
            text-transform: uppercase;
            padding: 0.45rem 1.1rem;
            border-radius: 6px;
            transition: all 0.3s ease;
        }

        .btn-nav-auth:hover {
            transform: translateY(-1px);
        }

        .btn-nav-gold {
            background: var(--color-gold);
            border: 1px solid var(--color-gold);
            color: #1a1a1a !important;
            box-shadow: 0 2px 8px rgba(200, 161, 101, 0.3);
        }

        .btn-nav-gold:hover {
            background: #b08d55;
            border-color: #b08d55;
            color: #fff !important;
            box-shadow: 0 4px 14px rgba(200, 161, 101, 0.4);
        }

        .btn-nav-book {
            animation: bookPulse 2.5s ease-in-out infinite;
        }

        @keyframes bookPulse {

            0%,
            100% {
                box-shadow: 0 2px 8px rgba(200, 161, 101, 0.3);
            }

            50% {
                box-shadow: 0 2px 20px rgba(200, 161, 101, 0.6);
            }
        }

        .btn-nav-outline {
            border: 1px solid rgba(255, 255, 255, 0.3);
            color: #fff !important;
            background: transparent;
        }

        .btn-nav-outline:hover {
            border-color: var(--color-gold);
            color: var(--color-gold) !important;
            background: rgba(200, 161, 101, 0.08);
        }

        /* ===== Animated Hamburger ===== */
        .navbar-toggler:focus {
            box-shadow: none;
        }

        .navbar-toggler-icon {
            background-image: none !important;
            position: relative;
            width: 28px;
            height: 20px;
            display: inline-block;
        }

        .navbar-toggler-icon span {
            display: block;
            position: absolute;
            height: 2px;
            width: 100%;
            background: #fff;
            border-radius: 2px;
            left: 0;
            transition: all 0.3s ease;
        }

        .navbar-toggler-icon span:nth-child(1) {
            top: 0;
        }

        .navbar-toggler-icon span:nth-child(2) {
            top: 9px;
        }

        .navbar-toggler-icon span:nth-child(3) {
            top: 18px;
        }

        .navbar-toggler[aria-expanded="true"] .navbar-toggler-icon span:nth-child(1) {
            top: 9px;
            transform: rotate(45deg);
        }

        .navbar-toggler[aria-expanded="true"] .navbar-toggler-icon span:nth-child(2) {
            opacity: 0;
        }

        .navbar-toggler[aria-expanded="true"] .navbar-toggler-icon span:nth-child(3) {
            top: 9px;
            transform: rotate(-45deg);
        }

        /* ===== Desktop nav stack ===== */
        .navbar-collapse {
            position: relative;
            z-index: 1;
        }

        /* ===== Mobile Menu: prevent body scroll but allow overlay scroll ===== */
        /* ===== Mobile Menu ===== */
        @media (max-width: 991.98px) {
            .navbar {
                padding-top: 0.6rem;
                padding-bottom: 0.6rem;
            }

            .navbar-brand img {
                height: 55px;
            }

            .navbar.navbar-shrink .navbar-brand img {
                height: 48px;
            }

            .navbar-collapse {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: linear-gradient(180deg, rgba(15, 15, 15, 0.99) 0%, rgba(25, 25, 25, 0.99) 100%);
                z-index: 1050;
                padding: 1rem 1.25rem 1.5rem;
                max-height: calc(100vh - 100%);
                overflow-y: auto;
                border-top: 1px solid rgba(200, 161, 101, 0.15);
                box-shadow: 0 8px 30px rgba(0, 0, 0, 0.5);
            }

            .navbar-collapse.show {
                display: block !important;
            }

            .navbar-nav {
                margin: 0 !important;
            }

            .navbar-nav .nav-link {
                font-size: 1rem;
                font-weight: 500;
                padding: 0.85rem 0 !important;
                border-bottom: 1px solid rgba(255, 255, 255, 0.06);
                display: flex;
                align-items: center;
                justify-content: space-between;
            }

            .navbar-nav .nav-link::after {
                display: none;
            }

            .navbar-nav .nav-link.active {
                color: var(--color-gold) !important;
                padding-left: 1rem !important;
                border-left: 3px solid var(--color-gold);
                background: rgba(200, 161, 101, 0.08);
                border-radius: 0 8px 8px 0;
            }

            .navbar-nav .nav-link:hover:not(.active) {
                background: rgba(255, 255, 255, 0.03);
                padding-left: 0.5rem !important;
            }

            /* Mobile Dropdown Styles */
            .navbar .dropdown-menu {
                position: static !important;
                float: none !important;
                background: rgba(200, 161, 101, 0.05) !important;
                border: none !important;
                border-radius: 10px !important;
                box-shadow: none !important;
                padding: 0.5rem !important;
                margin: 0.25rem 0 0.5rem 0 !important;
                transform: none !important;
            }

            .navbar .dropdown-item {
                font-size: 0.9rem;
                padding: 0.65rem 1rem;
                color: rgba(255, 255, 255, 0.8);
                border-radius: 6px;
                margin-bottom: 2px;
            }

            .navbar .dropdown-item:hover,
            .navbar .dropdown-item:focus {
                background: rgba(200, 161, 101, 0.15);
                color: var(--color-gold);
            }

            .navbar .dropdown-item i {
                width: 24px;
            }

            .navbar .dropdown-divider {
                border-color: rgba(255, 255, 255, 0.08) !important;
                margin: 0.35rem 0.5rem !important;
                display: block !important;
            }

            .navbar .dropdown-toggle::after {
                transition: transform 0.3s ease;
            }

            .navbar .dropdown.show .dropdown-toggle::after {
                transform: rotate(180deg);
            }

            /* Mobile Auth Section */
            .nav-mobile-auth {
                display: flex;
                flex-direction: column;
                gap: 0.75rem;
                margin-top: 1.5rem;
                padding-top: 1.5rem;
                border-top: 1px solid rgba(200, 161, 101, 0.2);
            }

            .mobile-auth-label {
                font-size: 0.7rem;
                text-transform: uppercase;
                letter-spacing: 1.5px;
                color: rgba(255, 255, 255, 0.4);
                margin-bottom: 0.25rem;
            }

            .nav-mobile-auth .btn {
                padding: 0.9rem 1.25rem;
                font-size: 0.9rem;
                font-weight: 600;
                border-radius: 10px;
                text-transform: uppercase;
                letter-spacing: 0.5px;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 0.5rem;
                transition: all 0.25s ease;
            }

            .btn-mobile-signin {
                background: transparent;
                border: 2px solid rgba(255, 255, 255, 0.2);
                color: #fff;
            }

            .btn-mobile-signin:hover {
                border-color: var(--color-gold);
                color: var(--color-gold);
                background: rgba(200, 161, 101, 0.1);
            }

            .btn-mobile-register {
                background: transparent;
                border: 2px solid var(--color-gold);
                color: var(--color-gold);
            }

            .btn-mobile-register:hover {
                background: var(--color-gold);
                color: #1a1a1a;
            }

            .btn-mobile-book {
                background: linear-gradient(135deg, var(--color-gold) 0%, #b08d55 100%);
                border: none;
                color: #1a1a1a;
                box-shadow: 0 4px 15px rgba(200, 161, 101, 0.3);
            }

            .btn-mobile-book:hover {
                background: linear-gradient(135deg, #b08d55 0%, var(--color-gold) 100%);
                transform: translateY(-2px);
                box-shadow: 0 6px 20px rgba(200, 161, 101, 0.4);
                color: #1a1a1a;
            }

            /* Mobile Contact Info */
            .mobile-contact-info {
                margin-top: 1.5rem;
                padding-top: 1rem;
                border-top: 1px solid rgba(255, 255, 255, 0.06);
            }

            .mobile-contact-item {
                display: flex;
                align-items: center;
                gap: 0.75rem;
                padding: 0.5rem 0;
                color: rgba(255, 255, 255, 0.6);
                font-size: 0.85rem;
            }

            .mobile-contact-item i {
                color: var(--color-gold);
                width: 20px;
                text-align: center;
            }

            .mobile-contact-item a {
                color: rgba(255, 255, 255, 0.6);
                text-decoration: none;
            }

            .mobile-contact-item a:hover {
                color: var(--color-gold);
            }

            /* Social Links in Mobile Menu */
            .mobile-social-links {
                display: flex;
                justify-content: center;
                gap: 1rem;
                margin-top: 1rem;
                padding-top: 1rem;
            }

            .mobile-social-links a {
                width: 40px;
                height: 40px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.08);
                display: flex;
                align-items: center;
                justify-content: center;
                color: rgba(255, 255, 255, 0.7);
                transition: all 0.2s ease;
            }

            .mobile-social-links a:hover {
                background: var(--color-gold);
                color: #1a1a1a;
                transform: translateY(-3px);
            }

            .desktop-cta {
                display: none !important;
            }
        }

        @media (min-width: 992px) {
            .mobile-auth-links {
                display: none !important;
            }
        }

        @media (max-width: 768px) {
            .navbar-brand img {
                height: 48px;
            }

            .navbar.navbar-shrink .navbar-brand img {
                height: 42px;
            }
        }

        @media (max-width: 576px) {
            .navbar {
                padding-top: 0.5rem;
                padding-bottom: 0.5rem;
            }

            .navbar-brand img {
                height: 44px;
            }

            .navbar-toggler {
                width: 32px;
                height: 32px;
            }

            .navbar-toggler-icon {
                width: 24px;
                height: 16px;
            }

            .navbar-toggler-icon span:nth-child(2) {
                top: 7px;
            }

            .navbar-toggler-icon span:nth-child(3) {
                top: 14px;
            }

            .navbar-collapse {
                padding: 0.75rem 1rem 1.25rem;
            }

            .navbar-nav .nav-link {
                font-size: 0.95rem;
                padding: 0.75rem 0 !important;
            }

            .nav-mobile-auth .btn {
                padding: 0.8rem 1rem;
                font-size: 0.85rem;
            }
        }

        @media (max-width: 400px) {
            .navbar-brand img {
                height: 38px;
            }

            .navbar-toggler {
                width: 28px;
                height: 28px;
            }

            .navbar-toggler-icon {
                width: 22px;
                height: 14px;
            }

            .navbar-toggler-icon span:nth-child(2) {
                top: 6px;
            }

            .navbar-toggler-icon span:nth-child(3) {
                top: 12px;
            }

            .navbar-collapse {
                padding: 0.5rem 0.75rem 1rem;
            }

            .navbar-nav .nav-link {
                font-size: 0.88rem;
                padding: 0.65rem 0 !important;
            }

            .navbar .dropdown-item {
                font-size: 0.82rem;
                padding: 0.55rem 0.85rem;
            }

            .nav-mobile-auth .btn {
                padding: 0.7rem 0.85rem;
                font-size: 0.8rem;
                min-height: 48px;
                border-radius: 8px;
            }

            .mobile-auth-label {
                font-size: 0.65rem;
            }

            .mobile-contact-item {
                font-size: 0.78rem;
                padding: 0.4rem 0;
            }

            .mobile-social-links a {
                width: 36px;
                height: 36px;
            }
        }

        /* ===== Dropdown ===== */
        .navbar .dropdown-item {
            padding: 0.6rem 0.9rem;
            border-radius: 6px;
            transition: all 0.2s ease;
            color: rgba(255, 255, 255, 0.85);
        }

        .navbar .dropdown-item:hover {
            background: rgba(200, 161, 101, 0.12);
            color: var(--color-gold);
        }

        .navbar .dropdown-item small {
            font-size: 0.75rem;
            opacity: 0.6;
        }

        .navbar .dropdown-divider {
            border-color: rgba(255, 255, 255, 0.08);
        }

        /* Footer logo styling */
        .footer-logo {
            height: 70px;
            width: auto;
            margin-bottom: 1rem;
        }

        @media (max-width: 992px) {
            .footer-logo {
                height: 60px;
            }
        }

        @media (max-width: 576px) {
            .footer-logo {
                height: 50px;
            }
        }

        .text-muted-footer {
            opacity: 0.8;
        }

        /* Ensure proper footer layout */
        .footer-content {
            display: flex;
            flex-wrap: wrap;
        }

        /* ===== Mobile Sticky Booking Bar ===== */
        .mobile-sticky-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 2147483000;
            display: flex;
            gap: 0;
            background: rgba(26, 26, 26, 0.98);
            backdrop-filter: blur(12px);
            border-top: 1px solid rgba(200, 161, 101, 0.2);
            transition: transform 0.35s cubic-bezier(0.4, 0, 0.2, 1);
            padding: 0 0 env(safe-area-inset-bottom);
            box-shadow: 0 -4px 20px rgba(0, 0, 0, 0.3);
        }

        .btn-book-sticky,
        .btn-call-sticky {
            flex: 1;
            padding: 0.85rem 1rem;
            font-size: 0.9rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            border-radius: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        .btn-book-sticky {
            background: linear-gradient(135deg, #C8A165, #b8924f);
            color: #1a1a1a;
        }

        .btn-book-sticky:hover {
            background: linear-gradient(135deg, #b8924f, #a07d3e);
            color: #1a1a1a;
        }

        .btn-call-sticky {
            background: rgba(255, 255, 255, 0.08);
            color: #fff;
        }

        .btn-call-sticky:hover {
            background: rgba(255, 255, 255, 0.15);
            color: #fff;
        }

        @media (min-width: 992px) {
            .mobile-sticky-bar {
                display: none !important;
            }

            .btn-newsletter-trigger {
                bottom: 30px;
            }
        }

        @media (max-width: 991.98px) {
            body {
                padding-bottom: calc(62px + env(safe-area-inset-bottom));
            }

            .mobile-sticky-bar {
                z-index: 2147483000;
            }
        }
    </style>

    <!-- Non-critical styles (loaded after first paint, not render-blocking) -->
    <style media="print" id="deferred-styles">
        /* ===== Booking Progress Indicator ===== */
        .booking-progress-container {
            max-width: 600px;
            margin: 0 auto;
        }

        .booking-progress {
            position: relative;
        }

        .progress-step {
            display: flex;
            flex-direction: column;
            align-items: center;
            z-index: 2;
        }

        .progress-step .step-icon {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .progress-step.pending .step-icon {
            background-color: #e9ecef;
            color: #6c757d;
            border: 2px solid #dee2e6;
        }

        .progress-step.active .step-icon {
            background-color: var(--color-gold);
            color: #fff;
            border: 2px solid var(--color-gold);
            box-shadow: 0 0 0 4px rgba(200, 161, 101, 0.2);
        }

        .progress-step.completed .step-icon {
            background-color: #198754;
            color: #fff;
            border: 2px solid #198754;
        }

        .progress-step .step-label {
            margin-top: 0.5rem;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #6c757d;
        }

        .progress-step.active .step-label {
            color: var(--color-gold);
        }

        .progress-step.completed .step-label {
            color: #198754;
        }

        .progress-line {
            flex: 1;
            height: 3px;
            background-color: #dee2e6;
            margin: 0 0.5rem;
            margin-bottom: 1.5rem;
        }

        .progress-line.completed {
            background-color: #198754;
        }

        @media (max-width: 576px) {
            .progress-step .step-icon {
                width: 36px;
                height: 36px;
                font-size: 0.85rem;
            }

            .progress-line {
                margin-bottom: 1rem;
            }
        }

        @stack('deferred-styles')
    </style>
    <script>
        window.addEventListener('load', function() {
            var d = document.getElementById('deferred-styles');
            if (d) {
                d.media = 'all';
            }
        });
    </script>

    @stack('styles')
    @stack('head')
</head>

<body class="d-flex flex-column min-vh-100">
    <!-- Skip to content (WCAG 2.4.1) -->
    <a class="visually-hidden-focusable position-absolute top-0 start-0 m-2 btn btn-primary" href="#mainContent">
        Skip to main content
    </a>

    <!-- Scroll Progress Bar -->
    <div class="scroll-progress" id="scrollProgress"></div>

    <!-- Navigation -->
    <header class="sticky-top">
        <nav class="navbar navbar-expand-lg navbar-dark bg-dark" id="siteNavbar">
            <div class="container">
                <a class="navbar-brand d-flex align-items-center" href="{{ route('website.home') }}">
                    @if (setting('logo'))
                        <img src="{{ setting_image_url(setting('logo')) }}" alt="{{ $siteName }}"
                            class="d-inline-block" width="80" height="80"
                            style="width: auto; height: 80px; object-fit: contain;">
                    @else
                        <span class="site-brand-text">{{ $siteName }}</span>
                    @endif
                </a>

                <button class="navbar-toggler" type="button" id="navToggler" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon">
                        <span></span><span></span><span></span>
                    </span>
                </button>

                <div class="navbar-collapse" id="navbarMain">
                    <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('website.home') ? 'active' : '' }}"
                                href="{{ route('website.home') }}">Home</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('website.rooms.*', 'website.booking') ? 'active' : '' }}"
                                href="{{ route('website.rooms.index') }}">Rooms & Suites</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('website.facilities') || request()->routeIs('website.dining') || request()->routeIs('website.meetings') || request()->routeIs('website.meeting-enquiry*') ? 'active' : '' }}"
                                href="{{ route('website.facilities') }}" id="facilitiesDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                Facilities
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="facilitiesDropdown">
                                <li>
                                    <a class="dropdown-item" href="{{ route('website.facilities') }}">
                                        <i class="fas fa-th-large me-2" style="color: #C8A165;"></i>All Facilities
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider">
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('website.dining') }}">
                                        <i class="fas fa-utensils me-2" style="color: #C8A165;"></i>On-site Restaurant
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('website.meetings') }}">
                                        <i class="fas fa-users me-2" style="color: #C8A165;"></i>Meeting & Event
                                        Spaces
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('website.offers') ? 'active' : '' }}"
                                href="{{ route('website.offers') }}">Offers</a>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('website.location') ? 'active' : '' }}"
                                href="#" id="ourHotelsDropdown" role="button" data-bs-toggle="dropdown"
                                aria-expanded="false">
                                Our Hotels
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="ourHotelsDropdown">
                                <li>
                                    <a class="dropdown-item" href="{{ route('website.location') }}">
                                        <i class="fas fa-building me-2" style="color: #C8A165;"></i>All Locations
                                    </a>
                                </li>
                                @foreach (['primary', 'secondary'] as $branch)
                                    @php
                                        $branchName = (string) setting("branch_{$branch}_name", '');
                                        $branchAddress = (string) setting("branch_{$branch}_address", '');
                                        $branchUrl = (string) setting("branch_{$branch}_url", '');
                                    @endphp
                                    @if ($branchName !== '')
                                        <li>
                                            <hr class="dropdown-divider">
                                        </li>
                                        <li>
                                            <a class="dropdown-item"
                                                href="{{ $branchUrl !== '' ? $branchUrl : route('website.location') }}"
                                                @if ($branchUrl !== '') target="_blank" rel="noopener noreferrer" @endif>
                                                <i class="fas fa-location-dot me-2" style="color: #28a745;"></i>{{ $branchName }}
                                                @if ($branchAddress !== '')
                                                    <small class="d-block ps-4"
                                                        style="color: rgba(255,255,255,0.5);">{{ $branchAddress }}</small>
                                                @endif
                                            </a>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        </li>
                        <li class="nav-item dropdown">
                            <a class="nav-link dropdown-toggle {{ request()->routeIs('website.about') || request()->routeIs('website.contact') ? 'active' : '' }}"
                                href="{{ route('website.about') }}" id="aboutDropdown" role="button"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                About
                            </a>
                            <ul class="dropdown-menu" aria-labelledby="aboutDropdown">
                                <li>
                                    <a class="dropdown-item" href="{{ route('website.about') }}">
                                        <i class="fas fa-info-circle me-2" style="color: #C8A165;"></i>About Us
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item" href="{{ route('website.contact') }}">
                                        <i class="fas fa-envelope me-2" style="color: #C8A165;"></i>Contact
                                    </a>
                                </li>
                            </ul>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('website.booking.login') ? 'active' : '' }}"
                                href="{{ route('website.booking.login') }}">
                                <span><i class="fas fa-search me-1 small"></i>My Booking</span>
                            </a>
                        </li>
                    </ul>

                    {{-- Desktop CTA --}}
                    <div class="d-flex align-items-center gap-2 desktop-cta">
                        @guest
                            <a href="{{ route('login') }}" class="btn btn-nav-auth btn-nav-outline">
                                Sign In
                            </a>
                            <a href="{{ route('register') }}" class="btn btn-nav-auth btn-nav-gold">
                                Register
                            </a>
                            <a href="{{ route('website.book') }}"
                                class="btn btn-nav-auth btn-nav-gold btn-nav-book ms-1">
                                <i class="fas fa-calendar-check me-1"></i>Book Now
                            </a>
                        @else
                            <a href="{{ route('home') }}" class="btn btn-nav-auth btn-nav-gold">
                                <i class="fas fa-dashboard me-1"></i>Dashboard
                            </a>
                        @endguest
                    </div>

                    {{-- Mobile Auth Links (inside collapse) --}}
                    @guest
                        <div class="mobile-auth-links d-lg-none">
                            <div class="nav-mobile-auth">
                                <span class="mobile-auth-label">Account</span>
                                <a href="{{ route('login') }}" class="btn btn-mobile-signin">
                                    <i class="fas fa-sign-in-alt"></i>
                                    <span>Sign In</span>
                                </a>
                                <a href="{{ route('register') }}" class="btn btn-mobile-register">
                                    <i class="fas fa-user-plus"></i>
                                    <span>Create Account</span>
                                </a>
                                <a href="{{ route('website.book') }}" class="btn btn-mobile-book">
                                    <i class="fas fa-calendar-check"></i>
                                    <span>Book Now</span>
                                </a>
                            </div>

                            {{-- Mobile Contact Info --}}
                            <div class="mobile-contact-info">
                                @if ($sitePhone !== '')
                                    <div class="mobile-contact-item">
                                        <i class="fas fa-phone"></i>
                                        <a href="tel:{{ preg_replace('/[^+0-9]/', '', $sitePhone) }}">{{ $sitePhone }}</a>
                                    </div>
                                @endif
                                @if ($siteEmail !== '')
                                    <div class="mobile-contact-item">
                                        <i class="fas fa-envelope"></i>
                                        <a href="mailto:{{ $siteEmail }}">{{ $siteEmail }}</a>
                                    </div>
                                @endif
                            </div>

                            {{-- Mobile Social Links --}}
                            <div class="mobile-social-links">
                                @foreach (['social_facebook' => 'Facebook', 'social_instagram' => 'Instagram', 'social_x' => 'X'] as $socialKey => $socialLabel)
                                    @if (setting($socialKey))
                                        <a href="{{ setting($socialKey) }}" aria-label="{{ $socialLabel }}"><i
                                                class="fab {{ $socialKey === 'social_facebook' ? 'fa-facebook-f' : ($socialKey === 'social_instagram' ? 'fa-instagram' : 'fa-x-twitter') }}"></i></a>
                                    @endif
                                @endforeach
                            </div>
                        </div>
                    @else
                        <div class="mobile-auth-links d-lg-none">
                            <div class="nav-mobile-auth">
                                <span class="mobile-auth-label">Quick Access</span>
                                <a href="{{ route('home') }}" class="btn btn-mobile-book">
                                    <i class="fas fa-gauge-high"></i>
                                    <span>Dashboard</span>
                                </a>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button type="submit" class="btn btn-mobile-signin w-100">
                                        <i class="fas fa-sign-out-alt"></i>
                                        <span>Sign Out</span>
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endguest
                </div>
            </div>
        </nav>
    </header>

    <!-- Main Content -->
    <main class="flex-grow-1" id="mainContent" tabindex="-1">
        @if (!empty(trim($__env->yieldContent('page-content'))))
            @yield('page-content')
        @else
            @yield('content')
        @endif
    </main>

    <!-- Footer -->
    <footer class="bg-dark text-white pt-5 pb-4">
        <div class="container">
            <div class="row g-4">
                <div class="col-lg-4">
                    @if (setting('logo'))
                        <img src="{{ setting_image_url(setting('logo')) }}" alt="{{ $siteName }}"
                            class="footer-logo" width="140" height="70">
                    @else
                        <span class="footer-logo site-brand-text">{{ $siteName }}</span>
                    @endif
                    @php $footerDescription = (string) setting('footer_description', ''); @endphp
                    @if ($footerDescription !== '')
                        <p class="text-muted-footer">{{ $footerDescription }}</p>
                    @endif
                    <div class="mt-4">
                        @foreach (['social_facebook' => ['Facebook', 'fa-facebook-f'], 'social_x' => ['X', 'fa-x'], 'social_instagram' => ['Instagram', 'fa-instagram']] as $socialKey => $social)
                            @if (setting($socialKey))
                                <a href="{{ setting($socialKey) }}" class="text-white me-3"
                                    aria-label="{{ $social[0] }}"><i class="fab {{ $social[1] }}"></i></a>
                            @endif
                        @endforeach
                        @if (setting('google_business_profile_url'))
                            <a href="{{ setting('google_business_profile_url') }}" class="text-white me-3"
                                aria-label="Google Business Profile"><i class="fab fa-google"></i></a>
                        @endif
                    </div>
                </div>

                <div class="col-lg-2 col-md-4">
                    <h4 class="h5 mb-4">Quick Links</h4>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="{{ route('website.home') }}"
                                class="text-muted-footer text-decoration-none">Home</a></li>
                        <li class="mb-2"> <a href="{{ route('website.rooms.index') }}"
                                class="text-muted-footer text-decoration-none">Rooms</a></li>
                        <li class="mb-2"><a href="{{ route('website.facilities') }}"
                                class="text-muted-footer text-decoration-none">Facilities</a></li>
                        <li class="mb-2"><a href="{{ route('website.meetings') }}"
                                class="text-muted-footer text-decoration-none">Meetings & Events</a></li>
                        <li class="mb-2">
                            <a href="{{ route('website.location') }}"
                                class="text-muted-footer text-decoration-none">Our Hotels</a>
                            @php $hasBranches = setting('branch_primary_name') || setting('branch_secondary_name'); @endphp
                            @if ($hasBranches)
                                <ul class="list-unstyled ps-3 mt-1" style="font-size: 0.85rem;">
                                    @foreach (['primary', 'secondary'] as $branch)
                                        @if (setting("branch_{$branch}_name"))
                                            <li class="mb-1">
                                                <a href="{{ setting("branch_{$branch}_url") ?: route('website.location') }}"
                                                    class="text-muted-footer text-decoration-none"
                                                    @if (setting("branch_{$branch}_url")) target="_blank" rel="noopener noreferrer" @endif>
                                                    <i class="fas fa-location-dot me-1 small text-success"></i>{{ setting("branch_{$branch}_name") }}
                                                </a>
                                            </li>
                                        @endif
                                    @endforeach
                                </ul>
                            @endif
                        </li>
                        <li class="mb-2"><a href="{{ route('website.about') }}"
                                class="text-muted-footer text-decoration-none">About Us</a></li>
                        <li class="mb-2"><a href="{{ route('website.booking.login') }}"
                                class="text-muted-footer text-decoration-none">Manage Booking</a></li>
                        <li class="mb-2"><a href="{{ route('website.testimonials') }}"
                                class="text-muted-footer text-decoration-none">Leave a Review</a></li>
                    </ul>
                </div>

                <div class="col-lg-3 col-md-4">
                    <h4 class="h5 mb-4">Contact Info</h4>
                    <ul class="list-unstyled text-muted-footer">
                        @if ($siteAddress !== '')
                            <li class="mb-2"><i class="fas fa-map-marker-alt me-2 text-primary"></i> {{ $siteAddress }}</li>
                        @endif
                        @foreach (['primary' => $sitePhone, 'secondary' => (string) setting('phone_2', '')] as $phoneLabel => $phoneNumber)
                            @if ($phoneNumber !== '')
                                <li class="mb-2"><i class="fas fa-phone me-2 text-primary"></i>
                                    <a href="tel:{{ preg_replace('/[^+0-9]/', '', $phoneNumber) }}"
                                        class="text-muted-footer text-decoration-none">{{ $phoneNumber }}</a>
                                </li>
                            @endif
                        @endforeach
                        @foreach (['primary' => $siteEmail, 'secondary' => (string) setting('email_2', '')] as $emailLabel => $emailAddress)
                            @if ($emailAddress !== '')
                                <li class="mb-2"><a href="mailto:{{ $emailAddress }}"
                                        class="text-muted-footer text-decoration-none">
                                        <i class="fas fa-envelope me-2 text-primary"></i> {{ $emailAddress }}
                                    </a></li>
                            @endif
                        @endforeach
                    </ul>
                </div>

                <div class="col-lg-3 col-md-4">
                    <h4 class="h5 mb-4">Newsletter</h4>
                    <p class="text-muted-footer">Subscribe for special offers and updates</p>
                    <form id="newsletterForm" class="mb-3">
                        <div class="mb-2">
                            <input type="text" id="newsletterName"
                                class="form-control bg-secondary border-0 text-white"
                                placeholder="Your Name (optional)">
                        </div>
                        <div class="input-group">
                            <input type="email" id="newsletterEmail"
                                class="form-control bg-secondary border-0 text-white" placeholder="Your Email"
                                required>
                            <button class="btn btn-primary" type="submit" id="newsletterBtn">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                        </div>
                        <div id="newsletterFeedback" class="mt-2" style="display: none;"></div>
                    </form>
                </div>
            </div>

            <hr class="my-4 bg-secondary">

            <div class="row align-items-center">
                <div class="col-md-6 text-center text-md-start">
                    <p class="mb-0 text-muted-footer">
                        &copy; {{ now()->year }} {{ setting('copyright_text', $siteName) }}. All rights reserved.
                        @if (setting_enabled('powered_by_enabled'))
                            <span class="d-block mt-1">Powered by INNCORE</span>
                        @endif
                    </p>
                </div>
                <div class="col-md-6 text-center text-md-end">
                    <a href="{{ route('policies.privacy') }}" class="text-muted-footer text-decoration-none me-3">Privacy Policy</a>
                    <a href="{{ route('policies.terms') }}" class="text-muted-footer text-decoration-none">Terms of Service</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Newsletter Popup Modal Trigger (hidden) -->
    <button type="button" id="newsletterPopupTrigger" data-bs-toggle="modal" data-bs-target="#newsletterPopup"
        style="display:none;"></button>

    <!-- Newsletter Popup Modal -->
    <div class="modal fade" id="newsletterPopup" tabindex="-1" aria-labelledby="newsletterPopupLabel"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg overflow-hidden">
                <div class="position-relative">
                    {{-- Background Image/Gradient --}}
                    <div style="background: linear-gradient(135deg, var(--color-gold) 0%, #81817f 100%); padding: 2rem;"
                        class="text-white text-center">
                        <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3"
                            data-bs-dismiss="modal" aria-label="Close"></button>
                        <i class="fas fa-envelope-open-text fa-3x mb-3 opacity-75"></i>
                        <h4 class="fw-bold mb-1" id="newsletterPopupLabel">Stay in Touch</h4>
                        <p class="mb-0 opacity-75">Become a member for exclusive offers and latest news.</p>
                    </div>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted text-center mb-4">Subscribe to our newsletter and be the first to know about
                        special deals, new amenities, and exciting events at {{ $siteName }}.</p>
                    <form id="newsletterPopupForm">
                        <div class="mb-3">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light border-end-0"><i
                                        class="fas fa-user text-muted"></i></span>
                                <input type="text" id="newsletterPopupName"
                                    class="form-control border-start-0 bg-light" placeholder="Your Name (optional)">
                            </div>
                        </div>
                        <div class="mb-3">
                            <div class="input-group input-group-lg">
                                <span class="input-group-text bg-light border-end-0"><i
                                        class="fas fa-envelope text-muted"></i></span>
                                <input type="email" id="newsletterPopupEmail"
                                    class="form-control border-start-0 bg-light" placeholder="Enter your email"
                                    required>
                            </div>
                        </div>
                        <button type="submit" id="newsletterPopupBtn" class="btn btn-primary btn-lg w-100">
                            <i class="fas fa-paper-plane me-2"></i>Subscribe Now
                        </button>
                        <div id="newsletterPopupFeedback" class="mt-3 text-center" style="display: none;"></div>
                    </form>
                    <p class="text-muted small text-center mt-3 mb-0">
                        <i class="fas fa-lock me-1"></i>We respect your privacy. Unsubscribe anytime.
                    </p>
                </div>
                <div class="modal-footer border-0 bg-light py-2 justify-content-center">
                    <button type="button" class="btn btn-link text-muted small" id="newsletterPopupDismiss">
                        Don't show this again
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- JavaScript -->
    @vite(['resources/js/app.js'])
    @stack('scripts')

    <script>
        // === Run immediately (not dependent on DOM ready) ===

        // Newsletter show on intent (scroll depth 40%) instead of auto-popping
        (function() {
            var trigger = document.getElementById('newsletterPopupTrigger');
            if (!trigger) return;
            var isDismissed = localStorage.getItem('newsletter_popup_dismissed') === 'true';
            if (isDismissed) return;
            var lastShown = localStorage.getItem('newsletter_popup_last_shown');
            var now = Date.now();
            var oneDay = 24 * 60 * 60 * 1000;
            if (lastShown) {
                var lastTime = parseInt(lastShown, 10);
                if (!isNaN(lastTime) && (now - lastTime) < oneDay) return;
            }
            var shown = false;

            function maybeShowPopup() {
                if (shown) return;
                if ((Date.now() - now) < 10000) return;
                var doc = document.documentElement;
                var scrolled = window.scrollY || doc.scrollTop;
                var total = doc.scrollHeight - window.innerHeight;
                if (total > 0 && (scrolled / total) < 0.4) return;
                shown = true;
                trigger.click();
                localStorage.setItem('newsletter_popup_last_shown', Date.now().toString());
            }

            window.addEventListener('scroll', maybeShowPopup, { passive: true });
            setTimeout(maybeShowPopup, 60000);
        })();

        // Sticky bar hide on scroll down
        (function() {
            var bar = document.querySelector('.mobile-sticky-bar');
            if (!bar) return;
            var lastScroll = 0;
            window.addEventListener('scroll', function() {
                var current = window.scrollY;
                bar.style.transform = current > lastScroll && current > 300 ? 'translateY(100%)' :
                    'translateY(0)';
                lastScroll = current;
            }, {
                passive: true
            });
        })();

        // === Run after DOM ready ===
        document.addEventListener('DOMContentLoaded', function() {
            // Mobile nav toggle
            var toggler = document.getElementById('navToggler');
            var collapse = document.getElementById('navbarMain');

            if (toggler && collapse) {
                toggler.addEventListener('click', function() {
                    var isOpen = collapse.classList.toggle('show');
                    toggler.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
                });

                collapse.addEventListener('click', function(e) {
                    if (e.target.tagName === 'A' && !e.target.closest('.dropdown-toggle')) {
                        collapse.classList.remove('show');
                        toggler.setAttribute('aria-expanded', 'false');
                    }
                });

                document.addEventListener('keydown', function(e) {
                    if (e.key === 'Escape' && collapse.classList.contains('show')) {
                        collapse.classList.remove('show');
                        toggler.setAttribute('aria-expanded', 'false');
                    }
                });

                window.addEventListener('resize', function() {
                    if (window.innerWidth >= 992 && collapse.classList.contains('show')) {
                        collapse.classList.remove('show');
                        toggler.setAttribute('aria-expanded', 'false');
                    }
                }, {
                    passive: true
                });
            }

            // Scroll progress bar + navbar shrink
            var progressBar = document.getElementById('scrollProgress');
            var navbar = document.getElementById('siteNavbar');

            if (progressBar && navbar) {
                window.addEventListener('scroll', function() {
                    if (window.scrollY > 80) {
                        navbar.classList.add('navbar-shrink');
                    } else {
                        navbar.classList.remove('navbar-shrink');
                    }
                    var scrollTop = window.scrollY;
                    var docHeight = document.documentElement.scrollHeight - window.innerHeight;
                    progressBar.style.width = (docHeight > 0 ? (scrollTop / docHeight) * 100 : 0) + '%';
                }, {
                    passive: true
                });
            }

            // Newsletter forms (footer + popup)
            async function handleNewsletterSubmit(email, feedbackEl, btnEl, inputEl, nameInput) {
                btnEl.disabled = true;
                var originalBtnHtml = btnEl.innerHTML;
                btnEl.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                var name = nameInput ? nameInput.value.trim() : '';
                try {
                    var response = await fetch('{{ route('website.newsletter.subscribe') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            name: name,
                            email: email
                        })
                    });
                    var data = await response.json();
                    feedbackEl.style.display = 'block';
                    feedbackEl.className = 'mt-2 small ' + (data.success ? 'text-success' : 'text-warning');
                    feedbackEl.innerHTML = '<i class="fas fa-' + (data.success ? 'check-circle' :
                        'info-circle') + ' me-1"></i>' + data.message;
                    if (data.success) {
                        inputEl.value = '';
                        localStorage.setItem('newsletter_subscribed', 'true');
                        if (btnEl.id === 'newsletterPopupBtn') {
                            setTimeout(function() {
                                var modal = bootstrap.Modal.getInstance(document.getElementById(
                                    'newsletterPopup'));
                                if (modal) modal.hide();
                            }, 2000);
                        }
                    }
                    setTimeout(function() {
                        feedbackEl.style.display = 'none';
                    }, 5000);
                } catch (error) {
                    feedbackEl.style.display = 'block';
                    feedbackEl.className = 'mt-2 small text-danger';
                    feedbackEl.innerHTML =
                        '<i class="fas fa-exclamation-circle me-1"></i>An error occurred. Please try again.';
                } finally {
                    btnEl.disabled = false;
                    btnEl.innerHTML = originalBtnHtml;
                }
            }

            // Footer form
            var form = document.getElementById('newsletterForm');
            var emailInput = document.getElementById('newsletterEmail');
            var submitBtn = document.getElementById('newsletterBtn');
            var feedback = document.getElementById('newsletterFeedback');
            var nameInput = document.getElementById('newsletterName');

            if (form) {
                form.addEventListener('submit', function(e) {
                    e.preventDefault();
                    var email = emailInput.value.trim();
                    if (email) handleNewsletterSubmit(email, feedback, submitBtn, emailInput, nameInput);
                });
            }

            // Popup form
            var popupForm = document.getElementById('newsletterPopupForm');
            var popupNameInput = document.getElementById('newsletterPopupName');
            var popupEmailInput = document.getElementById('newsletterPopupEmail');
            var popupSubmitBtn = document.getElementById('newsletterPopupBtn');
            var popupFeedback = document.getElementById('newsletterPopupFeedback');

            if (popupForm) {
                popupForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    var email = popupEmailInput.value.trim();
                    if (email) handleNewsletterSubmit(email, popupFeedback, popupSubmitBtn, popupEmailInput,
                        popupNameInput);
                });
            }

            // "Don't show again" button
            var popupDismissBtn = document.getElementById('newsletterPopupDismiss');
            if (popupDismissBtn) {
                popupDismissBtn.addEventListener('click', function() {
                    localStorage.setItem('newsletter_popup_dismissed', 'true');
                    var modal = bootstrap.Modal.getInstance(document.getElementById('newsletterPopup'));
                    if (modal) modal.hide();
                });
            }
        });
    </script>

    {{-- Mobile Sticky Booking Bar --}}
    <div class="mobile-sticky-bar d-lg-none">
        <a href="{{ route('website.book', [], false) }}?check_in={{ date('Y-m-d') }}&check_out={{ date('Y-m-d', strtotime('+1 day')) }}&adults=1&children=0" class="btn btn-book-sticky">
            <i class="fas fa-calendar-check me-2"></i> Book Now
        </a>
        @if ($sitePhone !== '')
            <a href="tel:{{ preg_replace('/[^+0-9]/', '', $sitePhone) }}" class="btn btn-call-sticky">
                <i class="fas fa-phone me-2"></i> Call
            </a>
        @endif
    </div>

    @include('website::layouts.partials.schema-hotel')
    @php
        $tawkProperty = trim((string) config('services.tawk.property_id'));
        $tawkWidget = trim((string) config('services.tawk.widget_id'));
        $tawkPath = $tawkProperty;
        if ($tawkPath !== '' && $tawkWidget !== '' && ! str_contains($tawkPath, '/')) {
            $tawkPath .= '/'.$tawkWidget;
        }
    @endphp
    @if ($tawkPath !== '')
        <!--Start of Tawk.to Script-->
        <script type="text/javascript">
            var Tawk_API = Tawk_API || {};
            Tawk_API.customStyle = {
                visibility: {
                    desktop: { position: 'br', xOffset: 20, yOffset: 90, zIndex: 2147482999 },
                    mobile: { position: 'br', xOffset: 10, yOffset: 80, zIndex: 2147482999 }
                }
            };
            Tawk_LoadStart = new Date();
            (function() {
                var s1 = document.createElement("script"),
                    s0 = document.getElementsByTagName("script")[0];
                s1.async = true;
                s1.src = 'https://embed.tawk.to/{{ $tawkPath }}';
                s1.charset = 'UTF-8';
                s1.setAttribute('crossorigin', '*');
                s0.parentNode.insertBefore(s1, s0);
            })();
        </script>
        <!--End of Tawk.to Script-->
    @endif
</body>

</html>
