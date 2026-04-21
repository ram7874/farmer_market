<?php
/**
 * Generate Invoice PDF
 * Creates professional PDF invoice for orders using TCPDF library
 * 
 * Features:
 * - Professional PDF layout with branding
 * - Security: Only logged-in users can download their own invoices
 * - Automatic download with order number as filename
 * 
 * Requirements:
 * - TCPDF library must be installed in /tcpdf/ folder
 * - Download from: https://github.com/tecnickcom/TCPDF
 * - Or install via Composer: composer require tecnickcom/tcpdf
 */

// Start output buffering to capture any accidental whitespace/errors
ob_start();

// Start session and include required files
session_start();
include 'config/database.php';
include 'includes/functions.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    die('Access denied. Please login to download invoice.');
}

$user_id = $_SESSION['user_id'];
$order_id = isset($_GET['order_id']) ? intval($_GET['order_id']) : 0;

// Validate order ID
if ($order_id <= 0) {
    die('Invalid order ID');
}

// SECURITY: Fetch order only if it belongs to logged-in user
// This prevents users from downloading other users' invoices
$sql = "SELECT o.*, u.name as customer_name, u.email as customer_email 
        FROM orders o 
        LEFT JOIN users u ON o.user_id = u.id
        WHERE o.id = ? AND o.user_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

// If order not found or doesn't belong to user, deny access
if (!$order) {
    die('Order not found or access denied. You can only download your own invoices.');
}

// Get order items with product details
$sql = "SELECT oi.*, p.name as product_name 
        FROM order_items oi 
        LEFT JOIN products p ON oi.product_id = p.id 
        WHERE oi.order_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order_items = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Include TCPDF library
// Check if TCPDF is available
$tcpdf_paths = [
    'tcpdf/tcpdf.php',
    'vendor/tecnickcom/tcpdf/tcpdf.php',
    '../tcpdf/tcpdf.php',
    '../../tcpdf/tcpdf.php'
];

$tcpdf_loaded = false;
foreach ($tcpdf_paths as $path) {
    if (file_exists($path)) {
        require_once($path);
        $tcpdf_loaded = true;
        break;
    }
}

if (!$tcpdf_loaded) {
    die('
    <div style="font-family: Arial, sans-serif; max-width: 600px; margin: 50px auto; padding: 20px; border: 1px solid #ddd; border-radius: 8px;">
        <h2 style="color: #dc3545;">TCPDF Library Not Found</h2>
        <p>The TCPDF library is required to generate PDF invoices.</p>
        <h3>Installation Options:</h3>
        <h4>Option 1: Direct Download</h4>
        <ol>
            <li>Download TCPDF from: <a href="https://github.com/tecnickcom/TCPDF" target="_blank">https://github.com/tecnickcom/TCPDF</a></li>
            <li>Extract the ZIP file</li>
            <li>Rename the folder to <code>tcpdf</code></li>
            <li>Place it in your project root folder</li>
        </ol>
        <h4>Option 2: Using Composer</h4>
        <p>Run this command in your project folder:</p>
        <code style="background: #f8f9fa; padding: 10px; display: block; margin: 10px 0;">composer require tecnickcom/tcpdf</code>
        <p><a href="invoice.php?order_id=' . $order_id . '" style="background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 4px; display: inline-block; margin-top: 10px;">← Back to Invoice Preview</a></p>
    </div>
    ');
}

// Create new PDF document
$pdf = new TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);

// Set document information
$pdf->SetCreator('Kisan Bazaar - Farmers Market');
$pdf->SetAuthor('Kisan Bazaar');
$pdf->SetTitle('Invoice ' . $order['order_number']);
$pdf->SetSubject('Order Invoice');
$pdf->SetKeywords('Invoice, Kisan Bazaar, Order, ' . $order['order_number']);

// Remove default header/footer
$pdf->setPrintHeader(false);
$pdf->setPrintFooter(false);

// Set margins
$pdf->SetMargins(15, 15, 15);

// Add a page
$pdf->AddPage();

