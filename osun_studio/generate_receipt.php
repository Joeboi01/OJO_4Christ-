<?php
require_once "includes/db.php";
require_once "includes/fpdf.php";

$finance_id = isset($_GET['finance_id']) ? (int)$_GET['finance_id'] : 0;

if ($finance_id <= 0) {
    die("Invalid finance ID.");
}

// Fetch all necessary data in one go using JOINs
$sql = "SELECT
            c.firstname, c.lastname, c.phone,
            f.total_amount, f.deposit_paid, f.balance, f.order_date, f.collection_date,
            s.style_url, s.notes,
            m.gender, m.measurement_data
        FROM finances f
        JOIN customers c ON f.customer_id = c.id
        JOIN styles s ON f.style_id = s.id
        JOIN measurements m ON s.measurement_id = m.id
        WHERE f.id = ?";

$data = null;
if ($stmt = $mysqli->prepare($sql)) {
    $stmt->bind_param("i", $finance_id);
    $stmt->execute();
    $result = $stmt->get_result();
    if ($result->num_rows == 1) {
        $data = $result->fetch_assoc();
    }
    $stmt->close();
}

$mysqli->close();

if (!$data) {
    die("Could not find order details.");
}

// Custom PDF class to create header and footer
class PDF extends FPDF
{
    // Page header
    function Header()
    {
        // Logo - you can use a path to your logo image
        // $this->Image('path/to/logo.png', 10, 6, 30);
        $this->SetFont('Arial', 'B', 20);
        $this->Cell(0, 10, 'Osun Studio', 0, 1, 'C');
        $this->SetFont('Arial', '', 10);
        $this->Cell(0, 5, '123 Fashion Ave, Style City, NG', 0, 1, 'C');
        $this->Ln(10);
    }

    // Page footer
    function Footer()
    {
        $this->SetY(-15);
        $this->SetFont('Arial', 'I', 8);
        $this->Cell(0, 10, 'Thank you for your patronage!', 0, 0, 'C');
    }
}

// Create instance of PDF class
$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial', '', 12);

// Receipt Title
$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(0, 10, 'Official Receipt', 0, 1, 'L');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(0, 5, 'Receipt #: OS-' . str_pad($finance_id, 4, '0', STR_PAD_LEFT), 0, 1, 'L');
$pdf->Cell(0, 5, 'Date: ' . date('Y-m-d'), 0, 1, 'L');
$pdf->Ln(10);

// Customer Information
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 7, 'Customer Details', 1, 1, 'L');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(40, 7, 'Name:', 0);
$pdf->Cell(0, 7, htmlspecialchars($data['firstname'] . ' ' . $data['lastname']), 0, 1);
$pdf->Cell(40, 7, 'Phone:', 0);
$pdf->Cell(0, 7, htmlspecialchars($data['phone']), 0, 1);
$pdf->Ln(10);

// Order Details
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 7, 'Order Summary', 1, 1, 'L');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(40, 7, 'Style Notes:', 0);
$pdf->MultiCell(0, 7, htmlspecialchars($data['notes']));
$pdf->Cell(40, 7, 'Style URL:', 0);
$pdf->MultiCell(0, 7, htmlspecialchars($data['style_url']));
$pdf->Ln(5);

// Measurements Summary
$measurements = json_decode($data['measurement_data'], true);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(0, 7, 'Measurements (' . ucfirst($data['gender']) . ')', 0, 1);
$pdf->SetFont('Arial', '', 9);
$measurement_str = '';
foreach ($measurements as $key => $value) {
    if(!empty($value)){
        $measurement_str .= ucfirst(str_replace('_', ' ', $key)) . ': ' . htmlspecialchars($value) . ', ';
    }
}
$pdf->MultiCell(0, 5, rtrim($measurement_str, ', '));
$pdf->Ln(10);

// Financial Details
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 7, 'Financial Details', 1, 1, 'L');
$pdf->SetFont('Arial', '', 10);
$pdf->Cell(130, 7, 'Total Amount:', 1, 0, 'R');
$pdf->Cell(0, 7, '$' . number_format($data['total_amount'], 2), 1, 1);
$pdf->Cell(130, 7, 'Deposit Paid:', 1, 0, 'R');
$pdf->Cell(0, 7, '$' . number_format($data['deposit_paid'], 2), 1, 1);
$pdf->SetFont('Arial', 'B', 10);
$pdf->Cell(130, 7, 'Balance Due:', 1, 0, 'R');
$pdf->Cell(0, 7, '$' . number_format($data['balance'], 2), 1, 1);
$pdf->Ln(10);

// Collection Date
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(0, 10, 'Expected Collection Date: ' . htmlspecialchars($data['collection_date']), 0, 1, 'C');

// Output the PDF
$pdf->Output('D', 'Receipt_OS-' . $finance_id . '.pdf');
exit;
?>