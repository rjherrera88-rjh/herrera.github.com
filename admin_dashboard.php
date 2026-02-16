<?php
session_start();
include "db.php"; 
date_default_timezone_set('Asia/Manila');

/* 1. SECURITY & INITIALIZE VARIABLES */
if (!isset($_SESSION['username'])) {
    header("Location: index.php");
    exit();
}

$admin_user = $_SESSION['username']; 
$page = isset($_GET['page']) ? $_GET['page'] : 'dashboard';
$search = isset($_GET['search']) ? $_GET['search'] : "";
$filter_date = isset($_GET['filter_date']) ? $_GET['filter_date'] : "";

/* 2. AUTOMATIC BRANCH DETECTION LOGIC (UPDATED WITH CODES) */
$target_branch = "";
$branch_map = array(
    '001_' => 'Lipa', '002_' => 'Mataas na Kahoy', '003_' => 'San Jose', '004_' => 'Ibaan',
    '005_' => 'Batangas', '006_' => 'Mabini', '007_' => 'Tingloy', '008_' => 'Lobo',
    '009_' => 'Sta. Teresita', '010_' => 'Lemery', '011_' => 'Lian', '012_' => 'Balayan',
    '013_' => 'Padre Garcia', '014_' => 'San Juan', '015_' => 'Lucena', '016_' => 'Malvar',
    '017_' => 'Tanauan', '018_' => 'Calamba', '019_' => 'Laurel', '020_' => 'Tagaytay',
    '021_' => 'Gen. Trias', '022_' => 'Atimonan', '023_' => 'Pagsanjan', '024_' => 'Tanay'
);

foreach ($branch_map as $p => $name) {
    if (strpos($admin_user, $p) === 0) {
        $target_branch = $name;
        break;
    }
}

$branch_filter = "";
if ($target_branch != "") {
    $branch_filter = " AND branch = '$target_branch'";
}

$where = " WHERE 1=1 " . $branch_filter;
if ($search != "") {
    $where .= " AND (Fullname LIKE '%" . $conn->real_escape_string($search) . "%' OR transaction_type LIKE '%" . $conn->real_escape_string($search) . "%')";
}

$analytics_where = " WHERE 1=1 " . $branch_filter;
if ($filter_date != "") {
    $analytics_where .= " AND DATE(created_at) = '" . $conn->real_escape_string($filter_date) . "' ";
}

