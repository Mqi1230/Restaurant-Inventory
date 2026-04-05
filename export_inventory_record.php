<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('HTTP/1.1 403 Forbidden');
    exit('Access denied');
}

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// TCPDF path - adjust as needed
$tcpdfPath = __DIR__ . '/tcpdf/tcpdf.php';
if (!file_exists($tcpdfPath)) {
    die('TCPDF not found at: ' . $tcpdfPath);
}

require_once($tcpdfPath);
include 'db.php';

class MYPDF extends TCPDF {
    public function Header() {
        $this->SetFont('helvetica', 'B', 14);
        $this->Cell(0, 10, 'Inventory Records Report', 0, 1, 'C');
        $this->Ln(5);
    }

    public function Footer() {
        $this->SetY(-15);
        $this->SetFont('helvetica', 'I', 8);
        $this->Cell(0, 10, 'Page '.$this->getPage().'/'.$this->getNumPages(), 0, 0, 'C');
    }
}

try {
    ob_start();
    
    // Get filter parameters from GET request
    $start_date = $_GET['start_date'] ?? null;
    $end_date = $_GET['end_date'] ?? null;
    $time_period = $_GET['time_period'] ?? null;

    // Apply the same filtering logic as in records.php
    if ($time_period && !empty($time_period)) {
        $current_date = date('Y-m-d');
        
        switch ($time_period) {
            case 'current_week':
                $start_date = date('Y-m-d', strtotime('monday this week'));
                $end_date = $current_date;
                break;
            case 'current_month':
                $start_date = date('Y-m-01');
                $end_date = $current_date;
                break;
            case 'current_year':
                $start_date = date('Y-01-01');
                $end_date = $current_date;
                break;
        }
    }

    // Prepare SQL query to match records.php
    $sql = "SELECT 
                ir.id,
                i.name AS item_name,
                ir.action,
                ir.quantity_change,
                ir.previous_stock,
                ir.new_stock,
                ir.changed_by,
                ir.changed_at,
                i.current_stock,
                i.min_stock,
                i.category,
                i.supplier_id
            FROM inventory_records ir
            JOIN items i ON ir.item_id = i.id";

    $params = [];
    if ($start_date && $end_date) {
        $sql .= " WHERE ir.changed_at BETWEEN ? AND ?";
        $params = [$start_date . " 00:00:00", $end_date . " 23:59:59"];
    }

    $sql .= " ORDER BY ir.changed_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    
    $pdf = new MYPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
    $pdf->SetCreator(PDF_CREATOR);
    $pdf->SetAuthor('Inventory System');
    $pdf->SetTitle('Inventory Records Report');
    $pdf->SetMargins(10, 15, 10);
    $pdf->AddPage();
    $pdf->SetFont('helvetica', '', 8);

    // Add date range if filtered
    if ($start_date && $end_date) {
        $pdf->Cell(0, 6, 'Date Range: ' . $start_date . ' to ' . $end_date, 0, 1);
        $pdf->Ln(3);
    }

    // Create table header
    $headers = ['ID', 'Item', 'Qty Change', 'Action', 'Timestamp', 'Prev', 'New', 'Current', 'Min', 'Category', 'Supplier', 'Changed By'];
    $widths = [8, 25, 12, 15, 20, 10, 10, 10, 10, 15, 15, 15];
    
    $pdf->SetFont('helvetica', 'B', 8);
    foreach ($headers as $i => $header) {
        $pdf->Cell($widths[$i], 6, $header, 1);
    }
    $pdf->Ln();

    // Add table rows
    $pdf->SetFont('helvetica', '', 7);
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $pdf->Cell($widths[0], 6, $row['id'], 1);
        $pdf->Cell($widths[1], 6, $row['item_name'], 1);
        $pdf->Cell($widths[2], 6, $row['quantity_change'], 1, 0, 'C');
        $pdf->Cell($widths[3], 6, $row['action'], 1);
        $pdf->Cell($widths[4], 6, $row['changed_at'], 1);
        $pdf->Cell($widths[5], 6, $row['previous_stock'], 1, 0, 'C');
        $pdf->Cell($widths[6], 6, $row['new_stock'], 1, 0, 'C');
        $pdf->Cell($widths[7], 6, $row['current_stock'], 1, 0, 'C');
        $pdf->Cell($widths[8], 6, $row['min_stock'], 1, 0, 'C');
        $pdf->Cell($widths[9], 6, $row['category'], 1);
        $pdf->Cell($widths[10], 6, $row['supplier_id'], 1);
        $pdf->Cell($widths[11], 6, $row['changed_by'], 1);
        $pdf->Ln();
        
        // Add page break if we're near the bottom
        if ($pdf->GetY() > 250) {
            $pdf->AddPage();
            $pdf->SetFont('helvetica', 'B', 8);
            foreach ($headers as $i => $header) {
                $pdf->Cell($widths[$i], 6, $header, 1);
            }
            $pdf->Ln();
            $pdf->SetFont('helvetica', '', 7);
        }
    }

    ob_clean();
    $pdf->Output('inventory_records_'.date('Ymd_His').'.pdf', 'D');
    exit;

} catch (Exception $e) {
    ob_clean();
    header('Content-Type: text/plain');
    die('Error generating PDF: ' . $e->getMessage());
}