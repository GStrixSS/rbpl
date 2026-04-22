<?php
require_once '../includes/auth.php';

if (!isLoggedIn() || $_SESSION['role'] != 'admin') {
    header("Location: ../login.php");
    exit();
}

$message = '';
$message_type = '';

// ===== HANDLE ACTIONS =====
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action'])) {

    // TAMBAH BARANG MASUK
    if ($_POST['action'] == 'tambah') {
        $id_barang    = (int)$_POST['id_barang'];
        $jumlah       = (int)$_POST['jumlah'];
        $tanggal      = mysqli_real_escape_string($conn, trim($_POST['tanggal']));
        $keterangan   = mysqli_real_escape_string($conn, trim($_POST['keterangan']));
        $id_user      = (int)$_SESSION['user_id'];

        if ($id_barang <= 0 || $jumlah <= 0 || empty($tanggal)) {
            $message = "Semua field wajib diisi dengan benar!";
            $message_type = "error";
        } else {
            // Insert ke barang_masuk
            $sql = "INSERT INTO barang_masuk (id_barang, jumlah, tanggal, keterangan, id_user)
                    VALUES ($id_barang, $jumlah, '$tanggal', '$keterangan', $id_user)";
            if (mysqli_query($conn, $sql)) {
                // Update stok barang
                mysqli_query($conn, "UPDATE barang SET stok = stok + $jumlah WHERE id = $id_barang");
                $message = "Barang masuk berhasil dicatat!";
                $message_type = "success";
            } else {
                $message = "Gagal menyimpan data: " . mysqli_error($conn);
                $message_type = "error";
            }
        }
    }

    // HAPUS BARANG MASUK
    if ($_POST['action'] == 'hapus') {
        $id = (int)$_POST['id'];
        // Ambil data dulu untuk rollback stok
        $r = mysqli_query($conn, "SELECT id_barang, jumlah FROM barang_masuk WHERE id=$id");
        if ($row = mysqli_fetch_assoc($r)) {
            mysqli_query($conn, "DELETE FROM barang_masuk WHERE id=$id");
            // Rollback stok
            mysqli_query($conn, "UPDATE barang SET stok = stok - {$row['jumlah']} WHERE id = {$row['id_barang']}");
            $message = "Data berhasil dihapus dan stok dikembalikan!";
            $message_type = "success";
        } else {
            $message = "Data tidak ditemukan!";
            $message_type = "error";
        }
    }
}

// ===== AMBIL DATA =====
$search       = isset($_GET['search']) ? trim($_GET['search']) : '';
$filter_tgl1  = isset($_GET['tgl1']) ? trim($_GET['tgl1']) : '';
$filter_tgl2  = isset($_GET['tgl2']) ? trim($_GET['tgl2']) : '';
$page         = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$per_page     = 8;
$offset       = ($page - 1) * $per_page;

$where = "WHERE 1=1";
if ($search) {
    $s = mysqli_real_escape_string($conn, $search);
    $where .= " AND (b.nama_barang LIKE '%$s%' OR b.kode_barang LIKE '%$s%')";
}
if ($filter_tgl1) $where .= " AND bm.tanggal >= '" . mysqli_real_escape_string($conn, $filter_tgl1) . "'";
if ($filter_tgl2) $where .= " AND bm.tanggal <= '" . mysqli_real_escape_string($conn, $filter_tgl2) . "'";

// Total untuk pagination
$total_r = mysqli_query($conn, "SELECT COUNT(*) as total FROM barang_masuk bm JOIN barang b ON b.id=bm.id_barang $where");
$total_data = mysqli_fetch_assoc($total_r)['total'];
$total_page = max(1, ceil($total_data / $per_page));

// List transaksi
$list = mysqli_query($conn, "
    SELECT bm.*, b.nama_barang, b.kode_barang, b.satuan, u.username
    FROM barang_masuk bm
    JOIN barang b ON b.id = bm.id_barang
    JOIN users u ON u.id = bm.id_user
    $where
    ORDER BY bm.created_at DESC
    LIMIT $per_page OFFSET $offset
");

// Stat cards
$stat_total = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as v FROM barang_masuk"))['v'];
$stat_bulan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) as v FROM barang_masuk WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())"))['v'];
$stat_bulan_lalu = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COALESCE(SUM(jumlah),0) as v FROM barang_masuk WHERE MONTH(tanggal)=MONTH(DATE_SUB(NOW(),INTERVAL 1 MONTH)) AND YEAR(tanggal)=YEAR(DATE_SUB(NOW(),INTERVAL 1 MONTH))"))['v'];
$stat_hari = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) as v FROM barang_masuk WHERE DATE(tanggal)=CURDATE()"))['v'];
$stat_item_bulan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(DISTINCT id_barang) as v FROM barang_masuk WHERE MONTH(tanggal)=MONTH(NOW()) AND YEAR(tanggal)=YEAR(NOW())"))['v'];