// Set font
$pdf->SetFont('helvetica', '', 10);

// ============================================
// INVOICE DESIGN
// ============================================

// Colors
$primary_color = array(40, 167, 69); // Green #28a745
$secondary_color = array(32, 201, 151); // Teal #20c997
$light_gray = array(248, 249, 250);
$white = array(255, 255, 255);

// Header Section with Green Background
$pdf->SetFillColor($primary_color[0], $primary_color[1], $primary_color[2]);
$pdf->Rect(0, 0, 220, 45, 'F');

// Logo and Company Name
$pdf->SetFont('helvetica', 'B', 24);
$pdf->SetTextColor(255, 255, 255);
$pdf->Cell(0, 12, 'Kisan Bazaar', 0, true, 'L', false);

$pdf->SetFont('helvetica', '', 10);
$pdf->Cell(0, 6, 'Farmers Marketplace - Fresh Produce Direct from Farms', 0, true, 'L', false);

// Invoice Title and Number (Right side)
$pdf->SetXY(130, 10);
$pdf->SetFont('helvetica', 'B', 18);
$pdf->Cell(0, 10, 'INVOICE', 0, true, 'R', false);

$pdf->SetFont('helvetica', '', 11);
$pdf->Cell(0, 6, '#' . $order['order_number'], 0, true, 'R', false);

// Move to next section
$pdf->SetY(50);

// ============================================
// BILL TO & ORDER INFO - Two Column Layout
// ============================================

// Save current Y position
$start_y = $pdf->GetY();

// Bill To Section (Left side) - First
$pdf->SetTextColor(40, 167, 69); // Green color
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(90, 8, 'BILL TO:', 0, true, 'L', false);

$pdf->SetTextColor(0, 0, 0); // Black color
$pdf->SetFont('helvetica', 'B', 10);
$pdf->Cell(90, 6, $order['NAME'], 0, true, 'L', false);

$pdf->SetFont('helvetica', '', 10);
$pdf->MultiCell(90, 6, $order['address'], 0, 'L', false, 1);
$pdf->Cell(90, 6, $order['CITY'] . ', ' . $order['state'] . ' ' . $order['ZIP'], 0, true, 'L', false);
$pdf->Cell(90, 6, 'Phone: ' . $order['PHONE'], 0, true, 'L', false);
$pdf->Cell(90, 6, 'Email: ' . $order['EMAIL'], 0, true, 'L', false);

// Get the end Y position of Bill To section
$bill_to_end_y = $pdf->GetY();

// Reset to start position for Order Info (Right side)
$pdf->SetXY(110, $start_y);

// Order Info Section (Right side)
$pdf->SetTextColor(40, 167, 69); // Green color
$pdf->SetFont('helvetica', 'B', 11);
$pdf->Cell(0, 8, 'ORDER INFO:', 0, true, 'L', false);

$pdf->SetTextColor(0, 0, 0); // Black color
$pdf->SetFont('helvetica', '', 10);
$pdf->SetX(110);
$pdf->Cell(0, 6, 'Order Date: ' . date('F j, Y', strtotime($order['created_at'])), 0, true, 'L', false);
$pdf->SetX(110);
$pdf->Cell(0, 6, 'Payment Method: ' . strtoupper($order['payment_method']), 0, true, 'L', false);

// Payment Status with color coding
$payment_status = ($order['status'] == 'completed') ? 'Paid' : (($order['status'] == 'cancelled') ? 'Cancelled' : 'Pending');
$pdf->SetX(110);
$pdf->Cell(0, 6, 'Payment Status: ' . $payment_status, 0, true, 'L', false);
$pdf->SetX(110);
$pdf->Cell(0, 6, 'Order Status: ' . ucfirst($order['status']), 0, true, 'L', false);

// Get the maximum Y position between both sections
$section_end_y = max($bill_to_end_y, $pdf->GetY());
$pdf->SetY($section_end_y + 5);

