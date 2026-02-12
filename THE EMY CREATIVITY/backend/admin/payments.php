<?php
// admin/payments.php
require_once '../includes/config.php';
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Check admin login
checkAdminAuth();

$pdo = getPDO();

// Handle refund request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['refund'])) {
    $transaction_ref = $_POST['transaction_ref'];
    $refund_amount = $_POST['refund_amount'];
    $refund_reason = $_POST['refund_reason'];
    
    $stmt = $pdo->prepare("
        UPDATE admin_payments_view 
        SET status = 'refunded', 
            refund_amount = ?,
            refund_reason = ?,
            admin_notes = CONCAT(admin_notes, '\nRefunded: ', NOW())
        WHERE transaction_reference = ?
    ");
    $stmt->execute([$refund_amount, $refund_reason, $transaction_ref]);
    
    $_SESSION['success_message'] = "Refund processed successfully!";
    header("Location: payments.php");
    exit;
}

// Handle status update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $transaction_ref = $_POST['transaction_ref'];
    $new_status = $_POST['status'];
    $notes = $_POST['notes'];
    
    $stmt = $pdo->prepare("
        UPDATE admin_payments_view 
        SET status = ?,
            admin_notes = CONCAT(admin_notes, '\n', ?)
        WHERE transaction_reference = ?
    ");
    $stmt->execute([$new_status, $notes, $transaction_ref]);
    
    $_SESSION['success_message'] = "Status updated successfully!";
    header("Location: payments.php");
    exit;
}

// Filter handling
$filter_status = $_GET['status'] ?? 'all';
$filter_method = $_GET['method'] ?? 'all';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

// Build query with filters
$query = "SELECT * FROM admin_payments_view WHERE 1=1";
$params = [];

if ($filter_status !== 'all') {
    $query .= " AND status = ?";
    $params[] = $filter_status;
}

if ($filter_method !== 'all') {
    $query .= " AND payment_method = ?";
    $params[] = $filter_method;
}

$query .= " AND DATE(transaction_date) BETWEEN ? AND ?";
$params[] = $date_from;
$params[] = $date_to;

$query .= " ORDER BY transaction_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$payments = $stmt->fetchAll();