// Hitung persentase perubahan bulan ini vs bulan lalu
$pct = $stat_bulan_lalu > 0 ? round((($stat_bulan - $stat_bulan_lalu) / $stat_bulan_lalu) * 100) : 0;
$pct_sign = $pct >= 0 ? '+' : '';

// Dropdown barang untuk form
$barang_list = mysqli_query($conn, "SELECT id, kode_barang, nama_barang, stok, satuan FROM barang ORDER BY nama_barang");
$barang_arr = [];
while ($b = mysqli_fetch_assoc($barang_list)) $barang_arr[] = $b;
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
<title>Barang Masuk - Mr. Mads</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Inter',sans-serif;}
:root{
    --primary:#C89A2E;--primary-dark:#a87e20;--primary-light:#fef3c7;
    --bg:#f0f2f5;--dark:#2d3748;--white:#fff;
    --gray-100:#f3f4f6;--gray-200:#e5e7eb;--gray-400:#9ca3af;
    --gray-500:#6b7280;--gray-700:#374151;--gray-900:#111827;
    --success:#10b981;--danger:#ef4444;--warning:#f59e0b;--info:#3b82f6;
}
body{background:#1a202c;min-height:100vh;display:flex;justify-content:center;align-items:center;}

/* PHONE FRAME */
.phone-frame{
    width:390px;height:844px;
    background:var(--bg);border-radius:44px;
    border:6px solid #4a5568;
    box-shadow:0 32px 80px rgba(0,0,0,0.6);
    display:flex;flex-direction:column;
    overflow:hidden;position:relative;
}
.phone-frame::before{
    content:'';position:absolute;top:0;left:50%;transform:translateX(-50%);
    width:110px;height:26px;background:#4a5568;
    border-radius:0 0 16px 16px;z-index:99;
}

/* TOPBAR */
.topbar{
    background:var(--dark);padding:2rem 1.1rem 0.85rem;
    display:flex;align-items:center;justify-content:space-between;
    flex-shrink:0;gap:0.75rem;
}
.topbar-left{flex:1;min-width:0;}
.topbar-left .page-label{font-size:0.68rem;color:#a0aec0;}
.topbar-left .page-title{font-size:1rem;font-weight:700;color:#fff;}
.topbar-right{display:flex;align-items:center;gap:0.6rem;flex-shrink:0;}
.icon-btn{width:34px;height:34px;background:rgba(255,255,255,0.1);border-radius:50%;display:flex;align-items:center;justify-content:center;cursor:pointer;border:none;}
.icon-btn svg{width:16px;height:16px;stroke:#fff;}
.hamburger-btn{width:34px;height:34px;background:rgba(255,255,255,0.1);border-radius:8px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;}
.hamburger-btn svg{width:18px;height:18px;stroke:#fff;}
.avatar{width:34px;height:34px;background:var(--primary);border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:0.82rem;font-weight:700;color:#fff;}

/* CONTENT */
.content{flex:1;overflow-y:auto;padding:1rem;padding-bottom:1.5rem;scrollbar-width:none;}
.content::-webkit-scrollbar{display:none;}

/* PAGE HEADER */
.page-header{margin-bottom:1rem;}
.breadcrumb{font-size:0.68rem;color:var(--gray-400);margin-bottom:0.3rem;}
.breadcrumb span{color:var(--primary);}
.page-header h2{font-size:1.1rem;font-weight:700;color:var(--gray-900);}
.page-header p{font-size:0.75rem;color:var(--gray-500);margin-top:0.15rem;}

/* STAT CARDS */
.stat-grid{display:grid;grid-template-columns:1fr 1fr;gap:0.65rem;margin-bottom:1rem;}
.stat-card{background:var(--white);border-radius:14px;padding:0.85rem;display:flex;align-items:center;justify-content:space-between;box-shadow:0 1px 4px rgba(0,0,0,0.06);}
.stat-info{}
.stat-label{font-size:0.68rem;color:var(--gray-500);margin-bottom:0.2rem;line-height:1.3;}
.stat-value{font-size:1.3rem;font-weight:700;color:var(--gray-900);}
.stat-sub{font-size:0.65rem;margin-top:0.15rem;}
.stat-sub.up{color:var(--success);}
.stat-sub.down{color:var(--danger);}
.stat-sub.neutral{color:var(--gray-400);}
.stat-icon{width:36px;height:36px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;}
.stat-icon svg{width:17px;height:17px;}
.icon-blue{background:#dbeafe;}.icon-blue svg{stroke:var(--info);}
.icon-green{background:#d1fae5;}.icon-green svg{stroke:var(--success);}
.icon-orange{background:#ffedd5;}.icon-orange svg{stroke:#ea580c;}
.icon-purple{background:#ede9fe;}.icon-purple svg{stroke:#7c3aed;}

/* TOOLBAR */
.toolbar{display:flex;gap:0.5rem;margin-bottom:0.75rem;align-items:center;}
.search-wrap{position:relative;flex:1;}
.search-wrap svg{position:absolute;left:0.65rem;top:50%;transform:translateY(-50%);width:14px;height:14px;stroke:var(--gray-400);}
.search-input{width:100%;padding:0.6rem 0.65rem 0.6rem 2rem;border:1.5px solid var(--gray-200);border-radius:10px;background:var(--white);font-size:0.78rem;color:var(--gray-900);outline:none;transition:border-color 0.2s;}
.search-input:focus{border-color:var(--primary);}
.btn-primary{display:flex;align-items:center;gap:0.35rem;padding:0.6rem 0.85rem;background:var(--primary);color:#fff;border:none;border-radius:10px;font-size:0.78rem;font-weight:600;cursor:pointer;white-space:nowrap;flex-shrink:0;}
.btn-primary svg{width:14px;height:14px;stroke:#fff;}

/* FILTER ROW */
.filter-row{display:flex;gap:0.5rem;margin-bottom:0.85rem;}
.filter-date{flex:1;padding:0.55rem 0.6rem;border:1.5px solid var(--gray-200);border-radius:8px;background:var(--white);font-size:0.75rem;color:var(--gray-700);outline:none;}
.filter-date:focus{border-color:var(--primary);}
.btn-filter{padding:0.55rem 0.75rem;background:var(--dark);color:#fff;border:none;border-radius:8px;font-size:0.75rem;font-weight:600;cursor:pointer;}
.btn-reset{padding:0.55rem 0.6rem;background:var(--gray-100);color:var(--gray-700);border:1.5px solid var(--gray-200);border-radius:8px;font-size:0.75rem;cursor:pointer;}

/* TABLE CARD */
.table-card{background:var(--white);border-radius:14px;box-shadow:0 1px 4px rgba(0,0,0,0.06);overflow:hidden;margin-bottom:0.85rem;}
.table-header{padding:0.85rem 1rem 0.7rem;border-bottom:1px solid var(--gray-100);display:flex;align-items:center;justify-content:space-between;}
.table-title{font-size:0.85rem;font-weight:700;color:var(--gray-900);}
.table-count{font-size:0.72rem;color:var(--gray-500);}
.table-wrap{overflow-x:auto;}
table{width:100%;border-collapse:collapse;}
thead tr th{
    font-size:0.68rem;font-weight:600;color:var(--gray-500);
    padding:0.55rem 0.75rem;background:var(--gray-100);
    text-align:left;white-space:nowrap;
}
tbody tr td{
    padding:0.65rem 0.75rem;font-size:0.75rem;color:var(--gray-700);
    border-bottom:1px solid var(--gray-100);
}
tbody tr:last-child td{border-bottom:none;}
tbody tr:hover{background:#fafbfc;}
.td-nama{max-width:100px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;}
.td-kode{font-size:0.7rem;color:var(--gray-400);}

/* BADGE */
.badge{display:inline-block;padding:0.2rem 0.55rem;border-radius:20px;font-size:0.67rem;font-weight:600;}
.badge-green{background:#d1fae5;color:#065f46;}
.badge-blue{background:#dbeafe;color:#1e40af;}
.badge-orange{background:#ffedd5;color:#c2410c;}

/* ACTION BUTTONS */
.btn-del{width:26px;height:26px;background:#fee2e2;border:none;border-radius:7px;display:flex;align-items:center;justify-content:center;cursor:pointer;}
.btn-del svg{width:13px;height:13px;stroke:#ef4444;}

/* PAGINATION */
.pagination{display:flex;align-items:center;justify-content:space-between;padding:0.75rem 1rem;background:var(--white);border-radius:12px;box-shadow:0 1px 4px rgba(0,0,0,0.06);}
.pg-info{font-size:0.72rem;color:var(--gray-500);}
.pg-btns{display:flex;gap:0.35rem;}
.pg-btn{width:28px;height:28px;border-radius:7px;border:1.5px solid var(--gray-200);background:var(--white);font-size:0.75rem;font-weight:600;cursor:pointer;display:flex;align-items:center;justify-content:center;color:var(--gray-700);text-decoration:none;}
.pg-btn.active{background:var(--primary);border-color:var(--primary);color:#fff;}
.pg-btn.disabled{opacity:0.4;cursor:not-allowed;}
.pg-btn svg{width:13px;height:13px;stroke:var(--gray-700);}

/* EMPTY STATE */
.empty-state{text-align:center;padding:2rem 1rem;}
.empty-state svg{width:40px;height:40px;stroke:#d1d5db;margin-bottom:0.6rem;}
.empty-state p{font-size:0.8rem;color:var(--gray-400);}

/* TOAST */
.toast{
    position:absolute;top:75px;left:1rem;right:1rem;
    padding:0.75rem 1rem;border-radius:10px;
    font-size:0.8rem;font-weight:600;z-index:300;
    animation:slideDown 0.3s ease;
}
.toast-success{background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;}
.toast-error{background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;}
@keyframes slideDown{from{opacity:0;transform:translateY(-10px);}to{opacity:1;transform:translateY(0);}}

/* SIDEBAR OVERLAY */
.sidebar-overlay{position:absolute;inset:0;background:rgba(0,0,0,0.5);z-index:150;display:none;backdrop-filter:blur(2px);}
.sidebar-overlay.active{display:block;}
.sidebar{
    position:absolute;top:0;left:0;bottom:0;width:78%;
    background:#2d3748;z-index:200;
    display:flex;flex-direction:column;
    transform:translateX(-100%);transition:transform 0.3s cubic-bezier(0.4,0,0.2,1);
    border-radius:0 24px 24px 0;overflow:hidden;
}
.sidebar.open{transform:translateX(0);}
.sidebar-header{
    padding:2.5rem 1.1rem 1rem;
    display:flex;align-items:center;justify-content:space-between;
    border-bottom:1px solid rgba(255,255,255,0.08);flex-shrink:0;
}
.sidebar-logo{display:flex;align-items:center;gap:0.75rem;}
.logo-icon{width:42px;height:42px;background:var(--primary);border-radius:12px;display:flex;align-items:center;justify-content:center;}
.logo-icon svg{width:22px;height:22px;stroke:#fff;}
.sidebar-brand{font-size:1rem;font-weight:700;color:#fff;}
.sidebar-sub{font-size:0.62rem;color:#a0aec0;}
.sidebar-close{width:30px;height:30px;background:rgba(255,255,255,0.08);border-radius:8px;border:none;cursor:pointer;display:flex;align-items:center;justify-content:center;}
.sidebar-close svg{width:16px;height:16px;stroke:#fff;}
.sidebar-role{margin:1rem 1.1rem;background:rgba(200,154,46,0.15);border:1px solid rgba(200,154,46,0.3);border-radius:10px;padding:0.6rem 0.8rem;}
.sidebar-role .role-label{font-size:0.62rem;color:rgba(200,154,46,0.7);text-transform:uppercase;letter-spacing:0.08em;}
.sidebar-role .role-name{font-size:0.85rem;font-weight:700;color:var(--primary);}
.sidebar-nav{flex:1;overflow-y:auto;padding:0.5rem 0.7rem;scrollbar-width:none;}
.sidebar-nav::-webkit-scrollbar{display:none;}
.nav-section-label{font-size:0.62rem;font-weight:600;color:#718096;text-transform:uppercase;letter-spacing:0.08em;padding:0.8rem 0.5rem 0.4rem;}
.nav-item{display:flex;align-items:center;gap:0.75rem;padding:0.7rem 0.85rem;border-radius:12px;text-decoration:none;color:#a0aec0;font-size:0.875rem;font-weight:500;transition:all 0.2s;margin-bottom:0.15rem;}
.nav-item:hover{background:rgba(255,255,255,0.06);color:#fff;}
.nav-item.active{background:rgba(200,154,46,0.18);color:var(--primary);}
.nav-item svg{width:18px;height:18px;flex-shrink:0;}
.sidebar-footer{padding:1rem 1.1rem;border-top:1px solid rgba(255,255,255,0.08);}
.nav-logout{display:flex;align-items:center;gap:0.75rem;padding:0.7rem 0.85rem;border-radius:12px;color:#fc8181;font-size:0.875rem;font-weight:500;cursor:pointer;text-decoration:none;border:none;background:none;width:100%;}
.nav-logout:hover{background:rgba(252,129,129,0.1);}
.nav-logout svg{width:18px;height:18px;stroke:#fc8181;}

/* MODAL */
.modal-overlay{position:absolute;inset:0;background:rgba(0,0,0,0.55);z-index:250;display:none;align-items:flex-end;justify-content:center;backdrop-filter:blur(2px);}
.modal-overlay.active{display:flex;}
.modal{
    background:var(--white);width:100%;border-radius:24px 24px 0 0;
    padding:1.5rem 1.25rem 2rem;
    animation:slideUp 0.3s ease;
    max-height:85%;overflow-y:auto;
}
.modal::-webkit-scrollbar{display:none;}
@keyframes slideUp{from{transform:translateY(40px);opacity:0;}to{transform:translateY(0);opacity:1;}}
.modal-handle{width:40px;height:4px;background:var(--gray-200);border-radius:2px;margin:0 auto 1.25rem;}
.modal-title{font-size:1rem;font-weight:700;color:var(--gray-900);margin-bottom:0.25rem;}
.modal-sub{font-size:0.78rem;color:var(--gray-500);margin-bottom:1.25rem;}
.form-group{margin-bottom:1rem;}
.form-group label{display:block;font-size:0.8rem;font-weight:600;color:var(--gray-700);margin-bottom:0.4rem;}
.form-group label span{color:var(--danger);}
.form-control{
    width:100%;padding:0.7rem 0.9rem;
    border:1.5px solid var(--gray-200);border-radius:10px;
    font-size:0.85rem;color:var(--gray-900);background:var(--white);outline:none;
    transition:border-color 0.2s;
}
.form-control:focus{border-color:var(--primary);box-shadow:0 0 0 3px rgba(200,154,46,0.1);}
select.form-control{appearance:none;background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='12' height='12' viewBox='0 0 24 24' fill='none' stroke='%236b7280' stroke-width='2'%3E%3Cpath d='M6 9l6 6 6-6'/%3E%3C/svg%3E");background-repeat:no-repeat;background-position:right 0.8rem center;}
.stok-hint{font-size:0.72rem;color:var(--gray-400);margin-top:0.3rem;}
.stok-hint.low{color:var(--danger);}
.modal-actions{display:flex;gap:0.75rem;margin-top:1.25rem;}
.btn-cancel{flex:1;padding:0.75rem;background:var(--gray-100);color:var(--gray-700);border:none;border-radius:12px;font-size:0.875rem;font-weight:600;cursor:pointer;}
.btn-submit{flex:2;padding:0.75rem;background:var(--primary);color:#fff;border:none;border-radius:12px;font-size:0.875rem;font-weight:700;cursor:pointer;box-shadow:0 4px 10px rgba(200,154,46,0.3);}

/* KONFIRMASI HAPUS */
.confirm-overlay{position:absolute;inset:0;background:rgba(0,0,0,0.55);z-index:300;display:none;align-items:center;justify-content:center;padding:1.5rem;}
.confirm-overlay.active{display:flex;}
.confirm-card{background:var(--white);border-radius:20px;padding:1.5rem;width:100%;animation:fadeIn 0.2s ease;}
@keyframes fadeIn{from{opacity:0;transform:scale(0.95);}to{opacity:1;transform:scale(1);}}
.confirm-icon{width:52px;height:52px;background:#fee2e2;border-radius:50%;display:flex;align-items:center;justify-content:center;margin:0 auto 1rem;}
.confirm-icon svg{width:24px;height:24px;stroke:#ef4444;}
.confirm-title{font-size:0.95rem;font-weight:700;color:var(--gray-900);text-align:center;margin-bottom:0.4rem;}
.confirm-text{font-size:0.8rem;color:var(--gray-500);text-align:center;margin-bottom:1.25rem;line-height:1.5;}
.confirm-actions{display:flex;gap:0.65rem;}
.btn-cancel-sm{flex:1;padding:0.7rem;background:var(--gray-100);color:var(--gray-700);border:none;border-radius:10px;font-size:0.85rem;font-weight:600;cursor:pointer;}
.btn-danger{flex:1;padding:0.7rem;background:#ef4444;color:#fff;border:none;border-radius:10px;font-size:0.85rem;font-weight:700;cursor:pointer;}

@media(max-width:430px){
    body{background:var(--dark);align-items:flex-start;}
    .phone-frame{width:100%;height:100vh;border-radius:0;border:none;box-shadow:none;}
    .phone-frame::before{display:none;}
}
</style>
</head>
<body>
<div class="phone-frame">

    <!-- TOAST -->
    <?php if ($message): ?>
    <div class="toast toast-<?php echo $message_type; ?>" id="toast">
        <?php echo htmlspecialchars($message); ?>
    </div>
    <script>setTimeout(() => { const t = document.getElementById('toast'); if(t) t.remove(); }, 3500);</script>
    <?php endif; ?>

    <!-- SIDEBAR OVERLAY -->
    <div class="sidebar-overlay" id="sidebarOverlay" onclick="closeSidebar()"></div>

    <!-- SIDEBAR -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <div class="sidebar-logo">
                <div class="logo-icon">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                </div>
                <div>
                    <div class="sidebar-brand">Mr. Mads</div>
                    <div class="sidebar-sub">WAREHOUSE SYSTEM</div>
                </div>
            </div>
            <button class="sidebar-close" onclick="closeSidebar()">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="sidebar-role">
            <div class="role-label">Role</div>
            <div class="role-name">Admin Gudang</div>
        </div>
        <div class="sidebar-nav">
            <div class="nav-section-label">Menu Utama</div>
            <a href="dashboard.php" class="nav-item">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 13.125C3 12.504 3.504 12 4.125 12h2.25c.621 0 1.125.504 1.125 1.125v6.75C7.5 20.496 6.996 21 6.375 21h-2.25A1.125 1.125 0 013 19.875v-6.75zM9.75 8.625c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125v11.25c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V8.625zM16.5 4.125c0-.621.504-1.125 1.125-1.125h2.25C20.496 3 21 3.504 21 4.125v15.75c0 .621-.504 1.125-1.125 1.125h-2.25a1.125 1.125 0 01-1.125-1.125V4.125z"/></svg>
                Dashboard
            </a>
            <a href="inventaris.php" class="nav-item">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                Inventaris
            </a>
            <a href="barang_masuk.php" class="nav-item active">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                Barang Masuk
            </a>
            <a href="barang_keluar.php" class="nav-item">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 7.5m0 0L7.5 12M12 7.5V21"/></svg>
                Barang Keluar
            </a>
            <a href="stok_opname.php" class="nav-item">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Stok Opname
            </a>
            <a href="laporan.php" class="nav-item">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 00-3.375-3.375h-1.5A1.125 1.125 0 0113.5 7.125v-1.5a3.375 3.375 0 00-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 00-9-9z"/></svg>
                Laporan
            </a>
        </div>
        <div class="sidebar-footer">
            <a href="../logout.php" class="nav-logout">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>
                Keluar
            </a>
        </div>
    </nav>

    <!-- TOPBAR -->
    <div class="topbar">
        <button class="hamburger-btn" onclick="openSidebar()">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5"/></svg>
        </button>
        <div class="topbar-left" style="padding-left:0.6rem;">
            <div class="page-label">Barang Masuk / Penerimaan Barang</div>
            <div class="page-title">Barang Masuk</div>
        </div>
        <div class="topbar-right">
            <button class="icon-btn">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
            </button>
            <div class="avatar"><?php echo strtoupper(substr($_SESSION['username'] ?? 'A', 0, 1)); ?></div>
        </div>
    </div>

    <!-- CONTENT -->
    <div class="content">

        <!-- PAGE HEADER -->
        <div class="page-header">
            <div class="breadcrumb">Barang Masuk / <span>Penerimaan Barang</span></div>
            <h2>Barang Masuk</h2>
            <p>Kelola dan pantau penerimaan barang dari supplier</p>
        </div>

        <!-- STAT CARDS -->
        <div class="stat-grid">
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Total Transaksi</div>
                    <div class="stat-value"><?php echo number_format($stat_total); ?></div>
                    <div class="stat-sub neutral">Semua waktu</div>
                </div>
                <div class="stat-icon icon-blue">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Unit Masuk Bulan Ini</div>
                    <div class="stat-value"><?php echo number_format($stat_bulan); ?></div>
                    <div class="stat-sub <?php echo $pct >= 0 ? 'up' : 'down'; ?>"><?php echo $pct_sign . $pct; ?>% dari bln lalu</div>
                </div>
                <div class="stat-icon icon-green">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5"/></svg>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Transaksi Hari Ini</div>
                    <div class="stat-value"><?php echo $stat_hari; ?></div>
                    <div class="stat-sub neutral">Entri baru</div>
                </div>
                <div class="stat-icon icon-orange">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <div class="stat-card">
                <div class="stat-info">
                    <div class="stat-label">Jenis Barang Bulan Ini</div>
                    <div class="stat-value"><?php echo $stat_item_bulan; ?></div>
                    <div class="stat-sub neutral">Tipe unik</div>
                </div>
                <div class="stat-icon icon-purple">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
                </div>
            </div>
        </div>

        <!-- TOOLBAR -->
        <form method="GET" action="">
            <div class="toolbar">
                <div class="search-wrap">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input type="text" name="search" class="search-input" placeholder="Cari nama atau kode barang..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <button type="button" class="btn-primary" onclick="openModal()">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    Tambah
                </button>
            </div>
            <div class="filter-row">
                <input type="date" name="tgl1" class="filter-date" value="<?php echo htmlspecialchars($filter_tgl1); ?>" title="Dari tanggal">
                <input type="date" name="tgl2" class="filter-date" value="<?php echo htmlspecialchars($filter_tgl2); ?>" title="Sampai tanggal">
                <button type="submit" class="btn-filter">Cari</button>
                <?php if ($search || $filter_tgl1 || $filter_tgl2): ?>
                <a href="barang_masuk.php" class="btn-reset">✕</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- TABLE CARD -->
        <div class="table-card">
            <div class="table-header">
                <div class="table-title">Riwayat Penerimaan</div>
                <div class="table-count"><?php echo $total_data; ?> data</div>
            </div>
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Tanggal</th>
                            <th>Barang</th>
                            <th>Jumlah</th>
                            <th>Dicatat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (mysqli_num_rows($list) > 0): ?>
                        <?php while ($row = mysqli_fetch_assoc($list)): ?>
                        <tr>
                            <td><?php echo date('d/m/y', strtotime($row['tanggal'])); ?></td>
                            <td>
                                <div class="td-nama"><?php echo htmlspecialchars($row['nama_barang']); ?></div>
                                <div class="td-kode"><?php echo htmlspecialchars($row['kode_barang']); ?></div>
                            </td>
                            <td>
                                <span class="badge badge-green">+<?php echo number_format($row['jumlah']); ?> <?php echo htmlspecialchars($row['satuan']); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($row['username']); ?></td>
                            <td>
                                <button class="btn-del" onclick="confirmHapus(<?php echo $row['id']; ?>, '<?php echo htmlspecialchars($row['nama_barang']); ?>', <?php echo $row['jumlah']; ?>)" title="Hapus">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                </button>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                        <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                                    <p>Belum ada data barang masuk</p>
                                </div>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- PAGINATION -->
        <?php if ($total_page > 1): ?>
        <div class="pagination">
            <?php
            $base = '?page=';
            if ($search) $base .= '&search=' . urlencode($search);
            if ($filter_tgl1) $base .= '&tgl1=' . urlencode($filter_tgl1);
            if ($filter_tgl2) $base .= '&tgl2=' . urlencode($filter_tgl2);
            ?>
            <div class="pg-info">Hal <?php echo $page; ?> dari <?php echo $total_page; ?></div>
            <div class="pg-btns">
                <a href="?page=<?php echo max(1,$page-1); ?>&search=<?php echo urlencode($search); ?>&tgl1=<?php echo urlencode($filter_tgl1); ?>&tgl2=<?php echo urlencode($filter_tgl2); ?>" class="pg-btn <?php echo $page <= 1 ? 'disabled' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
                </a>
                <?php for ($i = max(1,$page-1); $i <= min($total_page,$page+1); $i++): ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&tgl1=<?php echo urlencode($filter_tgl1); ?>&tgl2=<?php echo urlencode($filter_tgl2); ?>" class="pg-btn <?php echo $i == $page ? 'active' : ''; ?>"><?php echo $i; ?></a>
                <?php endfor; ?>
                <a href="?page=<?php echo min($total_page,$page+1); ?>&search=<?php echo urlencode($search); ?>&tgl1=<?php echo urlencode($filter_tgl1); ?>&tgl2=<?php echo urlencode($filter_tgl2); ?>" class="pg-btn <?php echo $page >= $total_page ? 'disabled' : ''; ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/></svg>
                </a>
            </div>
        </div>
        <?php endif; ?>

    </div><!-- end content -->

    <!-- MODAL TAMBAH -->
    <div class="modal-overlay" id="modalOverlay">
        <div class="modal">
            <div class="modal-handle"></div>
            <div class="modal-title">Tambah Barang Masuk</div>
            <div class="modal-sub">Catat penerimaan barang dan stok akan otomatis bertambah</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="tambah">

                <div class="form-group">
                    <label>Pilih Barang <span>*</span></label>
                    <select name="id_barang" class="form-control" required onchange="updateStokHint(this)">
                        <option value="">-- Pilih Barang --</option>
                        <?php foreach ($barang_arr as $b): ?>
                        <option value="<?php echo $b['id']; ?>"
                            data-stok="<?php echo $b['stok']; ?>"
                            data-satuan="<?php echo htmlspecialchars($b['satuan']); ?>">
                            <?php echo htmlspecialchars($b['kode_barang'] . ' - ' . $b['nama_barang']); ?>
                            (Stok: <?php echo $b['stok']; ?> <?php echo $b['satuan']; ?>)
                        </option>
                        <?php endforeach; ?>
                    </select>
                    <div class="stok-hint" id="stokHint" style="display:none;"></div>
                </div>

                <div class="form-group">
                    <label>Jumlah <span>*</span></label>
                    <input type="number" name="jumlah" class="form-control" placeholder="Masukkan jumlah" min="1" required>
                </div>

                <div class="form-group">
                    <label>Tanggal Penerimaan <span>*</span></label>
                    <input type="date" name="tanggal" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>

                <div class="form-group">
                    <label>Keterangan</label>
                    <input type="text" name="keterangan" class="form-control" placeholder="Dari supplier, no. referensi, dll (opsional)">
                </div>

                <div class="modal-actions">
                    <button type="button" class="btn-cancel" onclick="closeModal()">Batal</button>
                    <button type="submit" class="btn-submit">Simpan</button>
                </div>
            </form>
        </div>
    </div>

    <!-- KONFIRMASI HAPUS -->
    <div class="confirm-overlay" id="confirmOverlay">
        <div class="confirm-card">
            <div class="confirm-icon">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z"/></svg>
            </div>
            <div class="confirm-title">Hapus Data?</div>
            <div class="confirm-text" id="confirmText">Data akan dihapus dan stok barang akan dikembalikan.</div>
            <form method="POST" action="">
                <input type="hidden" name="action" value="hapus">
                <input type="hidden" name="id" id="confirmId">
                <div class="confirm-actions">
                    <button type="button" class="btn-cancel-sm" onclick="closeConfirm()">Batal</button>
                    <button type="submit" class="btn-danger">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>

</div><!-- end phone-frame -->

<script>
function openSidebar() {
    document.getElementById('sidebar').classList.add('open');
    document.getElementById('sidebarOverlay').classList.add('active');
}
function closeSidebar() {
    document.getElementById('sidebar').classList.remove('open');
    document.getElementById('sidebarOverlay').classList.remove('active');
}
function openModal() {
    document.getElementById('modalOverlay').classList.add('active');
}
function closeModal() {
    document.getElementById('modalOverlay').classList.remove('active');
}
function confirmHapus(id, nama, jumlah) {
    document.getElementById('confirmId').value = id;
    document.getElementById('confirmText').textContent =
        'Hapus penerimaan "' + nama + '" sejumlah ' + jumlah + ' unit? Stok barang akan dikurangi kembali.';
    document.getElementById('confirmOverlay').classList.add('active');
}
function closeConfirm() {
    document.getElementById('confirmOverlay').classList.remove('active');
}
function updateStokHint(sel) {
    const opt = sel.options[sel.selectedIndex];
    const hint = document.getElementById('stokHint');
    if (opt.value) {
        const stok = opt.dataset.stok;
        const satuan = opt.dataset.satuan;
        hint.style.display = 'block';
        hint.textContent = 'Stok saat ini: ' + stok + ' ' + satuan;
        hint.className = 'stok-hint ' + (parseInt(stok) < 10 ? 'low' : '');
    } else {
        hint.style.display = 'none';
    }
}
// Close modal on overlay click
document.getElementById('modalOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeModal();
});
document.getElementById('confirmOverlay').addEventListener('click', function(e) {
    if (e.target === this) closeConfirm();
});
</script>
</body>
</html>