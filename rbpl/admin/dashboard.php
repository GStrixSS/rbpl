<?php
require_once '../includes/auth.php';
if (!isLoggedIn() || $_SESSION['role'] != 'admin') { header("Location: ../login.php"); exit(); }

$total_produk = 0;
$r = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang");
if ($r) $total_produk = mysqli_fetch_assoc($r)['total'];

$stok_rendah = 0;
$r = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang WHERE stok <= stok_minimum");
if ($r) $stok_rendah = mysqli_fetch_assoc($r)['total'];

$barang_masuk_bulan = 0;
$r = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah), 0) as total FROM barang_masuk WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())");
if ($r) $barang_masuk_bulan = mysqli_fetch_assoc($r)['total'];

$barang_keluar_bulan = 0;
$r = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah), 0) as total FROM barang_keluar WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())");
if ($r) $barang_keluar_bulan = mysqli_fetch_assoc($r)['total'];

$chart_labels = []; $chart_masuk = []; $chart_keluar = [];
for ($i = 5; $i >= 0; $i--) {
    $bulan = date('Y-m', strtotime("-$i months"));
    $chart_labels[] = date('M', strtotime("-$i months"));
    $r = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) as total FROM barang_masuk WHERE DATE_FORMAT(tanggal,'%Y-%m')='$bulan'");
    $chart_masuk[] = $r ? (int)mysqli_fetch_assoc($r)['total'] : 0;
    $r = mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) as total FROM barang_keluar WHERE DATE_FORMAT(tanggal,'%Y-%m')='$bulan'");
    $chart_keluar[] = $r ? (int)mysqli_fetch_assoc($r)['total'] : 0;
}

$donut_labels = []; $donut_data = [];
$r = mysqli_query($conn, "SELECT k.nama_kategori, COALESCE(SUM(b.stok),0) as total FROM kategori k LEFT JOIN barang b ON b.id_kategori=k.id GROUP BY k.id,k.nama_kategori");
if ($r) { while ($row = mysqli_fetch_assoc($r)) { $donut_labels[] = $row['nama_kategori']; $donut_data[] = (int)$row['total']; } }