// Line separator
$pdf->Ln(3);
$pdf->SetDrawColor(40, 167, 69);
$pdf->Line(15, $pdf->GetY(), 195, $pdf->GetY());
$pdf->Ln(8);

// Table Header
$pdf->SetFillColor($light_gray[0], $light_gray[1], $light_gray[2]);
$pdf->SetFont('helvetica', 'B', 10);
$pdf->SetTextColor(0, 0, 0);

// Column widths
$col_num = 15;
$col_product = 85;
$col_qty = 25;
$col_price = 30;
$col_subtotal = 30;

$pdf->Cell($col_num, 12, '#', 1, 0, 'C', true);
$pdf->Cell($col_product, 12, 'Product', 1, 0, 'L', true);
$pdf->Cell($col_qty, 12, 'Qty', 1, 0, 'C', true);
$pdf->Cell($col_price, 12, 'Price', 1, 0, 'R', true);
$pdf->Cell($col_subtotal, 12, 'Subtotal', 1, 1, 'R', true);

// Table Rows - Using Rs. instead of ₹ symbol for better compatibility
$pdf->SetFont('helvetica', '', 10);
$pdf->SetFillColor(255, 255, 255);
$serial = 1;

foreach ($order_items as $item) {
    $pdf->Cell($col_num, 10, $serial++, 1, 0, 'C', false);
    $pdf->Cell($col_product, 10, $item['product_name'], 1, 0, 'L', false);
    $pdf->Cell($col_qty, 10, number_format($item['quantity'], 2) . ' kg', 1, 0, 'C', false);
    $pdf->Cell($col_price, 10, 'Rs. ' . number_format($item['price'], 2), 1, 0, 'R', false);
    $pdf->Cell($col_subtotal, 10, 'Rs. ' . number_format($item['subtotal'], 2), 1, 1, 'R', false);
}

// Totals Section
$pdf->Ln(5);

// Calculate positions for right-aligned totals
$totals_x = 130;
$label_width = 50;
$value_width = 30;

// Subtotal
$pdf->SetFont('helvetica', '', 10);
$pdf->Cell($totals_x, 8, 'Subtotal:', 0, 0, 'R', false);
$pdf->Cell($value_width, 8, 'Rs. ' . number_format($order['SUBTOTAL'], 2), 1, 1, 'R', false);

// Shipping
$pdf->Cell($totals_x, 8, 'Shipping:', 0, 0, 'R', false);
$pdf->Cell($value_width, 8, 'Rs. ' . number_format($order['shipping'], 2), 1, 1, 'R', false);

// Total (highlighted with green background)
$pdf->SetFillColor($primary_color[0], $primary_color[1], $primary_color[2]);
$pdf->SetTextColor(255, 255, 255);
$pdf->SetFont('helvetica', 'B', 12);
$pdf->Cell($totals_x, 12, 'TOTAL:', 0, 0, 'R', true);
$pdf->Cell($value_width, 12, 'Rs. ' . number_format($order['total'], 2), 1, 1, 'R', true);

// Reset text color
$pdf->SetTextColor(0, 0, 0);

// Footer Section
$pdf->Ln(15);
$pdf->SetFont('helvetica', 'I', 9);
$pdf->SetTextColor(100, 100, 100);
$pdf->Cell(0, 6, 'Thank you for shopping with Kisan Bazaar!', 0, true, 'C', false);
$pdf->Cell(0, 6, 'For any queries, contact us at info@farmersmarket.com | Phone: +91 9876543210', 0, true, 'C', false);

// Add page border
$pdf->SetDrawColor(200, 200, 200);
$pdf->Rect(10, 10, 190, 277, 'D');

// Output the PDF
// D = Download (forces download)
// I = Display in browser
// F = Save to file
$filename = 'Invoice_' . $order['order_number'] . '.pdf';

// Clean any accidental output (like spaces or newlines in included files)
if (ob_get_length()) {
    ob_end_clean();
}

$pdf->Output($filename, 'D');

// If you want to save to a folder instead of downloading, use:
// $pdf->Output('invoices/' . $filename, 'F');
