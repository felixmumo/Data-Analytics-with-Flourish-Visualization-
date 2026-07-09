<?php
// export.php - Export data to CSV for Flourish visualization
require_once 'db.php';

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="budget_data_' . date('Y-m-d') . '.csv"');

// Create output stream
$output = fopen('php://output', 'w');

// Add UTF-8 BOM for Excel compatibility
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// Column headers
$headers = [
    'ID',
    'County',
    'Financial Year',
    'Sector',
    'Budget Allocation (KES)',
    'Actual Expenditure (KES)',
    'Revenue (KES)',
    'Public Debt (KES)',
    'Variance (KES)',
    'Created At'
];
fputcsv($output, $headers);

// Get all records
try {
    $stmt = $pdo->query("SELECT 
        id, 
        county, 
        financial_year, 
        sector, 
        budget_allocation, 
        actual_expenditure, 
        revenue, 
        public_debt,
        variance,
        created_at 
        FROM budget_records 
        ORDER BY created_at DESC");
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        // Format numbers to 2 decimal places
        $row['budget_allocation'] = number_format($row['budget_allocation'], 2, '.', '');
        $row['actual_expenditure'] = number_format($row['actual_expenditure'], 2, '.', '');
        $row['revenue'] = number_format($row['revenue'], 2, '.', '');
        $row['public_debt'] = number_format($row['public_debt'], 2, '.', '');
        $row['variance'] = number_format($row['variance'], 2, '.', '');
        $row['created_at'] = date('Y-m-d H:i:s', strtotime($row['created_at']));
        
        fputcsv($output, $row);
    }
} catch(PDOException $e) {
    // If error, output error message as CSV
    fputcsv($output, ['Error exporting data: ' . $e->getMessage()]);
}

fclose($output);
exit;