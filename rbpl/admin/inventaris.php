<?php
require_once '../includes/auth.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

// ===== HANDLE CRUD ACTIONS =====
$message = '';
$message_type = '';

// TAMBAH BARANG
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    if ($_POST['action'] == 'tambah') {
        $kode = trim($_POST['kode_barang']);
        $barcode = trim($_POST['barcode']);
        $nama = trim($_POST['nama_barang']);
        $id_kategori = (int)$_POST['id_kategori'];
        $subkategori = trim($_POST['subkategori']);
        $satuan = trim($_POST['satuan']);
        $stok = (int)$_POST['stok'];
        $stok_minimum = (int)$_POST['stok_minimum'];
        $lokasi_rak = trim($_POST['lokasi_rak']);

        $cek = mysqli_query($conn, "SELECT id FROM barang WHERE kode_barang='$kode' OR barcode='$barcode'");
        if (mysqli_num_rows($cek) > 0) {
            $message = "Kode barang atau barcode sudah digunakan!";
            $message_type = "error";
        } else {
            $sql = "INSERT INTO barang (kode_barang, barcode, nama_barang, id_kategori, subkategori, satuan, stok, stok_minimum, lokasi_rak) 
                    VALUES ('$kode', '$barcode', '$nama', $id_kategori, '$subkategori', '$satuan', $stok, $stok_minimum, '$lokasi_rak')";
            if (mysqli_query($conn, $sql)) {
                $message = "Produk berhasil ditambahkan!";
                $message_type = "success";
            } else {
                $message = "Gagal menambahkan produk!";
                $message_type = "error";
            }
        }
    }

    if ($_POST['action'] == 'edit') {
        $id = (int)$_POST['id'];
        $kode = trim($_POST['kode_barang']);
        $barcode = trim($_POST['barcode']);
        $nama = trim($_POST['nama_barang']);
        $id_kategori = (int)$_POST['id_kategori'];
        $subkategori = trim($_POST['subkategori']);
        $satuan = trim($_POST['satuan']);
        $stok_minimum = (int)$_POST['stok_minimum'];
        $lokasi_rak = trim($_POST['lokasi_rak']);

        $sql = "UPDATE barang SET kode_barang='$kode', barcode='$barcode', nama_barang='$nama', 
                id_kategori=$id_kategori, subkategori='$subkategori', satuan='$satuan',
                stok_minimum=$stok_minimum, lokasi_rak='$lokasi_rak' WHERE id=$id";
        if (mysqli_query($conn, $sql)) {
            $message = "Produk berhasil diperbarui!";
            $message_type = "success";
        } else {
            $message = "Gagal memperbarui produk!";
            $message_type = "error";
        }
    }

    if ($_POST['action'] == 'hapus') {
        $id = (int)$_POST['id'];
        // cek apakah ada transaksi
        $cek_masuk = mysqli_query($conn, "SELECT id FROM barang_masuk WHERE id_barang=$id LIMIT 1");
        $cek_keluar = mysqli_query($conn, "SELECT id FROM barang_keluar WHERE id_barang=$id LIMIT 1");
        if (mysqli_num_rows($cek_masuk) > 0 || mysqli_num_rows($cek_keluar) > 0) {
            $message = "Produk tidak bisa dihapus karena sudah ada transaksi!";
            $message_type = "error";
        } else {
            if (mysqli_query($conn, "DELETE FROM barang WHERE id=$id")) {
                $message = "Produk berhasil dihapus!";
                $message_type = "success";
            } else {
                $message = "Gagal menghapus produk!";
                $message_type = "error";
            }
        }
    }
}

// ===== AMBIL DATA =====
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_kategori = isset($_GET['kategori']) ? (int)$_GET['kategori'] : 0;
$filter_status = isset($_GET['status']) ? trim($_GET['status']) : '';
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page = 8;
$offset = ($page - 1) * $per_page;

$where = "WHERE 1=1";
if ($search) $where .= " AND (b.kode_barang LIKE '%$search%' OR b.nama_barang LIKE '%$search%' OR b.barcode LIKE '%$search%')";
if ($filter_kategori) $where .= " AND b.id_kategori=$filter_kategori";
if ($filter_status == 'tersedia') $where .= " AND b.stok > b.stok_minimum";
if ($filter_status == 'rendah') $where .= " AND b.stok > 0 AND b.stok <= b.stok_minimum";
if ($filter_status == 'habis') $where .= " AND b.stok = 0";

