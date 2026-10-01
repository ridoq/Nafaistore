<?php
/**
 * NAFA iSTORE — Front Controller & Web Router
 * PBL Semester 3 D4 Sistem Informasi Bisnis (SIB) — Politeknik Negeri Malang
 * 
 * Arsitektur: Front Controller Pattern
 * File ini bertindak sebagai gerbang tunggal (single entry-point) untuk seluruh
 * permintaan halaman publik di aplikasi. Parameter `?page=` dibaca dan dipetakan
 * ke view yang bersangkutan di folder `views/public/` atau `views/auth/`.
 */

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/views/includes/helpers.php';

// Ambil dan bersihkan parameter halaman (default: 'home')
$page = strtolower(trim($_GET['page'] ?? 'home'));

switch ($page) {

    // ─────────────────────────────────────────────────────────────
    // 1. KATALOG & PRODUK PUBLIK
    // ─────────────────────────────────────────────────────────────
    
    // Katalog iPhone Baru (Model Flat Grid / Koleksi Resmi)
    case 'iphone':
    case 'produk':
    case 'iphone-baru':
        require __DIR__ . '/views/public/iphone.php';
        break;

    // Katalog iPhone Second (Grid Klasik + Filter Kategori Model & Harga)
    case 'katalog':
    case 'iphone-second':
    case 'second':
        require __DIR__ . '/views/public/katalog.php';
        break;

    // Halaman Detail Produk & Spesifikasi
    case 'detail-produk':
    case 'produk-detail':
    case 'detail':
        require __DIR__ . '/views/public/detail-produk.php';
        break;

    // ─────────────────────────────────────────────────────────────
    // 2. TRANSAKSI & CHECKOUT
    // ─────────────────────────────────────────────────────────────
    
    // Formulir Pemesanan & Konfirmasi Pembayaran/Pickup
    case 'checkout':
        require __DIR__ . '/views/public/checkout.php';
        break;

    // Entry point untuk alur reservasi ambil di gerai (pickup in-store)
    case 'pickup':
        require __DIR__ . '/views/public/pickup.php';
        break;

    // ─────────────────────────────────────────────────────────────
    // 3. EDUKASI & INFORMASI GERAI
    // ─────────────────────────────────────────────────────────────
    
    // Daftar Artikel Blog Edukasi Apple
    case 'blog':
        require __DIR__ . '/views/public/blog.php';
        break;

    // Baca Lengkap Artikel Blog
    case 'blog-detail':
    case 'detail-blog':
        require __DIR__ . '/views/public/blog-detail.php';
        break;

    // Lokasi Toko, Jadwal Operasional, & Kontak WhatsApp
    case 'kontak':
    case 'hubungi-kami':
        require __DIR__ . '/views/public/kontak.php';
        break;

    // ─────────────────────────────────────────────────────────────
    // 4. AUTENTIKASI STAF & SHORTCUT ADMIN
    // ─────────────────────────────────────────────────────────────
    
    // Login Staf / Admin Toko
    case 'login':
        require __DIR__ . '/views/auth/login.php';
        break;

    // Registrasi Akun Staf Baru
    case 'register':
        require __DIR__ . '/views/auth/register.php';
        break;

    // Logout Staf (diarahkan ke AuthController)
    case 'logout':
        header('Location: ' . base_url('controllers/AuthController.php?action=logout'));
        exit;

    // Shortcut Akses Dashboard Admin
    case 'admin':
    case 'dashboard':
        header('Location: ' . base_url('views/admin/index.php'));
        exit;

    // ─────────────────────────────────────────────────────────────
    // 5. BERANDA UTAMA (DEFAULT)
    // ─────────────────────────────────────────────────────────────
    case 'home':
    case 'beranda':
    default:
        require __DIR__ . '/views/public/home.php';
        break;
}