// Calculate totals
$stmt = $pdo->prepare("
    SELECT 
        COUNT(*) as total_payments,
        SUM(amount) as total_amount,
        SUM(CASE WHEN status = 'success' THEN amount ELSE 0 END) as successful_amount,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_count,
        SUM(refund_amount) as total_refunds
    FROM admin_payments_view 
    WHERE DATE(transaction_date) BETWEEN ? AND ?
");
$stmt->execute([$date_from, $date_to]);
$stats = $stmt->fetch();

// Get payment methods for filter
$methods_stmt = $pdo->query("SELECT DISTINCT payment_method FROM admin_payments_view");
$methods = $methods_stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payments Management - Admin</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <style>
        :root {
            --primary: #4361ee;
            --success: #4CAF50;
            --warning: #ff9800;
            --danger: #f44336;
            --info: #2196F3;
            --bg-dark: #1a1a2e;
            --bg-card: #16213e;
            --text-light: #ffffff;
            --text-gray: #aaaaaa;
        }
        
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            background: var(--bg-dark);
            color: var(--text-light);
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            min-height: 100vh;
        }
        
        .admin-container {
            display: grid;
            grid-template-columns: 250px 1fr;
            min-height: 100vh;
        }
        
        .admin-sidebar {
            background: var(--bg-card);
            padding: 20px;
            border-right: 1px solid rgba(255,255,255,0.1);
        }
        
        .admin-main {
            padding: 20px;
            overflow-y: auto;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .stat-card h3 {
            color: var(--text-gray);
            font-size: 14px;
            margin-bottom: 10px;
        }
        
        .stat-value {
            font-size: 24px;
            font-weight: bold;
            margin-bottom: 5px;
        }
        
        .stat-value.success { color: var(--success); }
        .stat-value.warning { color: var(--warning); }
        .stat-value.danger { color: var(--danger); }
        .stat-value.info { color: var(--info); }
        
        .filters {
            background: var(--bg-card);
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
            align-items: flex-end;
        }
        
        .filter-group {
            flex: 1;
            min-width: 150px;
        }
        
        .filter-group label {
            display: block;
            color: var(--text-gray);
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .filter-group select,
        .filter-group input {
            width: 100%;
            padding: 8px 12px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 5px;
            color: var(--text-light);
        }
        
        .btn {
            padding: 8px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: 600;
            transition: 0.3s;
        }
        
        .btn-primary {
            background: var(--primary);
            color: white;
        }
        
        .btn-primary:hover {
            opacity: 0.9;
        }
        
        .btn-success {
            background: var(--success);
            color: white;
        }
        
        .btn-danger {
            background: var(--danger);
            color: white;
        }
        
        .payments-table {
            width: 100%;
            background: var(--bg-card);
            border-radius: 10px;
            overflow: hidden;
            border: 1px solid rgba(255,255,255,0.1);
        }
        
        .payments-table th {
            background: rgba(0,0,0,0.3);
            padding: 15px;
            text-align: left;
            color: var(--text-gray);
            font-weight: 600;
        }
        
        .payments-table td {
            padding: 12px 15px;
            border-bottom: 1px solid rgba(255,255,255,0.05);
        }
        
        .payments-table tr:hover {
            background: rgba(255,255,255,0.03);
        }
        
        .status-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 600;
            display: inline-block;
        }
        
        .status-pending { background: rgba(255,152,0,0.2); color: var(--warning); }
        .status-success { background: rgba(76,175,80,0.2); color: var(--success); }
        .status-failed { background: rgba(244,67,54,0.2); color: var(--danger); }
        .status-refunded { background: rgba(33,150,243,0.2); color: var(--info); }
        
        .action-buttons {
            display: flex;
            gap: 8px;
        }
        
        .action-btn {
            padding: 5px 10px;
            border-radius: 5px;
            border: none;
            cursor: pointer;
            font-size: 12px;
            transition: 0.3s;
        }
        
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.8);
            z-index: 1000;
            justify-content: center;
            align-items: center;
        }
        
        .modal-content {
            background: var(--bg-card);
            padding: 30px;
            border-radius: 10px;
            width: 90%;
            max-width: 500px;
            max-height: 80vh;
            overflow-y: auto;
        }
        
        .modal h3 {
            color: var(--text-light);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }
        
        .form-group {
            margin-bottom: 15px;
        }
        
        .form-group label {
            display: block;
            color: var(--text-gray);
            margin-bottom: 5px;
            font-size: 14px;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 8px 12px;
            background: rgba(255,255,255,0.1);
            border: 1px solid rgba(255,255,255,0.2);
            border-radius: 5px;
            color: var(--text-light);
        }
        
        .form-group textarea {
            min-height: 80px;
            resize: vertical;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }
        
        .close-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            color: var(--text-gray);
            font-size: 24px;
            cursor: pointer;
        }
        
        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .alert-success {
            background: rgba(76,175,80,0.2);
            border: 1px solid var(--success);
            color: var(--success);
        }
        
        .alert-danger {
            background: rgba(244,67,54,0.2);
            border: 1px solid var(--danger);
            color: var(--danger);
        }
        
        .empty-state {
            text-align: center;
            padding: 40px;
            color: var(--text-gray);
        }
        
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        @media (max-width: 1024px) {
            .admin-container {
                grid-template-columns: 1fr;
            }
            
            .admin-sidebar {
                display: none;
            }
            
            .payments-table {
                display: block;
                overflow-x: auto;
            }
        }
        
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .filters {
                flex-direction: column;
            }
            
            .filter-group {
                min-width: 100%;
            }
            
            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="admin-container">
        <!-- Include your admin sidebar here -->
        <?php include 'sidebar.php'; ?>
        
        <main class="admin-main">
            <h1 style="margin-bottom: 20px; color: var(--text-light);">
                <i class="fas fa-credit-card"></i> Payments Management
            </h1>
            
            <!-- Success/Error Messages -->
            <?php if (isset($_SESSION['success_message'])): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> <?php echo $_SESSION['success_message']; ?>
                </div>
                <?php unset($_SESSION['success_message']); ?>
            <?php endif; ?>
            
            <!-- Stats Cards -->
            <div class="stats-grid">
                <div class="stat-card">
                    <h3>Total Payments</h3>
                    <div class="stat-value info"><?php echo $stats['total_payments'] ?? 0; ?></div>
                    <small>All transactions</small>
                </div>
                <div class="stat-card">
                    <h3>Total Amount</h3>
                    <div class="stat-value success">₦<?php echo number_format($stats['total_amount'] ?? 0, 2); ?></div>
                    <small>Gross revenue</small>
                </div>
                <div class="stat-card">
                    <h3>Successful</h3>
                    <div class="stat-value success">₦<?php echo number_format($stats['successful_amount'] ?? 0, 2); ?></div>
                    <small>Paid amount</small>
                </div>
                <div class="stat-card">
                    <h3>Pending</h3>
                    <div class="stat-value warning"><?php echo $stats['pending_count'] ?? 0; ?></div>
                    <small>Awaiting payment</small>
                </div>
                <div class="stat-card">
                    <h3>Refunds</h3>
                    <div class="stat-value danger">₦<?php echo number_format($stats['total_refunds'] ?? 0, 2); ?></div>
                    <small>Refunded amount</small>
                </div>
            </div>
            
            <!-- Filters -->
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label>Status</label>
                    <select name="status">
                        <option value="all" <?php echo $filter_status === 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="pending" <?php echo $filter_status === 'pending' ? 'selected' : ''; ?>>Pending</option>
                        <option value="success" <?php echo $filter_status === 'success' ? 'selected' : ''; ?>>Success</option>
                        <option value="failed" <?php echo $filter_status === 'failed' ? 'selected' : ''; ?>>Failed</option>
                        <option value="refunded" <?php echo $filter_status === 'refunded' ? 'selected' : ''; ?>>Refunded</option>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Payment Method</label>
                    <select name="method">
                        <option value="all" <?php echo $filter_method === 'all' ? 'selected' : ''; ?>>All Methods</option>
                        <?php foreach ($methods as $method): ?>
                            <option value="<?php echo htmlspecialchars($method['payment_method']); ?>" 
                                <?php echo $filter_method === $method['payment_method'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($method['payment_method']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>From Date</label>
                    <input type="date" name="date_from" value="<?php echo $date_from; ?>">
                </div>
                
                <div class="filter-group">
                    <label>To Date</label>
                    <input type="date" name="date_to" value="<?php echo $date_to; ?>">
                </div>
                
                <div class="filter-group">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                    <a href="payments.php" class="btn" style="margin-left: 10px; background: rgba(255,255,255,0.1); color: white;">
                        <i class="fas fa-redo"></i> Reset
                    </a>
                </div>
            </form>
            
            <!-- Payments Table -->
            <div class="payments-table-container">
                <?php if (empty($payments)): ?>
                    <div class="empty-state">
                        <i class="fas fa-credit-card"></i>
                        <h3>No payments found</h3>
                        <p>No payment transactions match your filters.</p>
                    </div>
                <?php else: ?>
                    <table class="payments-table">
                        <thead>
                            <tr>
                                <th>Transaction ID</th>
                                <th>Order Ref</th>
                                <th>Customer</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($payments as $payment): ?>
                            <tr>
                                <td><strong><?php echo htmlspecialchars($payment['transaction_reference']); ?></strong></td>
                                <td><?php echo htmlspecialchars($payment['order_reference']); ?></td>
                                <td>
                                    <div><?php echo htmlspecialchars($payment['customer_name']); ?></div>
                                    <small style="color: var(--text-gray);"><?php echo htmlspecialchars($payment['customer_email']); ?></small>
                                </td>
                                <td><strong>₦<?php echo number_format($payment['amount'], 2); ?></strong></td>
                                <td><?php echo htmlspecialchars($payment['payment_method']); ?></td>
                                <td>
                                    <span class="status-badge status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y h:i A', strtotime($payment['transaction_date'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="action-btn" onclick="viewPaymentDetails('<?php echo $payment['transaction_reference']; ?>')"
                                                style="background: rgba(33,150,243,0.2); color: var(--info);">
                                            <i class="fas fa-eye"></i> View
                                        </button>
                                        <?php if ($payment['status'] === 'success'): ?>
                                            <button class="action-btn" onclick="showRefundModal('<?php echo $payment['transaction_reference']; ?>', <?php echo $payment['amount']; ?>)"
                                                    style="background: rgba(244,67,54,0.2); color: var(--danger);">
                                                <i class="fas fa-undo"></i> Refund
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- View Details Modal -->
    <div id="viewModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('viewModal')">&times;</span>
            <h3>Payment Details</h3>
            <div id="paymentDetails"></div>
        </div>
    </div>
    
    <!-- Refund Modal -->
    <div id="refundModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('refundModal')">&times;</span>
            <h3>Process Refund</h3>
            <form method="POST" id="refundForm">
                <input type="hidden" name="refund" value="1">
                <input type="hidden" name="transaction_ref" id="refundTransactionRef">
                
                <div class="form-group">
                    <label>Transaction Reference</label>
                    <input type="text" id="refundTransactionRefDisplay" readonly>
                </div>
                
                <div class="form-group">
                    <label>Original Amount</label>
                    <input type="text" id="originalAmount" readonly>
                </div>
                
                <div class="form-group">
                    <label>Refund Amount *</label>
                    <input type="number" name="refund_amount" id="refundAmount" step="0.01" min="0.01" required>
                    <small style="color: var(--text-gray);">Enter amount to refund</small>
                </div>
                
                <div class="form-group">
                    <label>Refund Reason *</label>
                    <textarea name="refund_reason" rows="3" placeholder="Enter reason for refund..." required></textarea>
                </div>
                
                <div class="modal-actions">
                    <button type="submit" class="btn btn-danger">
                        <i class="fas fa-undo"></i> Process Refund
                    </button>
                    <button type="button" class="btn" onclick="closeModal('refundModal')" 
                            style="background: rgba(255,255,255,0.1); color: white;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
    
    <script>
        // View payment details
        function viewPaymentDetails(transactionRef) {
            // In real implementation, fetch details via AJAX
            // For demo, show static details
            document.getElementById('paymentDetails').innerHTML = `
                <div style="background: rgba(0,0,0,0.2); padding: 15px; border-radius: 5px; margin-bottom: 15px;">
                    <strong>Loading details for:</strong> ${transactionRef}
                </div>
                <p>In a real system, this would fetch payment details from database via AJAX.</p>
            `;
            document.getElementById('viewModal').style.display = 'flex';
        }
        
        // Show refund modal
        function showRefundModal(transactionRef, originalAmount) {
            document.getElementById('refundTransactionRef').value = transactionRef;
            document.getElementById('refundTransactionRefDisplay').value = transactionRef;
            document.getElementById('originalAmount').value = '₦' + originalAmount.toLocaleString();
            document.getElementById('refundAmount').value = originalAmount;
            document.getElementById('refundAmount').max = originalAmount;
            document.getElementById('refundModal').style.display = 'flex';
        }
        
        // Close modal
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Close modals when clicking outside
        window.addEventListener('click', function(event) {
            if (event.target.classList.contains('modal')) {
                event.target.style.display = 'none';
            }
        });
        
        // Validate refund amount
        document.getElementById('refundAmount').addEventListener('input', function(e) {
            const max = parseFloat(this.max);
            const value = parseFloat(this.value);
            
            if (value > max) {
                this.value = max;
                alert('Refund amount cannot exceed original amount.');
            }
        });
    </script>
</body>
</html>