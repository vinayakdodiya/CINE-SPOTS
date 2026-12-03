-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 01, 2026 at 06:09 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `mca_2026`
--

-- --------------------------------------------------------

--
-- Table structure for table `about_highlights`
--

CREATE TABLE `about_highlights` (
  `id` int(10) UNSIGNED NOT NULL,
  `highlight_type` enum('stat','feature') NOT NULL,
  `title` varchar(100) NOT NULL,
  `subtitle` varchar(255) NOT NULL,
  `icon_class` varchar(100) DEFAULT NULL,
  `color_class` varchar(60) NOT NULL DEFAULT 'text-primary',
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `about_highlights`
--

INSERT INTO `about_highlights` (`id`, `highlight_type`, `title`, `subtitle`, `icon_class`, `color_class`, `display_order`, `status`) VALUES
(1, 'stat', '50K+', 'Happy customers', NULL, 'text-primary', 1, 'active'),
(2, 'stat', '2,000+', 'Products delivered', NULL, 'text-success', 2, 'active'),
(3, 'stat', '4.8/5', 'Average rating', NULL, 'text-warning', 3, 'active'),
(4, 'stat', '24/7', 'Order tracking', NULL, 'text-danger', 4, 'active'),
(5, 'feature', 'Quick Dispatch', 'Orders leave our warehouse within 24 hours.', 'fa-solid fa-truck-fast', 'text-primary', 1, 'active'),
(6, 'feature', 'Quality Checked', 'Every item is inspected before it ships.', 'fa-solid fa-shield-halved', 'text-success', 2, 'active'),
(7, 'feature', '7-Day Returns', 'Not happy? Send it back with no questions asked.', 'fa-solid fa-rotate-left', 'text-warning', 3, 'active'),
(8, 'feature', 'Real People', 'Our support team answers within a few hours.', 'fa-solid fa-headset', 'text-danger', 4, 'active');

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) DEFAULT NULL,
  `label` varchar(30) NOT NULL COMMENT 'Home, Office, Other',
  `line1` varchar(180) NOT NULL,
  `line2` varchar(180) DEFAULT NULL,
  `city` varchar(80) NOT NULL,
  `state` varchar(80) NOT NULL,
  `pin` varchar(10) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `bank_offers`
--

