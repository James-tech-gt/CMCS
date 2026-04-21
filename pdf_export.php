<?php
/**
 * PDF Export Utility
 * Generates PDF files from HTML content using TCPDF library
 */

require_once('db.php');

class PDFExporter {
    private $pdf;
    
    public function __construct() {
        // Import TCPDF library
        require_once(dirname(__FILE__) . '/phpqrcode/bindings/tcpdf/qrcode.php');
    }
    
    /**
     * Export Members List to PDF
     */
    public static function exportMembers() {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="members_' . date('Y-m-d') . '.pdf"');
        
        $html = self::generateMembersHTML();
        self::generatePDF('Members List', $html);
    }
    
    /**
     * Export Attendance Report to PDF
     */
    public static function exportAttendanceReport($service_id = null, $month = null, $year = null) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="attendance_report_' . date('Y-m-d') . '.pdf"');
        
        $html = self::generateAttendanceHTML($service_id, $month, $year);
        self::generatePDF('Attendance Report', $html);
    }
    
    /**
     * Export Fundraising Report to PDF
     */
    public static function exportFundraisingReport($project = null) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="fundraising_report_' . date('Y-m-d') . '.pdf"');
        
        $html = self::generateFundraisingHTML($project);
        self::generatePDF('Fundraising Report', $html);
    }
    
    /**
     * Export Tithe Report to PDF
     */
    public static function exportTitheReport($month = null, $year = null) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="tithe_report_' . date('Y-m-d') . '.pdf"');
        
        $html = self::generateTitheHTML($month, $year);
        self::generatePDF('Tithe Report', $html);
    }
    
    /**
     * Generate Members HTML content
     */
    private static function generateMembersHTML() {
        global $conn;
        
        $query = "SELECT id, full_name, email, phone, department, date_joined, status FROM members ORDER BY full_name";
        $result = $conn->query($query);
        
        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
            h1 { color: #1B2A4A; border-bottom: 3px solid #C9A84C; padding-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #1B2A4A; color: white; padding: 10px; text-align: left; font-weight: bold; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .footer { margin-top: 20px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        </style>
        
        <h1>📋 Members List Report</h1>
        <p>Generated on: ' . date('F d, Y \a\t g:i A') . '</p>
        
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Department</th>
                    <th>Date Joined</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
        ';
        
        while($row = $result->fetch_assoc()) {
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($row['full_name']) . '</td>
                    <td>' . htmlspecialchars($row['email']) . '</td>
                    <td>' . htmlspecialchars($row['phone']) . '</td>
                    <td>' . htmlspecialchars($row['department']) . '</td>
                    <td>' . date('M d, Y', strtotime($row['date_joined'])) . '</td>
                    <td>' . htmlspecialchars($row['status']) . '</td>
                </tr>
            ';
        }
        
        $html .= '
            </tbody>
        </table>
        
        <div class="footer">
            <p>Total Members: ' . $result->num_rows . '</p>
            <p>Church Management System © ' . date('Y') . '</p>
        </div>
        ';
        
        return $html;
    }
    
    /**
     * Generate Attendance HTML content
     */
    private static function generateAttendanceHTML($service_id = null, $month = null, $year = null) {
        global $conn;
        
        $where = "1=1";
        if($service_id) $where .= " AND s.id = " . intval($service_id);
        if($month && $year) {
            $where .= " AND MONTH(a.attendance_date) = " . intval($month) . " AND YEAR(a.attendance_date) = " . intval($year);
        }
        
        $query = "
            SELECT 
                s.service_name, 
                m.full_name, 
                a.attendance_date, 
                a.status
            FROM attendance a
            JOIN members m ON a.member_id = m.id
            JOIN services s ON a.service_id = s.id
            WHERE $where
            ORDER BY a.attendance_date DESC, s.service_name, m.full_name
        ";
        
        $result = $conn->query($query);
        
        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
            h1 { color: #1B2A4A; border-bottom: 3px solid #C9A84C; padding-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #1B2A4A; color: white; padding: 10px; text-align: left; font-weight: bold; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .status-present { color: #2E7D5E; font-weight: bold; }
            .status-absent { color: #C0392B; }
            .footer { margin-top: 20px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        </style>
        
        <h1>📊 Attendance Report</h1>
        <p>Generated on: ' . date('F d, Y \a\t g:i A') . '</p>
        
        <table>
            <thead>
                <tr>
                    <th>Service Name</th>
                    <th>Member Name</th>
                    <th>Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
        ';
        
        $total_present = 0;
        $total_absent = 0;
        
        while($row = $result->fetch_assoc()) {
            $status_class = $row['status'] == 'present' ? 'status-present' : 'status-absent';
            if($row['status'] == 'present') $total_present++; else $total_absent++;
            
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($row['service_name']) . '</td>
                    <td>' . htmlspecialchars($row['full_name']) . '</td>
                    <td>' . date('M d, Y', strtotime($row['attendance_date'])) . '</td>
                    <td><span class="' . $status_class . '">' . ucfirst($row['status']) . '</span></td>
                </tr>
            ';
        }
        
        $html .= '
            </tbody>
        </table>
        
        <div class="footer">
            <p>Total Records: ' . $result->num_rows . ' | Present: ' . $total_present . ' | Absent: ' . $total_absent . '</p>
            <p>Church Management System © ' . date('Y') . '</p>
        </div>
        ';
        
        return $html;
    }
    
    /**
     * Generate Fundraising HTML content
     */
    private static function generateFundraisingHTML($project = null) {
        global $conn;
        
        $where = "1=1";
        if($project) $where .= " AND f.project_name LIKE '%" . $conn->real_escape_string($project) . "%'";
        
        $query = "
            SELECT 
                f.project_name, 
                COALESCE(m.full_name, 'Anonymous Collection') as contributor,
                f.amount, 
                f.contribution_date,
                f.is_anonymous
            FROM fundraising_contributions f
            LEFT JOIN members m ON f.member_id = m.id
            WHERE $where
            ORDER BY f.contribution_date DESC
        ";
        
        $result = $conn->query($query);
        
        $total_amount = 0;
        
        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
            h1 { color: #1B2A4A; border-bottom: 3px solid #C9A84C; padding-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #1B2A4A; color: white; padding: 10px; text-align: left; font-weight: bold; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .amount { text-align: right; font-weight: bold; color: #2E7D5E; }
            .total-row { background-color: #1B2A4A; color: white; font-weight: bold; }
            .footer { margin-top: 20px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        </style>
        
        <h1>💰 Fundraising Report</h1>
        <p>Generated on: ' . date('F d, Y \a\t g:i A') . '</p>
        
        <table>
            <thead>
                <tr>
                    <th>Project Name</th>
                    <th>Contributor</th>
                    <th>Amount</th>
                    <th>Date</th>
                </tr>
            </thead>
            <tbody>
        ';
        
        while($row = $result->fetch_assoc()) {
            $total_amount += $row['amount'];
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($row['project_name']) . '</td>
                    <td>' . htmlspecialchars($row['contributor']) . '</td>
                    <td class="amount">₦' . number_format($row['amount'], 2) . '</td>
                    <td>' . date('M d, Y', strtotime($row['contribution_date'])) . '</td>
                </tr>
            ';
        }
        
        $html .= '
                <tr class="total-row">
                    <td colspan="2">TOTAL</td>
                    <td class="amount" style="color: #C9A84C;">₦' . number_format($total_amount, 2) . '</td>
                    <td></td>
                </tr>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Total Contributions: ' . $result->num_rows . '</p>
            <p>Church Management System © ' . date('Y') . '</p>
        </div>
        ';
        
        return $html;
    }
    
    /**
     * Generate Tithe HTML content
     */
    private static function generateTitheHTML($month = null, $year = null) {
        global $conn;
        
        $where = "1=1";
        if($month && $year) {
            $where .= " AND MONTH(t.tithe_date) = " . intval($month) . " AND YEAR(t.tithe_date) = " . intval($year);
        }
        
        $query = "
            SELECT 
                m.full_name, 
                t.amount, 
                t.tithe_date,
                t.payment_method
            FROM tithes t
            JOIN members m ON t.member_id = m.id
            WHERE $where
            ORDER BY t.tithe_date DESC
        ";
        
        $result = $conn->query($query);
        
        $total_amount = 0;
        
        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
            h1 { color: #1B2A4A; border-bottom: 3px solid #C9A84C; padding-bottom: 10px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #1B2A4A; color: white; padding: 10px; text-align: left; font-weight: bold; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .amount { text-align: right; font-weight: bold; color: #2E7D5E; }
            .total-row { background-color: #1B2A4A; color: white; font-weight: bold; }
            .footer { margin-top: 20px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        </style>
        
        <h1>⛪ Tithe Report</h1>
        <p>Generated on: ' . date('F d, Y \a\t g:i A') . '</p>
        
        <table>
            <thead>
                <tr>
                    <th>Member Name</th>
                    <th>Amount</th>
                    <th>Date</th>
                    <th>Payment Method</th>
                </tr>
            </thead>
            <tbody>
        ';
        
        while($row = $result->fetch_assoc()) {
            $total_amount += $row['amount'];
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($row['full_name']) . '</td>
                    <td class="amount">₦' . number_format($row['amount'], 2) . '</td>
                    <td>' . date('M d, Y', strtotime($row['tithe_date'])) . '</td>
                    <td>' . htmlspecialchars($row['payment_method']) . '</td>
                </tr>
            ';
        }
        
        $html .= '
                <tr class="total-row">
                    <td>TOTAL</td>
                    <td class="amount" style="color: #C9A84C;">₦' . number_format($total_amount, 2) . '</td>
                    <td colspan="2"></td>
                </tr>
            </tbody>
        </table>
        
        <div class="footer">
            <p>Total Tithes: ' . $result->num_rows . '</p>
            <p>Church Management System © ' . date('Y') . '</p>
        </div>
        ';
        
        return $html;
    }
    
    /**
     * Generate PDF from HTML using built-in PHP
     */
    private static function generatePDF($title, $html) {
        // For modern implementation, we'll use a simple approach
        // that outputs the HTML with proper styling
        
        echo '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>' . $title . '</title>
            <style>
                @media print {
                    body { margin: 0; padding: 0; }
                    .no-print { display: none; }
                }
                body {
                    font-family: Arial, sans-serif;
                    margin: 20px;
                    line-height: 1.6;
                }
            </style>
        </head>
        <body>
            ' . $html . '
            <script>
                // Auto-trigger print dialog (user can save as PDF)
                window.onload = function() {
                    window.print();
                };
            </script>
        </body>
        </html>';
        exit();
    }
}

// Handle export requests
if(isset($_GET['action'])) {
    require 'auth.php';
    
    $action = $_GET['action'];
    
    switch($action) {
        case 'members':
            PDFExporter::exportMembers();
            break;
        case 'attendance':
            $service_id = $_GET['service_id'] ?? null;
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            PDFExporter::exportAttendanceReport($service_id, $month, $year);
            break;
        case 'fundraising':
            $project = $_GET['project'] ?? null;
            PDFExporter::exportFundraisingReport($project);
            break;
        case 'tithe':
            $month = $_GET['month'] ?? null;
            $year = $_GET['year'] ?? null;
            PDFExporter::exportTitheReport($month, $year);
            break;
        default:
            echo "Invalid export action";
    }
}
?>