/* 3. ACTIONS */
if (isset($_GET['reset_all'])) {
    $conn->query("INSERT INTO transaction_archive SELECT * FROM transaction WHERE status != 'PENDING' $branch_filter");
    $conn->query("DELETE FROM transaction WHERE status != 'PENDING' $branch_filter");
    header("Location: admin_dashboard.php?page=dashboard");
    exit();
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

if (isset($_GET['approve'])) {
    $id = intval($_GET['approve']);
    $conn->query("UPDATE transaction SET status='APPROVED' WHERE id=$id $branch_filter");
    header("Location: admin_dashboard.php?page=dashboard");
    exit();
}

if (isset($_GET['reject'])) {
    $id = intval($_GET['reject']);
    $conn->query("UPDATE transaction SET status='REJECTED' WHERE id=$id $branch_filter");
    header("Location: admin_dashboard.php?page=dashboard");
    exit();
}

/* 4. QUERIES */
$pending = $conn->query("SELECT *, TIMESTAMPDIFF(SECOND, created_at, NOW()) as pending_seconds FROM transaction $where AND status='PENDING' ORDER BY created_at ASC");
$comp_savings = $conn->query("SELECT * FROM transaction $where AND status='APPROVED' AND (transaction_type LIKE '%SAVINGS%') ORDER BY created_at DESC");
$comp_loans   = $conn->query("SELECT * FROM transaction $where AND status='APPROVED' AND (transaction_type LIKE '%LOAN%') ORDER BY created_at DESC");
$comp_bills   = $conn->query("SELECT * FROM transaction $where AND status='APPROVED' AND (transaction_type LIKE '%BILL%') ORDER BY created_at DESC");

/* 5. SUMMARY TOTALS */
$total_transactions = $conn->query("SELECT COUNT(*) as t FROM transaction " . $analytics_where)->fetch_assoc();
$total_pending = $conn->query("SELECT COUNT(*) as t FROM transaction " . $analytics_where . " AND status='PENDING'")->fetch_assoc();
$total_approved = $conn->query("SELECT COUNT(*) as t FROM transaction " . $analytics_where . " AND status='APPROVED'")->fetch_assoc();
$total_rejected = $conn->query("SELECT COUNT(*) as t FROM transaction " . $analytics_where . " AND status='REJECTED'")->fetch_assoc();

/* 6. ANALYTICS DATA (NEW ADDITION) */
$type_counts = array('SAVINGS' => 0, 'LOAN' => 0, 'BILL' => 0);
$types_q = $conn->query("SELECT transaction_type, COUNT(*) as count FROM transaction $analytics_where GROUP BY transaction_type");
while($t_row = $types_q->fetch_assoc()){
    if(strpos($t_row['transaction_type'], 'SAVINGS') !== false) $type_counts['SAVINGS'] += $t_row['count'];
    elseif(strpos($t_row['transaction_type'], 'LOAN') !== false) $type_counts['LOAN'] += $t_row['count'];
    elseif(strpos($t_row['transaction_type'], 'BILL') !== false) $type_counts['BILL'] += $t_row['count'];
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>MCRBI Admin - <?php echo $target_branch ? $target_branch : "Main"; ?></title>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
    <style>
        body { margin: 0; font-family: 'Segoe UI', Arial, sans-serif; background: #f4f4f4; display: flex; min-height: 100vh; }
        .sidebar { background: #5F2521; width: 240px; color: white; padding: 40px 20px; flex-shrink: 0; text-align: center; position: fixed; height: 100%; }
        .sidebar-menu a { display: block; padding: 12px; background: #7a2f29; color: white; text-decoration: none; border-radius: 8px; margin-bottom: 10px; transition: 0.3s; }
        .sidebar-menu a.active { background: #926b00; box-shadow: 0 4px 8px rgba(0,0,0,0.2); }
        .sidebar-menu a:hover { background: #926b00; }
        .container { flex: 1; padding: 30px; margin-left: 280px; }
        .stat-grid { display: flex; gap: 15px; margin-bottom: 30px; }
        .stat-card { flex: 1; background: #926b00; color: white; padding: 20px; border-radius: 10px; text-align: center; font-weight: bold; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        .section-box { background: white; padding: 25px; border-radius: 10px; margin-bottom: 30px; border: 1px solid #ddd; position: relative; box-shadow: 0 2px 4px rgba(0,0,0,0.05); overflow: auto; }
        .top-controls { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
        .search-box input { padding: 10px; width: 250px; border-radius: 4px; border: 1px solid #ccc; }
        .table-main { width: 100%; border-collapse: collapse; margin-top: 15px; }
        .table-main th { background: #5F2521; color: white; padding: 12px; text-align: left; font-size: 13px; position: sticky; top: 0; }
        .table-main td { padding: 12px; border-bottom: 1px solid #eee; font-size: 13px; color: #333; }
        .table-main tr:hover { background-color: #f9f9f9; }
        .btn { padding: 8px 15px; border-radius: 4px; text-decoration: none; font-size: 12px; color: white; cursor: pointer; border: none; display: inline-block; }
        .btn-appr { background: #27ae60; }
        .btn-rej { background: #c0392b; }
        .btn-reset { background: #007bff; }
        .btn-logout { background: #dc3545; }
        .btn-download { background: #28a745; float: right; margin-top: -5px; }
        .cat-tag { background: #926b00; color: white; padding: 5px 12px; border-radius: 15px; font-size: 12px; font-weight: bold; display: inline-block; }
        h2 { border-left: 5px solid #5F2521; padding-left: 10px; color: #5F2521; }
        /* Style for Charts */
        .chart-container { display: flex; gap: 20px; flex-wrap: wrap; justify-content: space-around; padding: 20px 0; }
        .chart-item { background: white; padding: 15px; border-radius: 10px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); width: 45%; min-width: 300px; }
    </style>
</head>
<body>

<div class="sidebar">
    <div style="font-weight:bold; margin-bottom:10px; font-size: 1.2em;">MCRBI ADMIN</div>
    <div style="margin-bottom:30px; color: #ffd700; font-size: 0.9em;">
        Branch: <?php echo $target_branch ? $target_branch : "All Branches"; ?><br>
        User: <?php echo htmlspecialchars($admin_user); ?>
    </div>
    <div class="sidebar-menu">
        <a href="?page=dashboard" class="<?php echo ($page == 'dashboard') ? 'active' : ''; ?>">Dashboard</a>
        <a href="?page=analytics" class="<?php echo ($page == 'analytics') ? 'active' : ''; ?>">Analytics</a>
        <a href="?logout=1" class="btn-logout" style="margin-top:20px;">Logout</a>
    </div>
</div>

<div class="container">
    <div class="top-controls">
        <h1><?php echo ($page == 'analytics') ? 'Branch Analytics' : 'Admin Dashboard'; ?> (<?php echo $target_branch ? $target_branch : "Main"; ?>)</h1>
        <div>
            <a href="?reset_all=1" class="btn btn-reset" onclick="return confirm('Sigurado ka bang i-reset ang data sa branch na ito?')">Reset & Archive</a>
            <a href="?logout=1" class="btn btn-logout">Logout</a>
        </div>
    </div>

    <?php if($page == 'analytics'): ?>
        <div class="section-box">
            <div style="display:flex; justify-content:space-between; align-items:center;">
                <h3>📊 Performance Report: <?php echo $target_branch; ?></h3>
                <form method="GET">
                    <input type="hidden" name="page" value="analytics">
                    <input type="date" name="filter_date" value="<?php echo $filter_date; ?>" onchange="this.form.submit()" style="padding:8px; border-radius:5px; border:1px solid #ccc;">
                </form>
            </div>
            <hr>
            <div class="chart-container">
                <div class="chart-item">
                    <canvas id="typeChart"></canvas>
                </div>
                <div class="chart-item">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
        </div>

        <script>
        // Data for Transaction Types Pie Chart
        new Chart(document.getElementById('typeChart'), {
            type: 'pie',
            data: {
                labels: ['Savings', 'Loans', 'Bills'],
                datasets: [{
                    data: [<?php echo $type_counts['SAVINGS']; ?>, <?php echo $type_counts['LOAN']; ?>, <?php echo $type_counts['BILL']; ?>],
                    backgroundColor: ['#926b00', '#5F2521', '#7a2f29']
                }]
            },
            options: { title: { display: true, text: 'Transactions by Category' } }
        });

        // Data for Status Doughnut Chart
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: ['Approved', 'Rejected', 'Pending'],
                datasets: [{
                    data: [<?php echo $total_approved['t']; ?>, <?php echo $total_rejected['t']; ?>, <?php echo $total_pending['t']; ?>],
                    backgroundColor: ['#27ae60', '#c0392b', '#f39c12']
                }]
            },
            options: { title: { display: true, text: 'Transaction Status Distribution' } }
        });
        </script>
    <?php endif; ?>

    <?php if($page == 'dashboard'): ?>
        <div class="stat-grid">
            <div class="stat-card">Total Transactions<br><span style="font-size:20px;"><?php echo $total_transactions['t']; ?></span></div>
            <div class="stat-card">Approved<br><span style="font-size:20px;"><?php echo $total_approved['t']; ?></span></div>
            <div class="stat-card">Rejected<br><span style="font-size:20px;"><?php echo $total_rejected['t']; ?></span></div>
            <div class="stat-card" style="background:#7a2f29;">Pending<br><span style="font-size:20px;"><?php echo $total_pending['t']; ?></span></div>
        </div>

        <form method="GET" class="search-box" style="margin-bottom: 25px;">
            <input type="hidden" name="page" value="dashboard">
            <input type="text" name="search" placeholder="Search name..." value="<?php echo htmlspecialchars($search); ?>">
            <button type="submit" class="btn" style="background:#926b00;">Search</button>
            <a href="admin_dashboard.php?page=dashboard" class="btn" style="background:#6c757d;">Refresh</a>
        </form>

        <div class="section-box">
            <h3>⏳ Pending Queue</h3>
            <table class="table-main">
                <tr><th>Ref No.</th><th>Name</th><th>Type</th><th>Account/Product</th><th>Amount</th><th>Waiting</th><th>Action</th></tr>
                <?php while($row = $pending->fetch_assoc()) { ?>
                <tr>
                    <td>Customer <?php echo $row['id']; ?></td>
                    <td><b><?php echo $row['Fullname']; ?></b></td>
                    <td><span class="cat-tag"><?php echo $row['transaction_type']; ?></span></td>
                    <td><?php echo $row['account_number'] ? $row['account_number'] : $row['product_number']; ?></td>
                    <td>₱<?php echo number_format($row['amount'], 2); ?></td>
                    <td class="timer" data-time="<?php echo strtotime($row['created_at']); ?>">00:00:00</td>
                    <td>
                        <a href="?approve=<?php echo $row['id']; ?>" class="btn btn-appr">Approve</a>
                        <a href="?reject=<?php echo $row['id']; ?>" class="btn btn-rej">Reject</a>
                    </td>
                </tr>
                <?php } ?>
            </table>
        </div>

        <h2 style="margin-top: 40px;">✅ Completed Transactions</h2>

        <div class="section-box">
            <span class="cat-tag">SAVINGS</span>
            <a href="download_csv.php?type=SAVINGS" class="btn btn-download" style="background: #28a745; float: right;">📥 Download Savings CSV</a>
            <table class="table-main">
                <tr><th>Ref No.</th><th>Name</th><th>Account</th><th>Amount</th><th>Date</th></tr>
                <?php while($row = $comp_savings->fetch_assoc()) { ?>
                <tr>
                    <td>Customer <?php echo $row['id']; ?></td>
                    <td><?php echo $row['Fullname']; ?></td>
                    <td><?php echo $row['account_number']; ?></td>
                    <td>₱<?php echo number_format($row['amount'], 2); ?></td>
                    <td><?php echo $row['created_at']; ?></td>
                </tr>
                <?php } ?>
            </table>
        </div>

        <div class="section-box">
            <span class="cat-tag">LOANS</span>
            <a href="download_csv.php?type=LOAN" class="btn btn-download" style="background: #28a745; float: right;">📥 Download Loans CSV</a>
            <table class="table-main">
                <tr><th>Ref No.</th><th>Name</th><th>Product No.</th><th>Amount</th><th>Date</th></tr>
                <?php while($row = $comp_loans->fetch_assoc()) { ?>
                <tr>
                    <td>Customer <?php echo $row['id']; ?></td>
                    <td><?php echo $row['Fullname']; ?></td>
                    <td><?php echo $row['product_number']; ?></td>
                    <td>₱<?php echo number_format($row['amount'], 2); ?></td>
                    <td><?php echo $row['created_at']; ?></td>
                </tr>
                <?php } ?>
            </table>
        </div>

        <div class="section-box">
            <span class="cat-tag">BILLS</span>
            <a href="download_csv.php?type=BILL" class="btn btn-download" style="background: #28a745; float: right;">📥 Download Bills CSV</a>
            <table class="table-main">
                <tr><th>Ref No.</th><th>Name</th><th>Reference</th><th>Amount</th><th>Date</th></tr>
                <?php while($row = $comp_bills->fetch_assoc()) { ?>
                <tr>
                    <td>Customer <?php echo $row['id']; ?></td>
                    <td><?php echo $row['Fullname']; ?></td>
                    <td><?php echo ($row['account_number'] != '') ? $row['account_number'] : $row['product_number']; ?></td>
                    <td>₱<?php echo number_format($row['amount'], 2); ?></td>
                    <td><?php echo $row['created_at']; ?></td>
                </tr>
                <?php } ?>
            </table>
        </div>
    <?php endif; ?>
</div>

<script>
    function updateTimers() {
        var timers = document.getElementsByClassName("timer");
        for (var i = 0; i < timers.length; i++) {
            var start = parseInt(timers[i].getAttribute("data-time"));
            var now = Math.floor(new Date().getTime() / 1000);
            var diff = now - start;
            if (diff < 0) diff = 0;
            var h = Math.floor(diff / 3600);
            var m = Math.floor((diff % 3600) / 60);
            var s = diff % 60;
            timers[i].innerHTML = (h<10?'0':'')+h+":"+(m<10?'0':'')+m+":"+(s<10?'0':'')+s;
        }
    }
    setInterval(updateTimers, 1000);
    updateTimers();
</script>
</body>
</html>