CREATE TABLE `bank_offers` (
  `id` int(10) UNSIGNED NOT NULL,
  `title` varchar(120) NOT NULL,
  `description` varchar(255) NOT NULL,
  `icon_class` varchar(100) NOT NULL DEFAULT 'fa-solid fa-credit-card',
  `color_class` varchar(60) NOT NULL DEFAULT 'text-primary',
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `bank_offers`
--

INSERT INTO `bank_offers` (`id`, `title`, `description`, `icon_class`, `color_class`, `display_order`, `status`, `created_at`) VALUES
(1, '10% Instant Discount', 'On HDFC Bank credit cards. Maximum saving ₹1,000.', 'fa-solid fa-credit-card', 'text-primary', 1, 'active', '2026-12-01 10:28:12'),
(2, 'UPI Cashback', 'Get up to ₹200 cashback on your first UPI payment.', 'fa-solid fa-mobile-screen-button', 'text-success', 2, 'active', '2026-12-01 10:28:12'),
(3, 'App-Only Extra 5%', 'Additional 5% off when you shop through the TrendCart app.', 'fa-solid fa-mobile', 'text-danger', 3, 'active', '2026-12-01 10:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `carts`
--

CREATE TABLE `carts` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `guest_token` varchar(100) DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `qty` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `icon_class` varchar(100) NOT NULL DEFAULT 'fa-box',
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `coupons`
--

CREATE TABLE `coupons` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `code` varchar(50) NOT NULL,
  `title` varchar(150) NOT NULL,
  `type` varchar(20) NOT NULL COMMENT 'percentage, fixed',
  `value` decimal(10,2) NOT NULL DEFAULT 0.00,
  `min_order_paise` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `usage_limit` int(10) UNSIGNED DEFAULT NULL,
  `used_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `coupons`
--

INSERT INTO `coupons` (`id`, `code`, `title`, `type`, `value`, `min_order_paise`, `starts_at`, `ends_at`, `usage_limit`, `used_count`, `status`, `created_at`, `updated_at`) VALUES
(1, 'LAPTOP500', 'Flat ₹500 Off Laptops', 'fixed', 500.00, 1500000, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 250, 42, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(2, 'FREESHIP', 'Free Delivery on orders above ₹499', 'fixed', 49.00, 49900, '2026-01-01 00:00:00', '2026-12-31 23:59:59', 1000, 310, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `faqs`
--

CREATE TABLE `faqs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `topic` varchar(100) NOT NULL COMMENT 'Orders, Returns, Payment, Products',
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `faqs`
--

INSERT INTO `faqs` (`id`, `topic`, `question`, `answer`, `display_order`, `status`, `created_at`, `updated_at`) VALUES
(1, 'Orders', 'How long does delivery take?', 'Orders to metro cities usually arrive in 2–3 working days. Other locations take 4–6 working days. You will see an estimated date at checkout and receive a tracking link by email once your parcel is dispatched.', 1, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(2, 'Orders', 'What are the delivery charges?', 'Delivery is free on all orders above ₹999. For smaller orders we charge a flat ₹49. The final amount is shown before you place the order.', 3, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(3, 'Orders', 'Can I change my delivery address after ordering?', 'Yes, if the parcel has not been dispatched yet. Contact our support team with your order number within 12 hours of placing the order and we will update it.', 4, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(4, 'Orders', 'Do you deliver outside India?', 'At the moment we deliver across India only. International shipping is on our roadmap — write to us at support@trendcart.in and we\'ll let you know when it launches.', 5, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(5, 'Returns', 'How do I return an item?', 'Open My Orders, choose the item and click Request Return. We will schedule a free pickup from your address within 2 working days.', 2, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(6, 'Returns', 'When will I get my refund?', 'Refunds are processed within 3–5 business days after the returned item passes quality inspection.', 3, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(7, 'Payments', 'Is online payment safe on TrendCart?', 'Yes. All online transactions are encrypted using 256-bit SSL security and processed via trusted payment gateways.', 2, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(8, 'Payments', 'How do I apply a coupon code?', 'Enter your coupon code in the \"Have a coupon?\" box on the Shopping Cart page and click Apply before proceeding to checkout.', 3, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(9, 'Account', 'How do I update my profile or address?', 'Sign in and go to My Account. Use Edit Profile to update your personal details or Address Book to manage saved addresses.', 2, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12'),
(10, 'Products', 'Do products come with a warranty?', 'Yes, all electronics carry a standard manufacturer warranty. Warranty details are listed on each product page.', 2, 'active', '2026-12-01 10:28:12', '2026-12-01 10:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

CREATE TABLE `inquiries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `subject` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'open' COMMENT 'open, closed',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_number` varchar(30) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `coupon_code` varchar(50) DEFAULT NULL,
  `subtotal_paise` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `discount_paise` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `shipping_paise` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `tax_paise` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `total_paise` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `payment_method` varchar(30) NOT NULL COMMENT 'upi, card, netbanking, wallet, cod',
  `payment_status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending, paid, failed, refunded',
  `address_text` text NOT NULL,
  `status` varchar(30) NOT NULL DEFAULT 'pending' COMMENT 'pending, processing, shipped, delivered, cancelled, returned',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name_snapshot` varchar(150) NOT NULL,
  `qty` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `price_paise` int(10) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `pages`
--

CREATE TABLE `pages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `page_key` varchar(60) NOT NULL COMMENT 'home, about, contact, faq, offers, shop',
  `page_name` varchar(120) NOT NULL COMMENT 'Home, About, Contact',
  `title` varchar(180) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `cta_label` varchar(80) DEFAULT NULL,
  `cta_url` varchar(255) DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Editable hero/intro content for every guest page';

--
-- Dumping data for table `pages`
--

INSERT INTO `pages` (`id`, `page_key`, `page_name`, `title`, `subtitle`, `body`, `cta_label`, `cta_url`, `status`, `created_at`, `updated_at`) VALUES
(1, 'home', 'Home', 'Everyday picks. Exceptional prices.', 'Smart gadgets, easy fashion and home essentials — handpicked so you spend less time searching and less money checking out.', 'NEW SEASON · FRESH FINDS\nCoupon WELCOME10 — 10% off your first order\n4.8/5 from 12,000+ shoppers · Free delivery over ₹999', 'Shop all products', 'product.php', 'active', '2026-12-01 10:23:44', '2026-12-01 10:23:44'),
(2, 'about', 'About Us', 'About TrendCart', 'We started with one simple belief: shopping online should be easy, fair and enjoyable. Today, thousands of customers across India trust us for the things they love.', 'SINCE 2021 — trusted by thousands of shoppers across India.', 'Start Shopping', 'product.php', 'active', '2026-12-01 10:23:44', '2026-12-01 10:23:44'),
(3, 'contact', 'Contact Us', 'We\'re Here to Help', 'Questions about an order, a product or a return? Send us a message and our support team will get back to you within 24 hours.', 'SUPPORT — Questions about an order, a product or a return? Send us a message.', 'Visit Help Centre', 'faq.php', 'active', '2026-12-01 10:23:44', '2026-12-01 10:23:44'),
(4, 'faq', 'FAQs', 'Frequently Asked Questions', 'Everything you need to know about ordering, delivery, returns and your account. Can\'t find an answer? Our team is one message away.', 'HELP CENTRE — Orders & Delivery, Returns & Refunds, Payments, Account, Products.', 'Contact Us', 'contact.php', 'active', '2026-12-01 10:23:44', '2026-12-01 10:23:44'),
(5, 'offers', 'Offers & Deals', 'Offers & Deals', 'Good prices get better. Pick a coupon, shop the deal and enjoy free delivery on orders above ₹999.', 'SAVE MORE — Pick a coupon, shop the deal and enjoy free delivery on orders above ₹999.', 'Shop All Products', 'product.php', 'active', '2026-12-01 10:23:44', '2026-12-01 10:23:44'),
(6, 'shop', 'Shop', 'Shop All Products', 'Browse gadgets, fashion, books and gifts — all with clear prices and easy returns.', 'SHOP — Showing 1–8 of 8 products. Sort by popularity, price, newest arrivals or customer rating.', '', '', 'active', '2026-12-01 10:23:44', '2026-12-01 10:23:44');

-- --------------------------------------------------------

--
-- Table structure for table `page_sections`
--

CREATE TABLE `page_sections` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `page_id` bigint(20) UNSIGNED NOT NULL,
  `section_key` varchar(80) NOT NULL COMMENT 'trust, story, team, contact_info, hours',
  `heading` varchar(180) DEFAULT NULL,
  `body` text DEFAULT NULL,
  `icon_class` varchar(100) DEFAULT NULL,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Repeatable content blocks such as About stats and Contact details';

--
-- Dumping data for table `page_sections`
--

INSERT INTO `page_sections` (`id`, `page_id`, `section_key`, `heading`, `body`, `icon_class`, `display_order`, `status`, `created_at`, `updated_at`) VALUES
(43, 1, 'hero_badge', 'NEW SEASON · FRESH FINDS', 'Handpicked new arrivals for the season.', 'fa-solid fa-wand-magic-sparkles', 1, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(44, 1, 'hero_coupon', 'WELCOME10', '10% off your first order · NEW', 'fa-solid fa-ticket', 2, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(45, 1, 'hero_featured_product', 'Pulse Wireless Headphones', 'FEATURED PICK\n₹2,499 / ₹4,299\n-42% · 4.9 rating', 'fa-solid fa-headphones', 3, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(46, 1, 'trust_delivery', 'Fast Delivery', 'Dispatched within 24 hours', 'fa-solid fa-truck-fast', 4, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(47, 1, 'trust_returns', 'Easy Returns', '7-day hassle-free returns', 'fa-solid fa-rotate-left', 5, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(48, 1, 'trust_payments', 'Secure Payments', '100% safe checkout', 'fa-solid fa-shield-halved', 6, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(49, 1, 'trust_support', 'Help When You Need', 'Support 6 days a week', 'fa-solid fa-headset', 7, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(50, 1, 'categories', 'Shop by Category', 'Find exactly what you\'re looking for.\nElectronics · Fashion · Gaming · Books · Home & Living · Sports', 'fa-solid fa-layer-group', 8, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(51, 1, 'bestsellers', 'Bestsellers This Week', 'The picks our customers keep coming back for.\nPulse Wireless Headphones · Nova Smartwatch 2 · Zenith 14 Laptop · ProPlay Wireless Controller', 'fa-solid fa-star', 9, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(52, 1, 'promo_banner', 'Flat ₹500 off on your first laptop', 'TODAY ONLY\nUse code LAPTOP500 at checkout. Offer valid while stocks last.', 'fa-solid fa-fire', 10, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(53, 1, 'testimonials', 'Loved by 50,000+ Shoppers', 'Real words from our customers.\nRiya S.: Ordered on Monday, delivered on Wednesday. The headphones sound great and the packaging was lovely.\nArjun K.: The smartwatch was exactly as described. Customer support answered my question within a few hours.\nMeera P.: Great prices and an easy return process. I\'ve recommended TrendCart to all my classmates.', 'fa-solid fa-quote-left', 11, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(54, 2, 'story', 'Our Story', 'TrendCart began in 2021 as a small shop in Ahmedabad with a handful of products and a lot of curiosity. We listened closely to what customers wanted — honest descriptions, fair prices and delivery that actually arrives on time.\n\nThat focus still guides us. We grow slowly, choose our products carefully and keep our promise: no surprises at checkout.', 'fa-solid fa-book-open', 1, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(55, 2, 'mission', 'Our Mission', 'To make good-quality products affordable for everyone, and to back every order with service we would want for ourselves. We believe a great shopping experience doesn\'t have to be complicated.\n\nFrom the first click to the day your parcel arrives, we\'re working to make it feel effortless.', 'fa-solid fa-bullseye', 2, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(56, 2, 'stats', 'By the Numbers', '50K+ Happy customers\n2,000+ Products delivered\n4.8/5 Average rating\n24/7 Order tracking', 'fa-solid fa-chart-bar', 3, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(57, 2, 'why_choose_us', 'Why Shop With Us', 'A few reasons customers keep coming back.\nQuick Dispatch · Orders leave our warehouse within 24 hours.\nQuality Checked · Every item is inspected before it ships.\n7-Day Returns · Not happy? Send it back with no questions asked.\nReal People · Our support team answers within a few hours.', 'fa-solid fa-shield-halved', 4, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(58, 2, 'team', 'Meet the Team', 'The people behind your orders.\nAarav Kapoor — Founder & CEO — Keeps the big picture in focus and the team smiling.\nRiya Sharma — Head of Customer Care — Makes sure every question gets a helpful answer.\nManav Joshi — Operations Lead — Gets your parcel packed, checked and on its way.', 'fa-solid fa-users', 5, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(59, 2, 'about_cta', 'Ready to find your next favourite?', 'Browse our collection and enjoy free delivery over ₹999.', 'fa-solid fa-cart-shopping', 6, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(60, 3, 'contact_form', 'Send Us a Message', 'Full Name · Email Address · Order Number (optional) · Phone Number (optional)\nWhat is this about?: My order / delivery, Return or refund, Product question, Payment issue, Something else\nMessage · Send Message\nWe usually reply within one business day, Monday to Saturday.', 'fa-solid fa-paper-plane', 1, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(61, 3, 'contact_details', 'Reach Us Directly', 'Visit Our Store — 204, MG Road, Near Law Garden, Ahmedabad, Gujarat 380006\nCall Us — 1800 123 4567 (toll free), +91 79 4000 2244\nEmail Us — support@trendcart.in, orders@trendcart.in\nStore Hours — Monday – Saturday: 10:00 AM – 7:00 PM, Sunday: Closed', 'fa-solid fa-location-dot', 2, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(62, 3, 'contact_social', 'Follow Us', 'Follow us for new arrivals and offers: Facebook · X · Instagram · YouTube', 'fa-solid fa-share-nodes', 3, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(63, 3, 'contact_faq_cta', 'Looking for a quick answer?', 'Browse our FAQs for answers about delivery, returns, payments and more. CTA: Visit Help Centre', 'fa-solid fa-circle-question', 4, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(64, 4, 'faq_orders', 'Orders & Delivery', 'How long does delivery take? — Orders to metro cities usually arrive in 2–3 working days. Other locations take 4–6 working days. You will see an estimated date at checkout and receive a tracking link by email once your parcel is dispatched.\nHow can I track my order? — Sign in and open My Orders to see live status. You can also use the tracking link in your dispatch email, or call us with your order number.\nWhat are the delivery charges? — Delivery is free on all orders above ₹999. For smaller orders we charge a flat ₹49. The final amount is shown before you place the order.\nCan I change my delivery address after ordering? — Yes, if the parcel has not been dispatched yet. Contact our support team with your order number within 12 hours of placing the order and we will update it.\nDo you deliver outside India? — At the moment we deliver across India only. International shipping is on our roadmap — write to us at support@trendcart.in and we\'ll let you know when it launches.', 'fa-solid fa-truck', 1, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(65, 4, 'faq_returns', 'Returns & Refunds', 'What is your return policy? — You can return most items within 7 days of delivery, as long as they are unused, undamaged and in their original packaging with all accessories included.\nHow do I return a product? — Raise a request from My Orders, or email us with your order number. We arrange a free pickup from your address within 2 working days.\nWhen will I receive my refund? — Refunds are started after the returned item passes our quality check, usually within 5 working days of pickup. Money reaches your original payment method in 3–5 additional working days.\nWhat if I receive a damaged or wrong item? — Email photos of the product and the packaging within 48 hours of delivery. We will send a replacement at no cost, or arrange a free return and full refund.\nCan I return items bought on sale? — Yes, sale items can be returned within the same 7-day window. Only final-clearance products and personal-care items marked \"non-returnable\" are excluded.', 'fa-solid fa-rotate-left', 2, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(66, 4, 'faq_payments', 'Payments & Pricing', 'Which payment methods do you accept? — UPI, all major credit and debit cards, net banking, popular wallets and Cash on Delivery. Every online payment goes through our encrypted payment gateway.\nIs Cash on Delivery available? — Yes, on orders below ₹10,000. A ₹20 handling fee is added at checkout. Please keep the exact amount ready when our delivery partner arrives.\nHow do I use a coupon code? — Enter the code in the coupon box on the checkout page and click Apply. For example, WELCOME10 gives new customers 10% off. One coupon can be used per order.\nAre the displayed prices inclusive of tax? — Yes. All prices include GST. Delivery charges, if any, are shown separately before you confirm the order — there are no hidden charges.\nCan I cancel my order? — You can cancel for free until your order is dispatched. Contact support with your order number, and we will cancel it and start the refund right away.', 'fa-solid fa-credit-card', 3, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(67, 4, 'faq_account', 'Account & Security', 'Do I need an account to shop? — No, you can check out as a guest. An account lets you track orders, save items to your wishlist and checkout faster next time.\nI forgot my password. What should I do? — On the sign-in page, click \"Forgot password?\", enter your registered email and we will send you a reset link.\nHow do I change my email address or phone number? — Sign in and update your details under Account Settings. If you no longer have access to your old email, contact support with proof of identity and we will help you.\nIs my payment information safe? — Yes. Card details are handled by our PCI-compliant payment gateway and encrypted in transit. We never store your full card number or CVV on our servers.\nHow do I unsubscribe from the newsletter? — Every newsletter email includes an Unsubscribe link at the bottom. One click removes your address from the list immediately.', 'fa-solid fa-user-lock', 4, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(68, 4, 'faq_products', 'Products & Stock', 'Are your products genuine? — Yes. We source from authorised distributors and brand partners, and every item is quality checked before it leaves our warehouse.\nWhat happens if a product is out of stock? — Email us with the product name and we will tell you the expected restock date, usually 5–7 working days. We can also suggest a similar alternative.\nDo the product photos match the real item? — Our photos show the actual product. Colours may look slightly different on screen because of display settings, but the description lists the exact shade and model.\nDo you offer gift wrapping? — Yes. Select gift wrapping at checkout for ₹99 and add a free message card. Prices are hidden on the packing slip for all gift orders.', 'fa-solid fa-box', 5, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(69, 4, 'faq_cta', 'Still need help?', 'Send our support team a message and we\'ll reply within 24 hours. CTA: Contact Us', 'fa-solid fa-life-ring', 6, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(70, 5, 'coupons', 'Coupon Codes', 'Copy a code and paste it at checkout.', 'fa-solid fa-ticket', 1, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(71, 5, 'coupon_welcome10', '10% Off Your First Order', 'New customers save on everything in the store.\nValid for new accounts', 'fa-solid fa-gift', 2, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(72, 5, 'coupon_laptop500', 'Flat ₹500 Off Laptops', 'A little extra off our biggest gadget category.\nValid while stocks last', 'fa-solid fa-laptop', 3, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(73, 5, 'coupon_freeship', 'Free Delivery', 'No delivery charge on orders above ₹499.\nValid on all addresses in India', 'fa-solid fa-truck-fast', 4, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(74, 5, 'deals_of_day', 'Deals of the Day', 'Popular products at their lowest prices this week.', 'fa-solid fa-bolt', 5, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(75, 5, 'bank_wallet_offers', 'Bank & Wallet Offers', 'Save more with the payment method you already use.', 'fa-solid fa-credit-card', 6, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(76, 5, 'bank_hdfc', '10% Instant Discount', 'On HDFC Bank credit cards. Maximum saving ₹1,000.', 'fa-solid fa-credit-card', 7, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(77, 5, 'bank_upi', 'UPI Cashback', 'Get up to ₹200 cashback on your first UPI payment.', 'fa-solid fa-mobile-screen-button', 8, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(78, 5, 'bank_app', 'App-Only Extra 5%', 'Additional 5% off when you shop through the TrendCart app.', 'fa-solid fa-mobile', 9, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(79, 5, 'offers_terms', 'Offer Terms', 'Only one coupon can be used per order. Offers cannot be combined with each other.', 'fa-solid fa-circle-info', 10, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(80, 5, 'offers_cta', 'Ready to grab a deal?', 'Browse the full collection and find something you\'ll love.', 'fa-solid fa-bolt', 11, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(81, 6, 'filters', 'Filters', 'Category · Price · Availability\nAll products (8), Electronics (4), Fashion (1), Gaming (1), Books (1)\nAny price, Under ₹1,000, ₹1,000 – ₹10,000, Above ₹10,000\nIn stock only, On sale, Reset Filters', 'fa-solid fa-sliders', 1, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(82, 6, 'sorting', 'Sort By', 'Popularity · Price: Low to High · Price: High to Low · Newest Arrivals · Customer Rating', 'fa-solid fa-arrow-down-wide-short', 2, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(83, 6, 'products', 'All Products', 'Showing 1–8 of 8 products.\nPulse Wireless Headphones · Nova Smartwatch 2 · Zenith 14 Laptop · ProPlay Wireless Controller · Everywear Cotton T-Shirt · SnapShot Digital Camera · PHP: From Zero to Hero · Aura Gift Hamper', 'fa-solid fa-box', 3, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47'),
(84, 6, 'pagination', 'Pagination', 'Previous 1 2 3 Next', 'fa-solid fa-angles-right', 4, 'active', '2026-12-01 10:27:47', '2026-12-01 10:27:47');

-- --------------------------------------------------------

--
-- Table structure for table `password_token`
--

CREATE TABLE `password_token` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `otp` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL,
  `expires_at` datetime NOT NULL,
  `otp_attempts` int(11) NOT NULL,
  `last_resend` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `category_id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(150) NOT NULL,
  `slug` varchar(160) NOT NULL,
  `sku` varchar(60) NOT NULL,
  `short_description` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `price_paise` int(10) UNSIGNED NOT NULL,
  `old_price_paise` int(10) UNSIGNED DEFAULT NULL,
  `stock_qty` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `image_url` varchar(255) DEFAULT NULL,
  `image_icon` varchar(100) NOT NULL DEFAULT 'fa-box',
  `rating_average` decimal(2,1) NOT NULL DEFAULT 0.0,
  `review_count` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `name` varchar(120) NOT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `title` varchar(150) DEFAULT NULL,
  `body` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending, active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

-- --------------------------------------------------------

--
-- Table structure for table `site_settings`
--

CREATE TABLE `site_settings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `setting_key` varchar(100) NOT NULL COMMENT 'store_name, support_email, footer_text, hero_title',
  `setting_value` text NOT NULL,
  `setting_group` varchar(50) NOT NULL DEFAULT 'general' COMMENT 'general, contact, footer, home',
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `site_settings`
--

INSERT INTO `site_settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `status`, `updated_at`) VALUES
(1, 'store_address', '204, MG Road, Near Law Garden, Ahmedabad, Gujarat 380006', 'contact', 'active', '2026-12-01 10:28:12'),
(2, 'support_phone_alt', '+91 79 4000 2244', 'contact', 'active', '2026-12-01 10:28:12'),
(3, 'support_email_orders', 'orders@trendcart.in', 'contact', 'active', '2026-12-01 10:28:12'),
(4, 'store_hours', 'Monday – Saturday: 10:00 AM – 7:00 PM | Sunday: Closed', 'contact', 'active', '2026-12-01 10:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `team_members`
--

CREATE TABLE `team_members` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `initials` varchar(10) NOT NULL,
  `role` varchar(100) NOT NULL,
  `bio` varchar(255) NOT NULL,
  `badge_class` varchar(80) NOT NULL DEFAULT 'bg-primary-subtle text-primary',
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `team_members`
--

INSERT INTO `team_members` (`id`, `name`, `initials`, `role`, `bio`, `badge_class`, `display_order`, `status`, `created_at`) VALUES
(1, 'Aarav Kapoor', 'AK', 'Founder & CEO', 'Keeps the big picture in focus and the team smiling.', 'bg-primary-subtle text-primary', 1, 'active', '2026-12-01 10:28:12'),
(2, 'Riya Sharma', 'RS', 'Head of Customer Care', 'Makes sure every question gets a helpful answer.', 'bg-success-subtle text-success', 2, 'active', '2026-12-01 10:28:12'),
(3, 'Manav Joshi', 'MJ', 'Operations Lead', 'Gets your parcel packed, checked and on its way.', 'bg-warning-subtle text-warning-emphasis', 3, 'active', '2026-12-01 10:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `testimonials`
--

CREATE TABLE `testimonials` (
  `id` int(10) UNSIGNED NOT NULL,
  `author_name` varchar(100) NOT NULL,
  `author_initials` varchar(10) NOT NULL,
  `author_role` varchar(80) NOT NULL DEFAULT 'Verified Buyer',
  `badge_class` varchar(80) NOT NULL DEFAULT 'bg-primary-subtle text-primary',
  `rating` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `quote` text NOT NULL,
  `display_order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `testimonials`
--

INSERT INTO `testimonials` (`id`, `author_name`, `author_initials`, `author_role`, `badge_class`, `rating`, `quote`, `display_order`, `status`, `created_at`) VALUES
(1, 'Riya S.', 'RS', 'Verified Buyer', 'bg-primary-subtle text-primary', 5, 'Ordered on Monday, delivered on Wednesday. The headphones sound great and the packaging was lovely.', 1, 'active', '2026-12-01 10:28:12'),
(2, 'Arjun K.', 'AK', 'Verified Buyer', 'bg-success-subtle text-success', 5, 'The smartwatch was exactly as described. Customer support answered my question within a few hours.', 2, 'active', '2026-12-01 10:28:12'),
(3, 'Meera P.', 'MP', 'Verified Buyer', 'bg-warning-subtle text-warning-emphasis', 5, 'Great prices and an easy return process. I\'ve recommended TrendCart to all my classmates.', 3, 'active', '2026-12-01 10:28:12');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `order_id` bigint(20) UNSIGNED NOT NULL,
  `gateway` varchar(60) NOT NULL,
  `method` varchar(30) NOT NULL,
  `transaction_id` varchar(120) DEFAULT NULL,
  `amount_paise` int(10) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'pending' COMMENT 'pending, success, failed, refunded',
  `paid_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `fullname` varchar(120) NOT NULL,
  `email` varchar(150) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `profile_picture` varchar(255) DEFAULT NULL COMMENT 'File name saved under uploads/profile_pictures/',
  `dob` date DEFAULT NULL,
  `gender` varchar(20) DEFAULT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'customer' COMMENT 'customer, admin',
  `status` varchar(20) NOT NULL DEFAULT 'inactive' COMMENT 'active, inactive, blocked',
  `token` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `email`, `phone`, `password_hash`, `profile_picture`, `dob`, `gender`, `role`, `status`, `token`, `created_at`, `updated_at`) VALUES
(1, 'Admin User', 'admin@trendcart.com', '+91 98765 00001', '$2y$10$yIA39yuNYSD.5abceMCkleeiaM.wy8xr9pzgrUjMXn3O.40s7tZTG', NULL, NULL, NULL, 'admin', 'active', NULL, '2026-12-01 10:28:23', '2026-12-01 10:28:23'),
(2, 'Janki Kansagra', 'kansagrajanki@gmail.com', '+91 98765 43210', '$2y$10$ksWMqR4ALGAvlAem/hVd1OC2zsrrKei.azWWbjgYA6pf2inTGGwi2', NULL, NULL, NULL, 'customer', 'active', NULL, '2026-12-01 10:28:23', '2026-12-01 10:28:23'),
(3, 'Aarav Patel', 'aarav.patel@example.com', '+91 98765 12345', '$2y$10$ksWMqR4ALGAvlAem/hVd1OC2zsrrKei.azWWbjgYA6pf2inTGGwi2', NULL, NULL, NULL, 'customer', 'active', NULL, '2026-12-01 10:28:23', '2026-12-01 10:28:23');

-- --------------------------------------------------------

--
-- Table structure for table `wishlists`
--

CREATE TABLE `wishlists` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `guest_token` varchar(100) DEFAULT NULL,
  `product_id` bigint(20) UNSIGNED NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'active' COMMENT 'active, inactive',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_highlights`
--
ALTER TABLE `about_highlights`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_about_highlight` (`highlight_type`,`title`);

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_addresses_user` (`user_id`),
  ADD KEY `idx_addresses_status` (`status`);

--
-- Indexes for table `bank_offers`
--
ALTER TABLE `bank_offers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bank_offer_title` (`title`);

--
-- Indexes for table `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_carts_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_carts_guest` (`guest_token`),
  ADD KEY `idx_carts_product` (`product_id`),
  ADD KEY `idx_carts_status` (`status`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_slug` (`slug`),
  ADD KEY `idx_categories_status` (`status`),
  ADD KEY `idx_categories_order` (`display_order`);

--
-- Indexes for table `coupons`
--
ALTER TABLE `coupons`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_coupons_code` (`code`),
  ADD KEY `idx_coupons_status` (`status`),
  ADD KEY `idx_coupons_end` (`ends_at`);

--
-- Indexes for table `faqs`
--
ALTER TABLE `faqs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_faqs_topic` (`topic`),
  ADD KEY `idx_faqs_status` (`status`),
  ADD KEY `idx_faqs_order` (`display_order`);

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_inquiries_user` (`user_id`),
  ADD KEY `idx_inquiries_status` (`status`),
  ADD KEY `idx_inquiries_created` (`created_at`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_orders_number` (`order_number`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_status` (`status`),
  ADD KEY `idx_orders_payment_status` (`payment_status`),
  ADD KEY `idx_orders_created` (`created_at`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `idx_order_items_product` (`product_id`),
  ADD KEY `idx_order_items_status` (`status`);

--
-- Indexes for table `pages`
--
ALTER TABLE `pages`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_pages_key` (`page_key`),
  ADD KEY `idx_pages_status` (`status`);

--
-- Indexes for table `page_sections`
--
ALTER TABLE `page_sections`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_page_sections_page_section` (`page_id`,`section_key`),
  ADD KEY `idx_page_sections_page` (`page_id`),
  ADD KEY `idx_page_sections_status` (`status`),
  ADD KEY `idx_page_sections_order` (`display_order`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_slug` (`slug`),
  ADD UNIQUE KEY `uq_products_sku` (`sku`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_status` (`status`),
  ADD KEY `idx_products_price` (`price_paise`),
  ADD KEY `idx_products_stock` (`stock_qty`);

--
-- Indexes for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reviews_product` (`product_id`),
  ADD KEY `idx_reviews_user` (`user_id`),
  ADD KEY `idx_reviews_rating` (`rating`),
  ADD KEY `idx_reviews_status` (`status`);

--
-- Indexes for table `site_settings`
--
ALTER TABLE `site_settings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_site_settings_key` (`setting_key`),
  ADD KEY `idx_settings_group` (`setting_group`),
  ADD KEY `idx_settings_status` (`status`);

--
-- Indexes for table `team_members`
--
ALTER TABLE `team_members`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_team_name` (`name`);

--
-- Indexes for table `testimonials`
--
ALTER TABLE `testimonials`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_testimonials_author` (`author_name`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_transactions_order` (`order_id`),
  ADD KEY `idx_transactions_status` (`status`),
  ADD KEY `idx_transactions_method` (`method`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD UNIQUE KEY `uq_users_phone` (`phone`),
  ADD KEY `idx_users_role` (`role`),
  ADD KEY `idx_users_status` (`status`);

--
-- Indexes for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_wishlists_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_wishlists_guest` (`guest_token`),
  ADD KEY `idx_wishlists_product` (`product_id`),
  ADD KEY `idx_wishlists_status` (`status`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about_highlights`
--
ALTER TABLE `about_highlights`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `bank_offers`
--
ALTER TABLE `bank_offers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `carts`
--
ALTER TABLE `carts`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `coupons`
--
ALTER TABLE `coupons`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `faqs`
--
ALTER TABLE `faqs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `pages`
--
ALTER TABLE `pages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `page_sections`
--
ALTER TABLE `page_sections`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=85;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `site_settings`
--
ALTER TABLE `site_settings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `team_members`
--
ALTER TABLE `team_members`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `testimonials`
--
ALTER TABLE `testimonials`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `wishlists`
--
ALTER TABLE `wishlists`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `fk_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `fk_carts_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD CONSTRAINT `fk_inquiries_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `page_sections`
--
ALTER TABLE `page_sections`
  ADD CONSTRAINT `fk_page_sections_page` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;

--
-- Constraints for table `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `fk_transactions_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `wishlists`
--
ALTER TABLE `wishlists`
  ADD CONSTRAINT `fk_wishlists_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_wishlists_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