$aktivitas = [];
$r = mysqli_query($conn, "(SELECT bm.tanggal,'Barang Masuk' as jenis,b.nama_barang,bm.jumlah,u.username FROM barang_masuk bm JOIN barang b ON b.id=bm.id_barang JOIN users u ON u.id=bm.id_user ORDER BY bm.created_at DESC LIMIT 5) UNION ALL (SELECT bk.tanggal,'Barang Keluar' as jenis,b.nama_barang,bk.jumlah,u.username FROM barang_keluar bk JOIN barang b ON b.id=bk.id_barang JOIN users u ON u.id=bk.id_user ORDER BY bk.created_at DESC LIMIT 5) ORDER BY tanggal DESC LIMIT 5");
if ($r) { while ($row = mysqli_fetch_assoc($r)) $aktivitas[] = $row; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Dashboard - Mr. Mads</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',sans-serif;}
:root{--primary:#C89A2E;--primary-dark:#a87e20;--bg:#f0f2f5;--dark:#2d3748;--white:#fff;--gray-500:#6b7280;--gray-900:#111827;}
body{background:#1a202c;min-height:100vh;display:flex;justify-content:center;align-items:center;}
.phone-frame{width:390px;height:844px;background:var(--bg);border-radius:44px;border:6px solid #4a5568;box-shadow:0 32px 80px rgba(0,0,0,0.6);display:flex;flex-direction:column;overflow:hidden;position:relative;}
.phone-frame::before{content:'';position:absolute;top:0;left:50%;transform:translateX(-50%);width:110px;height:26px;background:#4a5568;border-radius:0 0 16px 16px;z-index:99;}
.topbar{background:var(--dark);padding:2rem 1.1rem 0.85rem;display:flex;align-items:center;justify-content:space-between;flex-shrink:0;gap:0.75rem;}
.topbar-left{flex:1;min-width:0;}
.topbar-left .greeting{font-size:0.72rem;color:#a0aec0;}
.topbar-left .page-title{font-size:0.95rem;font-weight:700;color:#fff;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;}
.topbar-right{display:flex;align-items:center;gap:0.5rem;flex-shrink:0;}
.avatar{width:34px;height:34px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.82rem;font-weight:700;color:#fff;flex-shrink:0;}
.content{flex:1;overflow-y:auto;padding:1rem;padding-bottom:1.5rem;scrollbar-width:none;}
.content::-webkit-scrollbar{display:none;}
.stat-grid{display:grid;grid-template-columns:1fr 1fr;gap:0.65rem;margin-bottom:1rem;}
.stat-card{background:var(--white);border-radius:14px;padding:0.9rem;display:flex;align-items:center;justify-content:space-between;box-shadow:0 1px 4px rgba(0,0,0,0.06);}
.stat-label{font-size:0.68rem;color:var(--gray-500);margin-bottom:0.25rem;line-height:1.3;}
.stat-value{font-size:1.35rem;font-weight:700;color:var(--gray-900);}
.stat-icon{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.stat-icon svg{width:18px;height:18px;}
.icon-blue{background:#dbeafe;}.icon-blue svg{stroke:#2563eb;}
.icon-red{background:#fee2e2;}.icon-red svg{stroke:#ef4444;}
.icon-green{background:#d1fae5;}.icon-green svg{stroke:#10b981;}
.icon-yellow{background:#fef3c7;}.icon-yellow svg{stroke:#d97706;}
.card{background:var(--white);border-radius:14px;padding:1rem;box-shadow:0 1px 4px rgba(0,0,0,0.06);margin-bottom:0.85rem;}
.card-title{font-size:0.875rem;font-weight:700;color:var(--gray-900);margin-bottom:0.15rem;}
.card-sub{font-size:0.72rem;color:var(--primary);margin-bottom:0.85rem;}
.empty-state{text-align:center;padding:1.5rem 1rem;color:#9ca3af;font-size:0.8rem;}
.empty-state svg{width:36px;height:36px;stroke:#d1d5db;margin-bottom:0.5rem;}
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
thead tr th{font-size:0.7rem;font-weight:600;color:var(--gray-500);padding:0.4rem 0.5rem;border-bottom:1px solid #e5e7eb;text-align:left;white-space:nowrap;}
tbody tr td{padding:0.55rem 0.5rem;font-size:0.75rem;color:#374151;border-bottom:1px solid #f3f4f6;white-space:nowrap;}
tbody tr:last-child td{border-bottom:none;}
.badge{display:inline-block;padding:0.15rem 0.5rem;border-radius:20px;font-size:0.68rem;font-weight:600;}
.badge-green{background:#d1fae5;color:#065f46;}
.badge-red{background:#fee2e2;color:#991b1b;}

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

@media(max-width:430px){body{background:var(--bg);align-items:flex-start;}.phone-frame{width:100%;height:100vh;border-radius:0;border:none;box-shadow:none;}.phone-frame::before{display:none;}.topbar{padding-top:1.25rem;}}
</style>
</head>
<body>
<div class="phone-frame">

<div class="topbar">
    <button class="hamburger-btn" onclick="toggleSidebar()">
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="#fff"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
    </button>
    <div class="topbar-left">
        <div class="greeting">Selamat Datang,</div>
        <div class="page-title"><?php echo htmlspecialchars($_SESSION['username']); ?> 👋</div>
    </div>
    <div class="topbar-right">
        <div class="avatar"><?php echo strtoupper(substr($_SESSION['username'],0,1)); ?></div>
    </div>
</div>

<!-- SIDEBAR OVERLAY -->
<div class="sidebar-overlay" id="sidebar-overlay" onclick="closeSidebar()"></div>

<!-- SIDEBAR -->
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-logo">
            <div class="logo-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="#fff"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
            </div>
            <div><div class="sidebar-brand">Mr. Mads</div><div class="sidebar-sub">WAREHOUSE SYSTEM</div></div>
        </div>
        <button class="sidebar-close" onclick="closeSidebar()">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="#718096"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
        </button>
    </div>
    <div class="sidebar-user">
        <div class="sidebar-avatar"><?php echo strtoupper(substr($_SESSION['username'],0,1)); ?></div>
        <div><div class="sidebar-username"><?php echo htmlspecialchars($_SESSION['username']); ?></div><div class="sidebar-role"><?php echo $_SESSION['role']=='admin'?'Admin':'Manajer'; ?></div></div>
    </div>
    <div class="sidebar-menu">
        <div class="menu-section-label">MENU UTAMA</div>
        <a href="dashboard.php" class="sidebar-item active">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
            Dashboard
        </a>
        <a href="inventaris.php" class="sidebar-item">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
            Inventaris
        </a>
        <a href="barang_masuk.php" class="sidebar-item">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg>
            Barang Masuk
        </a>
        <a href="barang_keluar.php" class="sidebar-item">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
            Barang Keluar
        </a>
        <div class="menu-section-label" style="margin-top:0.75rem;">MANAJEMEN</div>
        <a href="stok_opname.php" class="sidebar-item">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M11.35 3.836c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m8.9-4.414c.376.023.75.05 1.124.08 1.131.094 1.976 1.057 1.976 2.192V16.5A2.25 2.25 0 0118 18.75h-2.25m-7.5-10.5H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V18.75m-7.5-10.5h6.375c.621 0 1.125.504 1.125 1.125v9.375"/></svg>
            Stok Opname
        </a>
        <a href="laporan.php" class="sidebar-item">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
            Laporan
        </a>
    </div>
    <div class="sidebar-footer">
        <a href="../logout.php" class="sidebar-logout">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15m3 0l3-3m0 0l-3-3m3 3H9"/></svg>
            Keluar
        </a>
    </div>
</div>

<div class="content">
    <div class="stat-grid">
        <div class="stat-card">
            <div><div class="stat-label">Total Produk<br>di Gudang</div><div class="stat-value"><?php echo number_format($total_produk); ?></div></div>
            <div class="stat-icon icon-blue"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg></div>
        </div>
        <div class="stat-card">
            <div><div class="stat-label">Stok Rendah</div><div class="stat-value" style="color:<?php echo $stok_rendah>0?'#ef4444':'#111827';?>"><?php echo number_format($stok_rendah); ?></div></div>
            <div class="stat-icon icon-red"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg></div>
        </div>
        <div class="stat-card">
            <div><div class="stat-label">Barang Masuk<br>Bulan Ini</div><div class="stat-value"><?php echo number_format($barang_masuk_bulan); ?></div></div>
            <div class="stat-icon icon-green"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18L9 11.25l4.306 4.307a11.95 11.95 0 015.814-5.519l2.74-1.22m0 0l-5.94-2.28m5.94 2.28l-2.28 5.941"/></svg></div>
        </div>
        <div class="stat-card">
            <div><div class="stat-label">Barang Keluar<br>Bulan Ini</div><div class="stat-value"><?php echo number_format($barang_keluar_bulan); ?></div></div>
            <div class="stat-icon icon-yellow"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6L9 12.75l4.286-4.286a11.948 11.948 0 014.306 6.43l.776 2.898m0 0l3.182-5.511m-3.182 5.51l-5.511-3.181"/></svg></div>
        </div>
    </div>

    <div class="card">
        <div class="card-title">Barang Masuk vs Barang Keluar</div>
        <div class="card-sub">6 Bulan Terakhir</div>
        <?php if(array_sum($chart_masuk)==0 && array_sum($chart_keluar)==0): ?>
        <div class="empty-state"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75z"/></svg><p>Belum ada data transaksi</p></div>
        <?php else: ?><canvas id="lineChart" height="120"></canvas><?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title">Stok per Kategori</div>
        <div class="card-sub">Distribusi Stok Saat Ini</div>
        <?php if(array_sum($donut_data)==0): ?>
        <div class="empty-state"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg><p>Belum ada data barang</p></div>
        <?php else: ?><canvas id="donutChart" height="140"></canvas><div id="donut-legend" style="display:flex;flex-wrap:wrap;gap:0.5rem;margin-top:0.6rem;justify-content:center;font-size:0.72rem;color:#374151;"></div><?php endif; ?>
    </div>

    <div class="card">
        <div class="card-title">Aktivitas Terbaru</div>
        <div class="card-sub">Transaksi 7 hari terakhir</div>
        <?php if(empty($aktivitas)): ?>
        <div class="empty-state"><svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h3.75M9 15h3.75M9 18h3.75m3 .75H18a2.25 2.25 0 002.25-2.25V6.108c0-1.135-.845-2.098-1.976-2.192a48.424 48.424 0 00-1.123-.08m-5.801 0c-.065.21-.1.433-.1.664 0 .414.336.75.75.75h4.5a.75.75 0 00.75-.75 2.25 2.25 0 00-.1-.664m-5.8 0A2.251 2.251 0 0113.5 2.25H15c1.012 0 1.867.668 2.15 1.586m-5.8 0c-.376.023-.75.05-1.124.08C9.095 4.01 8.25 4.973 8.25 6.108V8.25m0 0H4.875c-.621 0-1.125.504-1.125 1.125v11.25c0 .621.504 1.125 1.125 1.125h9.75c.621 0 1.125-.504 1.125-1.125V9.375c0-.621-.504-1.125-1.125-1.125H8.25z"/></svg><p>Belum ada aktivitas transaksi</p></div>
        <?php else: ?>
        <div class="table-wrap"><table><thead><tr><th>Tanggal</th><th>Jenis</th><th>Produk</th><th>Jml</th></tr></thead><tbody>
        <?php foreach($aktivitas as $a): ?>
        <tr><td><?php echo date('d/m',strtotime($a['tanggal']));?></td><td><span class="badge <?php echo $a['jenis']=='Barang Masuk'?'badge-green':'badge-red';?>"><?php echo $a['jenis']=='Barang Masuk'?'Masuk':'Keluar';?></span></td><td><?php echo htmlspecialchars($a['nama_barang']);?></td><td><?php echo $a['jumlah'];?></td></tr>
        <?php endforeach; ?>
        </tbody></table></div>
        <?php endif; ?>
    </div>
</div>

<script>
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebar-overlay').classList.toggle('active');}
function closeSidebar(){document.getElementById('sidebar').classList.remove('open');document.getElementById('sidebar-overlay').classList.remove('active');}

<?php if(array_sum($chart_masuk)>0||array_sum($chart_keluar)>0): ?>
new Chart(document.getElementById('lineChart').getContext('2d'),{type:'line',data:{labels:<?php echo json_encode($chart_labels);?>,datasets:[{label:'Barang Masuk',data:<?php echo json_encode($chart_masuk);?>,borderColor:'#C89A2E',backgroundColor:'rgba(200,154,46,0.08)',borderWidth:2,pointBackgroundColor:'#C89A2E',pointRadius:3,tension:0.4,fill:true},{label:'Barang Keluar',data:<?php echo json_encode($chart_keluar);?>,borderColor:'#7c3aed',backgroundColor:'rgba(124,58,237,0.06)',borderWidth:2,pointBackgroundColor:'#7c3aed',pointRadius:3,tension:0.4,fill:true}]},options:{responsive:true,plugins:{legend:{position:'bottom',labels:{font:{size:10},boxWidth:10}}},scales:{y:{beginAtZero:true,grid:{color:'#f3f4f6'},ticks:{font:{size:9}}},x:{grid:{display:false},ticks:{font:{size:9}}}}}});
<?php endif; ?>
<?php if(array_sum($donut_data)>0): ?>
const donutColors=['#C89A2E','#7c3aed','#06b6d4','#10b981','#f59e0b','#ef4444'];
const donutLabels=<?php echo json_encode($donut_labels);?>;
new Chart(document.getElementById('donutChart').getContext('2d'),{type:'doughnut',data:{labels:donutLabels,datasets:[{data:<?php echo json_encode($donut_data);?>,backgroundColor:donutColors,borderWidth:0,hoverOffset:5}]},options:{responsive:true,cutout:'65%',plugins:{legend:{display:false}}}});
const legend=document.getElementById('donut-legend');
donutLabels.forEach((label,i)=>{legend.innerHTML+=`<span style="display:flex;align-items:center;gap:3px;"><span style="width:9px;height:9px;border-radius:50%;background:${donutColors[i]};display:inline-block;"></span>${label}</span>`;});
<?php endif; ?>
</script>
</div>
</body>
</html>