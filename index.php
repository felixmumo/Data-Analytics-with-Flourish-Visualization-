<?php
require_once 'db.php';

// Initialize variables
$message = '';
$messageType = '';
$record = null;
$isEdit = false;

// Handle CRUD operations
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // ADD NEW RECORD
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        try {
            $stmt = $pdo->prepare("INSERT INTO budget_records 
                (county, financial_year, sector, budget_allocation, actual_expenditure, revenue, public_debt) 
                VALUES (?, ?, ?, ?, ?, ?, ?)");
            
            $stmt->execute([
                $_POST['county'],
                $_POST['financial_year'],
                $_POST['sector'],
                $_POST['budget_allocation'],
                $_POST['actual_expenditure'],
                $_POST['revenue'],
                $_POST['public_debt']
            ]);
            
            $message = "Record added successfully!";
            $messageType = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = "error";
        }
    }
    
    // UPDATE RECORD
    if (isset($_POST['action']) && $_POST['action'] === 'update') {
        try {
            $stmt = $pdo->prepare("UPDATE budget_records SET 
                county = ?, financial_year = ?, sector = ?, 
                budget_allocation = ?, actual_expenditure = ?, 
                revenue = ?, public_debt = ? 
                WHERE id = ?");
            
            $stmt->execute([
                $_POST['county'],
                $_POST['financial_year'],
                $_POST['sector'],
                $_POST['budget_allocation'],
                $_POST['actual_expenditure'],
                $_POST['revenue'],
                $_POST['public_debt'],
                $_POST['record_id']
            ]);
            
            $message = "Record updated successfully!";
            $messageType = "success";
        } catch(PDOException $e) {
            $message = "Error: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// DELETE RECORD
if (isset($_GET['delete'])) {
    try {
        $stmt = $pdo->prepare("DELETE FROM budget_records WHERE id = ?");
        $stmt->execute([$_GET['delete']]);
        $message = "Record deleted successfully!";
        $messageType = "success";
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// GET RECORD FOR EDITING
if (isset($_GET['edit'])) {
    try {
        $stmt = $pdo->prepare("SELECT * FROM budget_records WHERE id = ?");
        $stmt->execute([$_GET['edit']]);
        $record = $stmt->fetch();
        if ($record) {
            $isEdit = true;
        }
    } catch(PDOException $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// FILTERING AND SEARCH
$whereClause = "1=1";
$params = [];

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $search = '%' . $_GET['search'] . '%';
    $whereClause .= " AND (county LIKE ? OR sector LIKE ? OR financial_year LIKE ?)";
    $params[] = $search;
    $params[] = $search;
    $params[] = $search;
}

if (isset($_GET['filter_year']) && !empty($_GET['filter_year'])) {
    $whereClause .= " AND financial_year = ?";
    $params[] = $_GET['filter_year'];
}

if (isset($_GET['filter_county']) && !empty($_GET['filter_county'])) {
    $whereClause .= " AND county = ?";
    $params[] = $_GET['filter_county'];
}

// PAGINATION
$recordsPerPage = 10;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$offset = ($page - 1) * $recordsPerPage;

// Get total records count
$countStmt = $pdo->prepare("SELECT COUNT(*) as total FROM budget_records WHERE $whereClause");
$countStmt->execute($params);
$totalRecords = $countStmt->fetch()['total'];
$totalPages = ceil($totalRecords / $recordsPerPage);

// Get records for current page
$query = "SELECT * FROM budget_records WHERE $whereClause ORDER BY created_at DESC LIMIT $offset, $recordsPerPage";
$stmt = $pdo->prepare($query);
$stmt->execute($params);
$records = $stmt->fetchAll();

// Get unique years and counties for filters
$years = $pdo->query("SELECT DISTINCT financial_year FROM budget_records ORDER BY financial_year DESC")->fetchAll();
$counties = $pdo->query("SELECT DISTINCT county FROM budget_records ORDER BY county")->fetchAll();

// Get summary statistics
$summaryStmt = $pdo->query("SELECT 
    SUM(budget_allocation) as total_budget,
    SUM(actual_expenditure) as total_expenditure,
    SUM(revenue) as total_revenue,
    SUM(public_debt) as total_debt,
    AVG(variance) as avg_variance
    FROM budget_records");
$summary = $summaryStmt->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Budget Management System</title>
    <style>
        /* ===== CSS RESET & BASE ===== */
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: #f0f2f5;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }
        
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }
        
        /* ===== HEADER ===== */
        .header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 30px;
            border-radius: 12px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(102, 126, 234, 0.3);
        }
        
        .header h1 {
            font-size: 2em;
            margin-bottom: 5px;
        }
        
        .header p {
            opacity: 0.9;
            font-size: 1.1em;
        }
        
        /* ===== SUMMARY CARDS ===== */
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }
        
        .summary-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            text-align: center;
        }
        
        .summary-card .label {
            font-size: 0.85em;
            color: #888;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .summary-card .value {
            font-size: 1.5em;
            font-weight: 700;
            color: #333;
            margin-top: 5px;
        }
        
        .summary-card .value.green { color: #10b981; }
        .summary-card .value.blue { color: #3b82f6; }
        .summary-card .value.orange { color: #f59e0b; }
        .summary-card .value.red { color: #ef4444; }
        .summary-card .value.purple { color: #8b5cf6; }
        
        /* ===== FLOURISH VISUALIZATION ===== */
        .flourish-section {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .flourish-section h2 {
            margin-bottom: 20px;
            color: #333;
            font-size: 1.3em;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .flourish-embed {
            width: 100%;
            min-height: 500px;
        }
        
        .flourish-embed iframe {
            width: 100%;
            min-height: 500px;
            border: none;
            border-radius: 8px;
        }
        
        /* ===== FORM ===== */
        .form-container {
            background: white;
            padding: 25px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 30px;
        }
        
        .form-container h2 {
            margin-bottom: 20px;
            color: #333;
            font-size: 1.3em;
            border-bottom: 2px solid #667eea;
            padding-bottom: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }
        
        .form-group {
            display: flex;
            flex-direction: column;
        }
        
        .form-group label {
            font-weight: 600;
            margin-bottom: 5px;
            font-size: 0.9em;
            color: #555;
        }
        
        .form-group input,
        .form-group select {
            padding: 10px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.95em;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        .form-group input:focus,
        .form-group select:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }
        
        .form-actions {
            grid-column: 1 / -1;
            display: flex;
            gap: 10px;
            margin-top: 10px;
        }
        
        .btn {
            padding: 10px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 600;
            font-size: 0.95em;
            transition: all 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
        }
        
        .btn-primary {
            background: #667eea;
            color: white;
        }
        
        .btn-primary:hover {
            background: #5a6fd6;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        
        .btn-success {
            background: #10b981;
            color: white;
        }
        
        .btn-success:hover {
            background: #059669;
            transform: translateY(-2px);
        }
        
        .btn-danger {
            background: #ef4444;
            color: white;
        }
        
        .btn-danger:hover {
            background: #dc2626;
            transform: translateY(-2px);
        }
        
        .btn-warning {
            background: #f59e0b;
            color: white;
        }
        
        .btn-warning:hover {
            background: #d97706;
            transform: translateY(-2px);
        }
        
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        
        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-2px);
        }
        
        .btn-sm {
            padding: 6px 14px;
            font-size: 0.8em;
        }
        
        /* ===== MESSAGE ===== */
        .message {
            padding: 15px 20px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-weight: 500;
        }
        
        .message.success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid #10b981;
        }
        
        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid #ef4444;
        }
        
        /* ===== FILTERS & SEARCH ===== */
        .filters {
            background: white;
            padding: 20px;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            margin-bottom: 25px;
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: flex-end;
        }
        
        .filters .filter-group {
            display: flex;
            flex-direction: column;
            flex: 1;
            min-width: 150px;
        }
        
        .filters .filter-group label {
            font-size: 0.85em;
            font-weight: 600;
            color: #666;
            margin-bottom: 4px;
        }
        
        .filters .filter-group input,
        .filters .filter-group select {
            padding: 8px 12px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9em;
        }
        
        .filters .filter-group input:focus,
        .filters .filter-group select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        /* ===== TABLE ===== */
        .table-container {
            background: white;
            border-radius: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.08);
            overflow-x: auto;
            padding: 0;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        
        thead {
            background: #f8fafc;
            border-bottom: 2px solid #e5e7eb;
        }
        
        th {
            padding: 15px;
            text-align: left;
            font-weight: 600;
            color: #475569;
            font-size: 0.85em;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #f1f5f9;
        }
        
        tr:hover {
            background: #f8fafc;
        }
        
        .actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.75em;
            font-weight: 600;
        }
        
        .badge-blue { background: #dbeafe; color: #1e40af; }
        .badge-green { background: #d1fae5; color: #065f46; }
        .badge-red { background: #fee2e2; color: #991b1b; }
        
        /* ===== PAGINATION ===== */
        .pagination {
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 8px;
            flex-wrap: wrap;
        }
        
        .pagination a {
            padding: 8px 16px;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s;
        }
        
        .pagination a:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination a.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .pagination span {
            padding: 8px 12px;
            color: #666;
        }
        
        /* ===== MODAL ===== */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.show {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 12px;
            max-width: 500px;
            width: 90%;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
        }
        
        .modal-content h3 {
            margin-bottom: 15px;
        }
        
        .modal-content p {
            margin-bottom: 20px;
            color: #555;
        }
        
        .modal-actions {
            display: flex;
            gap: 10px;
            justify-content: flex-end;
        }
        
        /* ===== EXPORT BUTTON ===== */
        .export-section {
            text-align: right;
            margin-bottom: 15px;
        }
        
        /* ===== RESPONSIVE ===== */
        @media (max-width: 768px) {
            .header h1 { font-size: 1.5em; }
            .form-grid { grid-template-columns: 1fr; }
            .summary-grid { grid-template-columns: 1fr 1fr; }
            .filters { flex-direction: column; }
            .filters .filter-group { width: 100%; }
            .btn { width: 100%; justify-content: center; }
            .form-actions { flex-direction: column; }
            .actions { flex-direction: column; }
            .actions .btn { width: 100%; }
            .flourish-embed { min-height: 300px; }
            .flourish-embed iframe { min-height: 300px; }
        }
        
        @media (max-width: 480px) {
            .summary-grid { grid-template-columns: 1fr; }
            body { padding: 10px; }
            .container { padding: 10px; }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- HEADER -->
        <div class="header">
            <h1>📊 Budget Management System</h1>
            <p>County Budget Allocation & Expenditure Tracker</p>
        </div>
        
        <!-- SUMMARY CARDS -->
        <div class="summary-grid">
            <div class="summary-card">
                <div class="label">Total Budget</div>
                <div class="value blue">KES <?php echo number_format($summary['total_budget'] ?? 0, 2); ?></div>
            </div>
            <div class="summary-card">
                <div class="label">Total Expenditure</div>
                <div class="value green">KES <?php echo number_format($summary['total_expenditure'] ?? 0, 2); ?></div>
            </div>
            <div class="summary-card">
                <div class="label">Total Revenue</div>
                <div class="value orange">KES <?php echo number_format($summary['total_revenue'] ?? 0, 2); ?></div>
            </div>
            <div class="summary-card">
                <div class="label">Public Debt</div>
                <div class="value red">KES <?php echo number_format($summary['total_debt'] ?? 0, 2); ?></div>
            </div>
            <div class="summary-card">
                <div class="label">Avg Variance</div>
                <div class="value purple">KES <?php echo number_format($summary['avg_variance'] ?? 0, 2); ?></div>
            </div>
            <div class="summary-card">
                <div class="label">Total Records</div>
                <div class="value"><?php echo $totalRecords; ?></div>
            </div>
        </div>
        
        <!-- MESSAGE -->
        <?php if ($message): ?>
        <div class="message <?php echo $messageType; ?>">
            <?php echo $message; ?>
        </div>
        <?php endif; ?>
        
        <!-- FLOURISH VISUALIZATION SECTION -->
        <div class="flourish-section">
            <h2>📈 Budget Visualization</h2>
            <div class="flourish-embed flourish-chart" data-src="visualisation/29643027">
                <script src="https://public.flourish.studio/resources/embed.js"></script>
                <noscript>
                    <img src="https://public.flourish.studio/visualisation/29643027/thumbnail" width="100%" alt="Budget Visualization" />
                </noscript>
            </div>
        </div>
        
        <!-- FORM -->
        <div class="form-container">
            <h2><?php echo $isEdit ? '✏️ Edit Record' : '➕ Add New Record'; ?></h2>
            <form method="POST" id="budgetForm">
                <input type="hidden" name="action" value="<?php echo $isEdit ? 'update' : 'add'; ?>">
                <?php if ($isEdit): ?>
                <input type="hidden" name="record_id" value="<?php echo $record['id']; ?>">
                <?php endif; ?>
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="county">County *</label>
                        <input type="text" id="county" name="county" required 
                               value="<?php echo $isEdit ? htmlspecialchars($record['county']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="financial_year">Financial Year *</label>
                        <input type="text" id="financial_year" name="financial_year" required 
                               placeholder="e.g. 2025/2026"
                               value="<?php echo $isEdit ? htmlspecialchars($record['financial_year']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="sector">Sector *</label>
                        <input type="text" id="sector" name="sector" required 
                               value="<?php echo $isEdit ? htmlspecialchars($record['sector']) : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="budget_allocation">Budget Allocation (KES) *</label>
                        <input type="number" id="budget_allocation" name="budget_allocation" required step="0.01" min="0"
                               value="<?php echo $isEdit ? $record['budget_allocation'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="actual_expenditure">Actual Expenditure (KES) *</label>
                        <input type="number" id="actual_expenditure" name="actual_expenditure" required step="0.01" min="0"
                               value="<?php echo $isEdit ? $record['actual_expenditure'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="revenue">Revenue (KES) *</label>
                        <input type="number" id="revenue" name="revenue" required step="0.01" min="0"
                               value="<?php echo $isEdit ? $record['revenue'] : ''; ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="public_debt">Public Debt (KES) *</label>
                        <input type="number" id="public_debt" name="public_debt" required step="0.01" min="0"
                               value="<?php echo $isEdit ? $record['public_debt'] : ''; ?>">
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <?php echo $isEdit ? '💾 Update Record' : '➕ Add Record'; ?>
                        </button>
                        <?php if ($isEdit): ?>
                        <a href="index.php" class="btn btn-secondary">↩️ Cancel</a>
                        <?php endif; ?>
                    </div>
                </div>
            </form>
        </div>
        
        <!-- FILTERS & SEARCH -->
        <div class="filters">
            <div class="filter-group">
                <label for="search">🔍 Search</label>
                <input type="text" id="search" placeholder="County, Sector, Year..." 
                       value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
            </div>
            
            <div class="filter-group">
                <label for="filter_year">📅 Year</label>
                <select id="filter_year">
                    <option value="">All Years</option>
                    <?php foreach ($years as $year): ?>
                    <option value="<?php echo $year['financial_year']; ?>" 
                        <?php echo (isset($_GET['filter_year']) && $_GET['filter_year'] == $year['financial_year']) ? 'selected' : ''; ?>>
                        <?php echo $year['financial_year']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group">
                <label for="filter_county">🏛️ County</label>
                <select id="filter_county">
                    <option value="">All Counties</option>
                    <?php foreach ($counties as $county): ?>
                    <option value="<?php echo $county['county']; ?>" 
                        <?php echo (isset($_GET['filter_county']) && $_GET['filter_county'] == $county['county']) ? 'selected' : ''; ?>>
                        <?php echo $county['county']; ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            
            <div class="filter-group" style="flex: 0 0 auto;">
                <button onclick="applyFilters()" class="btn btn-primary">Apply Filters</button>
                <button onclick="clearFilters()" class="btn btn-secondary" style="margin-top: 5px;">Clear</button>
            </div>
        </div>
        
        <!-- EXPORT SECTION -->
        <div class="export-section">
            <a href="export.php" target="_blank" class="btn btn-success">📥 Export to CSV for Flourish</a>
        </div>
        
        <!-- TABLE -->
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>County</th>
                        <th>Financial Year</th>
                        <th>Sector</th>
                        <th>Budget (KES)</th>
                        <th>Expenditure (KES)</th>
                        <th>Revenue (KES)</th>
                        <th>Debt (KES)</th>
                        <th>Variance (KES)</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($records) > 0): ?>
                    <?php foreach ($records as $row): ?>
                    <tr>
                        <td><?php echo $row['id']; ?></td>
                        <td><strong><?php echo htmlspecialchars($row['county']); ?></strong></td>
                        <td><span class="badge badge-blue"><?php echo htmlspecialchars($row['financial_year']); ?></span></td>
                        <td><?php echo htmlspecialchars($row['sector']); ?></td>
                        <td><?php echo number_format($row['budget_allocation'], 2); ?></td>
                        <td><?php echo number_format($row['actual_expenditure'], 2); ?></td>
                        <td><?php echo number_format($row['revenue'], 2); ?></td>
                        <td><?php echo number_format($row['public_debt'], 2); ?></td>
                        <td>
                            <?php 
                            $variance = $row['budget_allocation'] - $row['actual_expenditure'];
                            $color = $variance >= 0 ? '#10b981' : '#ef4444';
                            ?>
                            <span style="color: <?php echo $color; ?>; font-weight: 600;">
                                <?php echo number_format($variance, 2); ?>
                            </span>
                        </td>
                        <td>
                            <div class="actions">
                                <a href="index.php?edit=<?php echo $row['id']; ?>" class="btn btn-warning btn-sm">✏️</a>
                                <button onclick="confirmDelete(<?php echo $row['id']; ?>)" class="btn btn-danger btn-sm">🗑️</button>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 40px; color: #888;">
                            📭 No records found. Add your first budget record above.
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
            
            <!-- PAGINATION -->
            <?php if ($totalPages > 1): ?>
            <div class="pagination">
                <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>&filter_year=<?php echo urlencode($_GET['filter_year'] ?? ''); ?>&filter_county=<?php echo urlencode($_GET['filter_county'] ?? ''); ?>">← Prev</a>
                <?php endif; ?>
                
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>&filter_year=<?php echo urlencode($_GET['filter_year'] ?? ''); ?>&filter_county=<?php echo urlencode($_GET['filter_county'] ?? ''); ?>" 
                   class="<?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
                <?php endfor; ?>
                
                <?php if ($page < $totalPages): ?>
                <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($_GET['search'] ?? ''); ?>&filter_year=<?php echo urlencode($_GET['filter_year'] ?? ''); ?>&filter_county=<?php echo urlencode($_GET['filter_county'] ?? ''); ?>">Next →</a>
                <?php endif; ?>
            </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- DELETE CONFIRMATION MODAL -->
    <div class="modal" id="deleteModal">
        <div class="modal-content">
            <h3>⚠️ Confirm Delete</h3>
            <p>Are you sure you want to delete this budget record? This action cannot be undone.</p>
            <div class="modal-actions">
                <button onclick="closeModal()" class="btn btn-secondary">Cancel</button>
                <a href="#" id="deleteLink" class="btn btn-danger">Yes, Delete</a>
            </div>
        </div>
    </div>
    
    <script>
        // ===== JAVASCRIPT =====
        
        // Apply filters
        function applyFilters() {
            const search = document.getElementById('search').value;
            const filterYear = document.getElementById('filter_year').value;
            const filterCounty = document.getElementById('filter_county').value;
            
            let url = 'index.php?';
            if (search) url += 'search=' + encodeURIComponent(search) + '&';
            if (filterYear) url += 'filter_year=' + encodeURIComponent(filterYear) + '&';
            if (filterCounty) url += 'filter_county=' + encodeURIComponent(filterCounty);
            
            window.location.href = url;
        }
        
        // Clear filters
        function clearFilters() {
            document.getElementById('search').value = '';
            document.getElementById('filter_year').value = '';
            document.getElementById('filter_county').value = '';
            window.location.href = 'index.php';
        }
        
        // Confirm delete
        function confirmDelete(id) {
            const modal = document.getElementById('deleteModal');
            const deleteLink = document.getElementById('deleteLink');
            deleteLink.href = 'index.php?delete=' + id;
            modal.classList.add('show');
        }
        
        // Close modal
        function closeModal() {
            document.getElementById('deleteModal').classList.remove('show');
        }
        
        // Close modal on click outside
        window.onclick = function(event) {
            const modal = document.getElementById('deleteModal');
            if (event.target == modal) {
                modal.classList.remove('show');
            }
        }
        
        // Enter key to submit form
        document.addEventListener('keydown', function(event) {
            if (event.key === 'Enter') {
                const activeElement = document.activeElement;
                if (activeElement && activeElement.tagName === 'INPUT') {
                    event.preventDefault();
                    document.getElementById('budgetForm').submit();
                }
            }
        });
        
        // Auto-dismiss message after 5 seconds
        setTimeout(function() {
            const message = document.querySelector('.message');
            if (message) {
                message.style.transition = 'opacity 0.5s';
                message.style.opacity = '0';
                setTimeout(function() {
                    message.remove();
                }, 500);
            }
        }, 5000);

        // Re-initialize Flourish embed on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Flourish script will automatically load and render the visualization
            // The embed.js script handles this automatically
            console.log('Flourish visualization loaded');
        });
    </script>
</body>
</html>