$total_query = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang b $where");
$total_data = mysqli_fetch_assoc($total_query)['total'];
$total_page = ceil($total_data / $per_page);

$barang_list = mysqli_query($conn, "
    SELECT b.*, k.nama_kategori FROM barang b 
    JOIN kategori k ON k.id = b.id_kategori 
    $where ORDER BY b.created_at DESC LIMIT $per_page OFFSET $offset
");

$kategori_list = mysqli_query($conn, "SELECT * FROM kategori ORDER BY nama_kategori");
$kategori_arr = [];
while ($k = mysqli_fetch_assoc($kategori_list)) $kategori_arr[] = $k;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Inventaris - Mr. Mads</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Inter', sans-serif; }

        :root {
            --primary: #C89A2E;
            --primary-dark: #a87e20;
            --bg: #f0f2f5;
            --dark: #2d3748;
            --white: #fff;
            --gray-400: #9ca3af;
            --gray-500: #6b7280;
            --gray-900: #111827;
        }

        body { background: #1a202c; min-height: 100vh; display: flex; justify-content: center; align-items: center; }

        .phone-frame {
            width: 390px; height: 844px;
            background: var(--bg);
            border-radius: 44px;
            border: 6px solid #4a5568;
            box-shadow: 0 32px 80px rgba(0,0,0,0.6);
            display: flex; flex-direction: column;
            overflow: hidden; position: relative;
        }

        .phone-frame::before {
            content: ''; position: absolute;
            top: 0; left: 50%; transform: translateX(-50%);
            width: 110px; height: 26px;
            background: #4a5568;
            border-radius: 0 0 16px 16px; z-index: 99;
        }

        /* TOPBAR */
        .topbar {
            background: var(--dark);
            padding: 2rem 1.1rem 0.85rem;
            display: flex; align-items: center; justify-content: space-between;
            flex-shrink: 0;
        }
        .topbar-left .page-label { font-size: 0.68rem; color: #a0aec0; }
        .topbar-left .page-title { font-size: 1rem; font-weight: 700; color: #fff; }
        .topbar-right { display: flex; align-items: center; gap: 0.6rem; }
        .icon-btn { width: 34px; height: 34px; background: rgba(255,255,255,0.1); border-radius: 50%; display: flex; align-items: center; justify-content: center; cursor: pointer; text-decoration: none; border: none; }
        .icon-btn svg { width: 16px; height: 16px; stroke: #fff; }
        .avatar { width: 34px; height: 34px; background: var(--primary); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 0.82rem; font-weight: 700; color: #fff; }

        /* CONTENT */
        .content { flex: 1; overflow-y: auto; padding: 1rem; padding-bottom: 1.5rem; scrollbar-width: none; }
        .content::-webkit-scrollbar { display: none; }

        /* TOAST */
        .toast {
            position: absolute; top: 80px; left: 1rem; right: 1rem;
            padding: 0.75rem 1rem; border-radius: 10px;
            font-size: 0.8rem; font-weight: 600; z-index: 200;
            animation: slideDown 0.3s ease;
        }
        .toast-success { background: #d1fae5; color: #065f46; border: 1px solid #6ee7b7; }
        .toast-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        @keyframes slideDown { from { opacity: 0; transform: translateY(-10px); } to { opacity: 1; transform: translateY(0); } }

        /* SEARCH & FILTER */
        .search-wrap { position: relative; margin-bottom: 0.65rem; }
        .search-wrap svg { position: absolute; left: 0.75rem; top: 50%; transform: translateY(-50%); width: 15px; height: 15px; stroke: var(--gray-400); }
        .search-input {
            width: 100%; padding: 0.65rem 0.75rem 0.65rem 2.2rem;
            border: 1.5px solid #e5e7eb; border-radius: 10px;
            background: var(--white); font-size: 0.8rem; color: var(--gray-900);
            outline: none; transition: border-color 0.2s;
        }
        .search-input:focus { border-color: var(--primary); }

        .filter-row { display: flex; gap: 0.5rem; margin-bottom: 0.75rem; }
        .filter-select {
            flex: 1; padding: 0.55rem 0.6rem;
            border: 1.5px solid #e5e7eb; border-radius: 8px;
            background: var(--white); font-size: 0.75rem; color: var(--gray-900);
            outline: none; cursor: pointer;
        }
        .filter-select:focus { border-color: var(--primary); }

        .btn-tambah {
            display: flex; align-items: center; gap: 0.3rem;
            background: var(--primary); color: #fff;
            border: none; border-radius: 10px;
            padding: 0.6rem 0.9rem; font-size: 0.78rem; font-weight: 600;
            cursor: pointer; white-space: nowrap; transition: background 0.2s;
            margin-bottom: 0.75rem; width: 100%; justify-content: center;
        }
        .btn-tambah:active { background: var(--primary-dark); }
        .btn-tambah svg { width: 15px; height: 15px; stroke: #fff; }

        /* PRODUCT CARDS */
        .product-card {
            background: var(--white); border-radius: 12px;
            padding: 0.85rem; margin-bottom: 0.6rem;
            box-shadow: 0 1px 4px rgba(0,0,0,0.06);
        }

        .card-header { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 0.5rem; }
        .card-name { font-size: 0.88rem; font-weight: 700; color: var(--gray-900); }
        .card-sku { font-size: 0.7rem; color: var(--gray-500); margin-top: 0.1rem; }

        .card-body { display: grid; grid-template-columns: 1fr 1fr; gap: 0.4rem; margin-bottom: 0.6rem; }
        .card-field { font-size: 0.72rem; }
        .card-field-label { color: var(--gray-400); margin-bottom: 0.1rem; }
        .card-field-value { color: var(--gray-900); font-weight: 500; }

        .card-footer { display: flex; justify-content: space-between; align-items: center; }

        .badge { display: inline-block; padding: 0.2rem 0.6rem; border-radius: 20px; font-size: 0.68rem; font-weight: 600; }
        .badge-green { background: #d1fae5; color: #065f46; }
        .badge-yellow { background: #fef3c7; color: #92400e; }
        .badge-red { background: #fee2e2; color: #991b1b; }

        .action-btns { display: flex; gap: 0.4rem; }
        .btn-icon {
            width: 30px; height: 30px; border-radius: 8px;
            border: none; cursor: pointer; display: flex; align-items: center; justify-content: center;
            transition: all 0.2s;
        }
        .btn-edit { background: #dbeafe; }
        .btn-edit svg { stroke: #2563eb; width: 14px; height: 14px; }
        .btn-delete { background: #fee2e2; }
        .btn-delete svg { stroke: #ef4444; width: 14px; height: 14px; }

        /* EMPTY STATE */
        .empty-state { text-align: center; padding: 2rem 1rem; color: var(--gray-400); }
        .empty-state svg { width: 40px; height: 40px; stroke: #d1d5db; margin-bottom: 0.75rem; }
        .empty-state p { font-size: 0.82rem; }

        /* PAGINATION */
        .pagination { display: flex; justify-content: center; align-items: center; gap: 0.3rem; margin-top: 0.75rem; }
        .page-info { font-size: 0.72rem; color: var(--gray-500); text-align: center; margin-bottom: 0.4rem; }
        .page-btn {
            width: 30px; height: 30px; border-radius: 8px; border: 1.5px solid #e5e7eb;
            background: var(--white); font-size: 0.75rem; color: var(--gray-900);
            cursor: pointer; display: flex; align-items: center; justify-content: center;
            text-decoration: none; transition: all 0.2s;
        }
        .page-btn.active { background: var(--primary); color: #fff; border-color: var(--primary); }
        .page-btn:hover:not(.active) { border-color: var(--primary); color: var(--primary); }
        .page-btn svg { width: 13px; height: 13px; }

        /* MODAL */
        .modal-overlay {
            position: absolute; inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 100; display: none;
            align-items: flex-end; justify-content: center;
        }
        .modal-overlay.active { display: flex; }

        .modal {
            background: var(--white);
            border-radius: 20px 20px 0 0;
            width: 100%; max-height: 85%;
            overflow-y: auto; padding: 1.25rem;
            scrollbar-width: none;
            animation: slideUp 0.3s ease;
        }
        .modal::-webkit-scrollbar { display: none; }
        @keyframes slideUp { from { transform: translateY(100%); } to { transform: translateY(0); } }

        .modal-handle { width: 36px; height: 4px; background: #e5e7eb; border-radius: 2px; margin: 0 auto 1rem; }
        .modal-title { font-size: 1rem; font-weight: 700; color: var(--gray-900); margin-bottom: 1rem; }

        .form-group { margin-bottom: 0.75rem; }
        .form-label { font-size: 0.75rem; font-weight: 600; color: var(--gray-500); margin-bottom: 0.3rem; display: block; }
        .form-input, .form-select {
            width: 100%; padding: 0.65rem 0.75rem;
            border: 1.5px solid #e5e7eb; border-radius: 8px;
            font-size: 0.82rem; color: var(--gray-900);
            outline: none; transition: border-color 0.2s; background: var(--white);
        }
        .form-input:focus, .form-select:focus { border-color: var(--primary); }

        .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 0.6rem; }

        .btn-submit {
            width: 100%; padding: 0.8rem;
            background: var(--primary); color: #fff;
            border: none; border-radius: 10px;
            font-size: 0.88rem; font-weight: 700;
            cursor: pointer; margin-top: 0.5rem;
            transition: background 0.2s;
        }
        .btn-submit:active { background: var(--primary-dark); }
        .btn-cancel {
            width: 100%; padding: 0.8rem;
            background: #f3f4f6; color: var(--gray-500);
            border: none; border-radius: 10px;
            font-size: 0.88rem; font-weight: 600;
            cursor: pointer; margin-top: 0.4rem;
        }

        /* CONFIRM DELETE MODAL */
        .confirm-modal {
            background: var(--white);
            border-radius: 20px 20px 0 0;
            width: 100%; padding: 1.5rem;
            animation: slideUp 0.3s ease;
            text-align: center;
        }
        .confirm-icon { width: 56px; height: 56px; background: #fee2e2; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 1rem; }
        .confirm-icon svg { width: 28px; height: 28px; stroke: #ef4444; }
        .confirm-title { font-size: 1rem; font-weight: 700; color: var(--gray-900); margin-bottom: 0.4rem; }
        .confirm-desc { font-size: 0.8rem; color: var(--gray-500); margin-bottom: 1.25rem; }
        .btn-danger { width: 100%; padding: 0.8rem; background: #ef4444; color: #fff; border: none; border-radius: 10px; font-size: 0.88rem; font-weight: 700; cursor: pointer; margin-bottom: 0.4rem; }

        /* HAMBURGER */
        .hamburger-btn{width:34px;height:34px;background:rgba(255,255,255,0.1);border-radius:8px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
        .hamburger-btn svg{width:18px;height:18px;}
        /* SIDEBAR */
        .sidebar-overlay{position:absolute;inset:0;background:rgba(0,0,0,0.5);z-index:150;display:none;backdrop-filter:blur(2px);}
        .sidebar-overlay.active{display:block;}
        .sidebar{position:absolute;top:0;left:0;bottom:0;width:78%;background:#2d3748;z-index:200;display:flex;flex-direction:column;transform:translateX(-100%);transition:transform 0.3s cubic-bezier(0.4,0,0.2,1);border-radius:0 24px 24px 0;overflow:hidden;}
        .sidebar.open{transform:translateX(0);}
        .sidebar-header{padding:2.5rem 1.1rem 1rem;display:flex;align-items:center;justify-content:space-between;border-bottom:1px solid rgba(255,255,255,0.08);flex-shrink:0;}
        .sidebar-logo{display:flex;align-items:center;gap:0.75rem;}
        .logo-icon{width:42px;height:42px;background:var(--primary);border-radius:12px;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
        .logo-icon svg{width:22px;height:22px;}
        .sidebar-brand{font-size:1rem;font-weight:700;color:#fff;}
        .sidebar-sub{font-size:0.62rem;color:#a0aec0;letter-spacing:0.05em;}
        .sidebar-close{width:30px;height:30px;background:rgba(255,255,255,0.08);border-radius:8px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;}
        .sidebar-close svg{width:14px;height:14px;}
        .sidebar-user{display:flex;align-items:center;gap:0.75rem;padding:1rem 1.1rem;border-bottom:1px solid rgba(255,255,255,0.08);flex-shrink:0;}
        .sidebar-avatar{width:38px;height:38px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.9rem;font-weight:700;color:#fff;flex-shrink:0;}
        .sidebar-username{font-size:0.88rem;font-weight:600;color:#fff;}
        .sidebar-role{font-size:0.7rem;color:var(--primary);font-weight:500;}
        .sidebar-menu{flex:1;overflow-y:auto;padding:1rem 0.75rem;scrollbar-width:none;}
        .sidebar-menu::-webkit-scrollbar{display:none;}
        .menu-section-label{font-size:0.62rem;font-weight:600;color:#718096;letter-spacing:0.08em;padding:0 0.5rem;margin-bottom:0.4rem;}
        .sidebar-item{display:flex;align-items:center;gap:0.75rem;padding:0.7rem 0.9rem;border-radius:10px;text-decoration:none;color:#a0aec0;font-size:0.88rem;font-weight:500;margin-bottom:0.15rem;transition:all 0.2s;}
        .sidebar-item svg{width:18px;height:18px;flex-shrink:0;}
        .sidebar-item:hover{background:rgba(255,255,255,0.06);color:#fff;}
        .sidebar-item.active{background:var(--primary);color:#fff;font-weight:600;}
        .sidebar-item.active svg{stroke:#fff;}
        .sidebar-footer{padding:0.75rem;border-top:1px solid rgba(255,255,255,0.08);flex-shrink:0;}
        .sidebar-logout{display:flex;align-items:center;gap:0.75rem;padding:0.7rem 0.9rem;border-radius:10px;text-decoration:none;color:#fc8181;font-size:0.88rem;font-weight:600;transition:all 0.2s;}
        .sidebar-logout svg{width:18px;height:18px;stroke:#fc8181;}
        .sidebar-logout:hover{background:rgba(252,129,129,0.1);}

        @media (max-width: 430px) {
            body { background: var(--bg); align-items: flex-start; }
            .phone-frame { width: 100%; height: 100vh; border-radius: 0; border: none; box-shadow: none; }
            .phone-frame::before { display: none; }
            .topbar { padding-top: 1.25rem; }
            .sidebar { border-radius: 0 20px 20px 0; }
        }
    </style>
</head>
<body>
<div class="phone-frame">

    <div class="topbar">
        <button class="hamburger-btn" onclick="toggleSidebar()">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="#fff"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
        </button>
        <div class="topbar-left">
            <div class="page-label">Inventaris / Daftar Stok Barang</div>
            <div class="page-title">Daftar Stok Barang</div>
        </div>
        <div class="topbar-right">
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?></div>
        </div>
    </div>

    <!-- SIDEBAR OVERLAY -->
    <div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

    <!-- SIDEBAR -->
    <div class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <div class="logo-icon"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="#fff"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg></div>
                <div><div class="sidebar-brand">Mr. Mads</div><div class="sidebar-sub">WAREHOUSE SYSTEM</div></div>
            </div>
            <button class="sidebar-close" onclick="closeSidebar()"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="#718096"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="sidebar-user">
            <div class="sidebar-avatar"><?php echo strtoupper(substr($_SESSION['username'],0,1)); ?></div>
            <div><div class="sidebar-username"><?php echo htmlspecialchars($_SESSION['username']); ?></div><div class="sidebar-role"><?php echo $_SESSION['role']=='admin'?'Admin':'Manajer'; ?></div></div>
        </div>
        <div class="sidebar-menu">
            <div class="menu-section-label">MENU UTAMA</div>
            <a href="dashboard.php" class="sidebar-item"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>Dashboard</a>
            <a href="inventaris.php" class="sidebar-item active"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>Inventaris</a>
            <a href="barang_masuk.php" class="sidebar-item"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg>Barang Masuk</a>
            <a href="barang_keluar.php" class="sidebar-item"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>Barang Keluar</a>
            <div class="menu-section-label" style="margin-top:0.75rem;">MANAJEMEN</div>
            <a href="stok_opname.php" class="sidebar-item"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0118 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375"/></svg>Stok Opname</a>
            <a href="laporan.php" class="sidebar-item"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>Laporan</a>
        </div>
        <div class="sidebar-footer">
            <a href="../logout.php" class="sidebar-logout"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>Keluar</a>
        </div>
    </div>

    <?php if ($message): ?>
    <div class="toast toast-<?php echo $message_type; ?>" id="toast"><?php echo $message; ?></div>
    <script>setTimeout(() => { const t = document.getElementById('toast'); if(t) t.style.display='none'; }, 3000);</script>
    <?php endif; ?>

    <div class="content">

        <!-- SEARCH -->
        <form method="GET" id="filterForm">
            <div class="search-wrap">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                <input type="text" name="search" class="search-input" placeholder="Cari SKU, Nama, atau Barcode..." value="<?php echo htmlspecialchars($search); ?>" onchange="this.form.submit()">
            </div>

            <div class="filter-row">
                <select name="kategori" class="filter-select" onchange="this.form.submit()">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($kategori_arr as $k): ?>
                    <option value="<?php echo $k['id']; ?>" <?php echo $filter_kategori == $k['id'] ? 'selected' : ''; ?>>
                        <?php echo $k['nama_kategori']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
                <select name="status" class="filter-select" onchange="this.form.submit()">
                    <option value="">Status Stok</option>
                    <option value="tersedia" <?php echo $filter_status == 'tersedia' ? 'selected' : ''; ?>>Tersedia</option>
                    <option value="rendah" <?php echo $filter_status == 'rendah' ? 'selected' : ''; ?>>Stok Rendah</option>
                    <option value="habis" <?php echo $filter_status == 'habis' ? 'selected' : ''; ?>>Stok Habis</option>
                </select>
            </div>
        </form>

        <!-- TOMBOL TAMBAH -->
        <button class="btn-tambah" onclick="openModal('modal-tambah')">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Tambah Produk Baru
        </button>

        <!-- INFO -->
        <div class="page-info">Menampilkan <?php echo mysqli_num_rows($barang_list); ?> dari <?php echo $total_data; ?> produk</div>

        <!-- PRODUCT CARDS -->
        <?php if ($total_data == 0): ?>
        <div class="empty-state">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
            <p>Belum ada produk<?php echo $search ? ' yang sesuai pencarian' : ''; ?></p>
        </div>
        <?php else: ?>
        <?php while ($b = mysqli_fetch_assoc($barang_list)):
            $stok = $b['stok'];
            $min = $b['stok_minimum'];
            if ($stok == 0) { $badge = 'badge-red'; $status = 'Stok Habis'; }
            elseif ($stok <= $min) { $badge = 'badge-yellow'; $status = 'Stok Rendah'; }
            else { $badge = 'badge-green'; $status = 'Tersedia'; }
        ?>
        <div class="product-card">
            <div class="card-header">
                <div>
                    <div class="card-name"><?php echo htmlspecialchars($b['nama_barang']); ?></div>
                    <div class="card-sku"><?php echo $b['kode_barang']; ?> · <?php echo $b['barcode'] ?? '-'; ?></div>
                </div>
                <span class="badge <?php echo $badge; ?>"><?php echo $status; ?></span>
            </div>
            <div class="card-body">
                <div class="card-field">
                    <div class="card-field-label">Kategori</div>
                    <div class="card-field-value"><?php echo $b['nama_kategori']; ?></div>
                </div>
                <div class="card-field">
                    <div class="card-field-label">Subkategori</div>
                    <div class="card-field-value"><?php echo $b['subkategori'] ?? '-'; ?></div>
                </div>
                <div class="card-field">
                    <div class="card-field-label">Stok</div>
                    <div class="card-field-value"><?php echo $stok; ?> <?php echo $b['satuan']; ?></div>
                </div>
                <div class="card-field">
                    <div class="card-field-label">Lokasi Rak</div>
                    <div class="card-field-value"><?php echo $b['lokasi_rak'] ?? '-'; ?></div>
                </div>
            </div>
            <div class="card-footer">
                <span style="font-size:0.7rem;color:var(--gray-400);">Min. stok: <?php echo $min; ?> <?php echo $b['satuan']; ?></span>
                <div class="action-btns">
                    <button class="btn-icon btn-edit" onclick="openEdit(<?php echo htmlspecialchars(json_encode($b)); ?>)">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                    </button>
                    <button class="btn-icon btn-delete" onclick="openDelete(<?php echo $b['id']; ?>, '<?php echo htmlspecialchars($b['nama_barang']); ?>')">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                    </button>
                </div>
            </div>
        </div>
        <?php endwhile; ?>

        <!-- PAGINATION -->
        <?php if ($total_page > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
            <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&kategori=<?php echo $filter_kategori; ?>&status=<?php echo $filter_status; ?>" class="page-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
            </a>
            <?php endif; ?>
            <?php for ($i = max(1, $page-2); $i <= min($total_page, $page+2); $i++): ?>
            <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&kategori=<?php echo $filter_kategori; ?>&status=<?php echo $filter_status; ?>" class="page-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
            <?php endfor; ?>
            <?php if ($page < $total_page): ?>
            <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&kategori=<?php echo $filter_kategori; ?>&status=<?php echo $filter_status; ?>" class="page-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
            </a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php endif; ?>

    </div>

    <!-- MODAL TAMBAH -->
    <div class="modal-overlay" id="modal-tambah">
        <div class="modal">
            <div class="modal-handle"></div>
            <div class="modal-title">➕ Tambah Produk Baru</div>
            <form method="POST">
                <input type="hidden" name="action" value="tambah">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kode SKU *</label>
                        <input type="text" name="kode_barang" class="form-input" placeholder="MM-BAG-001" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Barcode</label>
                        <input type="text" name="barcode" class="form-input" placeholder="2025090001">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Produk *</label>
                    <input type="text" name="nama_barang" class="form-input" placeholder="Hunter Backpack" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kategori *</label>
                        <select name="id_kategori" class="form-select" id="kategori-tambah" onchange="updateSubkategori('tambah')" required>
                            <option value="">Pilih...</option>
                            <?php foreach ($kategori_arr as $k): ?>
                            <option value="<?php echo $k['id']; ?>" data-nama="<?php echo $k['nama_kategori']; ?>"><?php echo $k['nama_kategori']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subkategori</label>
                        <select name="subkategori" class="form-select" id="subkategori-tambah">
                            <option value="">Pilih kategori dulu</option>
                        </select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Satuan *</label>
                        <select name="satuan" class="form-select" required>
                            <option value="pcs">pcs</option>
                            <option value="unit">unit</option>
                            <option value="box">box</option>
                            <option value="lusin">lusin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Lokasi Rak</label>
                        <input type="text" name="lokasi_rak" class="form-input" placeholder="Rak A1">
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Stok Awal</label>
                        <input type="number" name="stok" class="form-input" value="0" min="0">
                    </div>
                    <div class="form-group">
                        <label class="form-label">Min. Stok</label>
                        <input type="number" name="stok_minimum" class="form-input" value="10" min="0">
                    </div>
                </div>
                <button type="submit" class="btn-submit">Simpan Produk</button>
                <button type="button" class="btn-cancel" onclick="closeModal('modal-tambah')">Batal</button>
            </form>
        </div>
    </div>

    <!-- MODAL EDIT -->
    <div class="modal-overlay" id="modal-edit">
        <div class="modal">
            <div class="modal-handle"></div>
            <div class="modal-title">✏️ Edit Produk</div>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit-id">
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kode SKU *</label>
                        <input type="text" name="kode_barang" id="edit-kode" class="form-input" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Barcode</label>
                        <input type="text" name="barcode" id="edit-barcode" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Nama Produk *</label>
                    <input type="text" name="nama_barang" id="edit-nama" class="form-input" required>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Kategori *</label>
                        <select name="id_kategori" class="form-select" id="kategori-edit" onchange="updateSubkategori('edit')" required>
                            <?php foreach ($kategori_arr as $k): ?>
                            <option value="<?php echo $k['id']; ?>" data-nama="<?php echo $k['nama_kategori']; ?>"><?php echo $k['nama_kategori']; ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Subkategori</label>
                        <select name="subkategori" class="form-select" id="subkategori-edit"></select>
                    </div>
                </div>
                <div class="form-row">
                    <div class="form-group">
                        <label class="form-label">Satuan *</label>
                        <select name="satuan" id="edit-satuan" class="form-select" required>
                            <option value="pcs">pcs</option>
                            <option value="unit">unit</option>
                            <option value="box">box</option>
                            <option value="lusin">lusin</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label class="form-label">Lokasi Rak</label>
                        <input type="text" name="lokasi_rak" id="edit-rak" class="form-input">
                    </div>
                </div>
                <div class="form-group">
                    <label class="form-label">Min. Stok</label>
                    <input type="number" name="stok_minimum" id="edit-stok-min" class="form-input" min="0">
                </div>
                <button type="submit" class="btn-submit">Simpan Perubahan</button>
                <button type="button" class="btn-cancel" onclick="closeModal('modal-edit')">Batal</button>
            </form>
        </div>
    </div>

    <!-- MODAL HAPUS -->
    <div class="modal-overlay" id="modal-hapus">
        <div class="confirm-modal">
            <div class="modal-handle"></div>
            <div class="confirm-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
            </div>
            <div class="confirm-title">Hapus Produk?</div>
            <div class="confirm-desc" id="hapus-desc">Produk ini akan dihapus permanen.</div>
            <form method="POST">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" id="hapus-id">
                <button type="submit" class="btn-danger">Ya, Hapus</button>
            </form>
            <button class="btn-cancel" onclick="closeModal('modal-hapus')">Batal</button>
        </div>
    </div>

    <!-- END CONTENT -->

</div>

<script>
const subkategoriData = {
    'Tas': ['Backpack', 'Duffle', 'Tote', 'Sling', 'Clutch'],
    'Pakaian': ['T-Shirt', 'Hoodie', 'Kemeja', 'Jaket', 'Celana'],
    'Sepatu': ['Sneakers', 'Boots', 'Sandal', 'Loafers', 'Heels'],
    'Aksesoris': ['Wallet', 'Belt', 'Hat', 'Watch', 'Scarf']
};

function updateSubkategori(type) {
    const katSelect = document.getElementById('kategori-' + type);
    const subSelect = document.getElementById('subkategori-' + type);
    const selectedOption = katSelect.options[katSelect.selectedIndex];
    const namaKategori = selectedOption.getAttribute('data-nama');
    const subs = subkategoriData[namaKategori] || [];

    subSelect.innerHTML = '<option value="">Pilih subkategori</option>';
    subs.forEach(s => {
        subSelect.innerHTML += `<option value="${s}">${s}</option>`;
    });
}

function openModal(id) {
    document.getElementById(id).classList.add('active');
}

function closeModal(id) {
    document.getElementById(id).classList.remove('active');
}

function openEdit(data) {
    document.getElementById('edit-id').value = data.id;
    document.getElementById('edit-kode').value = data.kode_barang;
    document.getElementById('edit-barcode').value = data.barcode || '';
    document.getElementById('edit-nama').value = data.nama_barang;
    document.getElementById('edit-rak').value = data.lokasi_rak || '';
    document.getElementById('edit-stok-min').value = data.stok_minimum;

    // set kategori
    const katSelect = document.getElementById('kategori-edit');
    katSelect.value = data.id_kategori;
    updateSubkategori('edit');

    // set subkategori
    setTimeout(() => {
        document.getElementById('subkategori-edit').value = data.subkategori || '';
    }, 50);

    // set satuan
    document.getElementById('edit-satuan').value = data.satuan;

    openModal('modal-edit');
}

function openDelete(id, nama) {
    document.getElementById('hapus-id').value = id;
    document.getElementById('hapus-desc').textContent = `Produk "${nama}" akan dihapus permanen dan tidak bisa dikembalikan.`;
    openModal('modal-hapus');
}

// tutup modal kalo klik overlay
document.querySelectorAll('.modal-overlay').forEach(overlay => {
    overlay.addEventListener('click', function(e) {
        if (e.target === this) closeModal(this.id);
    });
});

function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebar-overlay').classList.toggle('active');}
function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebar-overlay').classList.remove('active');}
</script>
</body>
</html>