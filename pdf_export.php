<?php
/**
 * Report export utility.
 *
 * Note:
 * This project currently does not ship with a full PDF engine. The previous
 * implementation sent HTML content with a PDF content type, which caused the
 * downloaded file to be corrupt. We now render a print-friendly HTML page that
 * opens in a new tab and can be saved as PDF from the browser print dialog.
 */

require_once('db.php');

class PDFExporter {
    /**
     * Export Members List
     */
    public static function exportMembers() {
        $html = self::generateMembersHTML();
        self::renderPrintableDocument('Members List', $html);
    }
    
    /**
     * Export Attendance Report
     */
    public static function exportAttendanceReport($service_id = null, $month = null, $year = null) {
        $html = self::generateAttendanceHTML($service_id, $month, $year);
        self::renderPrintableDocument('Attendance Report', $html);
    }
    
    /**
     * Export Fundraising Report
     */
    public static function exportFundraisingReport($project = null) {
        $html = self::generateFundraisingHTML($project);
        self::renderPrintableDocument('Fundraising Report', $html);
    }
    
    /**
     * Export Tithe Report
     */
    public static function exportTitheReport($month = null, $year = null) {
        $html = self::generateTitheHTML($month, $year);
        self::renderPrintableDocument('Tithe Report', $html);
    }

    /**
     * Export Finance Report
     */
    public static function exportFinanceReport($year = null) {
        $html = self::generateFinanceHTML($year);
        self::renderPrintableDocument('Finance Report', $html);
    }
    
    /**
     * Generate Members HTML content
     */
    private static function generateMembersHTML() {
        global $conn;
        
        $query = "SELECT id, full_name, email, phone, department, date_joined FROM members ORDER BY full_name";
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
        
        <h1><i class="fa-solid fa-users me-1"></i>Members List Report</h1>
        <p>Generated on: ' . date('F d, Y \a\t g:i A') . '</p>
        
        <table>
            <thead>
                <tr>
                    <th>Full Name</th>
                    <th>Email</th>
                    <th>Phone</th>
                    <th>Department</th>
                    <th>Date Joined</th>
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
                    <td>' . (!empty($row['date_joined']) ? date('M d, Y', strtotime($row['date_joined'])) : '-') . '</td>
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
            $where .= " AND MONTH(s.service_date) = " . intval($month) . " AND YEAR(s.service_date) = " . intval($year);
        }
        
        $query = "
            SELECT 
                s.service_name, 
                m.full_name, 
                s.service_date,
                a.status
            FROM attendance a
            JOIN members m ON a.member_id = m.id
            JOIN services s ON a.service_id = s.id
            WHERE $where
            ORDER BY s.service_date DESC, s.service_name, m.full_name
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
        
        <h1><i class="fa-solid fa-chart-column me-1"></i>Attendance Report</h1>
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
                    <td>' . date('M d, Y', strtotime($row['service_date'])) . '</td>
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

        if($project) {
            $stmt = $conn->prepare("
                SELECT
                    f.project_name,
                    COALESCE(m.full_name, 'Anonymous Collection') as contributor,
                    f.amount,
                    f.contribution_date,
                    f.is_anonymous
                FROM fundraising_contributions f
                LEFT JOIN members m ON f.member_id = m.id
                WHERE f.project_name = ?
                ORDER BY f.contribution_date DESC
            ");
            $stmt->bind_param("s", $project);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $query = "
                SELECT 
                    f.project_name, 
                    COALESCE(m.full_name, 'Anonymous Collection') as contributor,
                    f.amount, 
                    f.contribution_date,
                    f.is_anonymous
                FROM fundraising_contributions f
                LEFT JOIN members m ON f.member_id = m.id
                ORDER BY f.contribution_date DESC
            ";

            $result = $conn->query($query);
        }
        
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
        
        <h1><i class="fa-solid fa-sack-dollar me-1"></i>Fundraising Report</h1>
        ' . ($project ? '<p>Project: ' . htmlspecialchars($project) . '</p>' : '') . '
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
                    <td class="amount">GHS ' . number_format($row['amount'], 2) . '</td>
                    <td>' . date('M d, Y', strtotime($row['contribution_date'])) . '</td>
                </tr>
            ';
        }
        
        $html .= '
                <tr class="total-row">
                    <td colspan="2">TOTAL</td>
                    <td class="amount" style="color: #C9A84C;">GHS ' . number_format($total_amount, 2) . '</td>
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

        $filter_month = '';
        if(is_string($month) && preg_match('/^\d{4}-\d{2}$/', $month)) {
            $filter_month = $month;
        } elseif($month && $year) {
            $filter_month = sprintf('%04d-%02d', intval($year), intval($month));
        }

        if($filter_month !== '') {
            $stmt = $conn->prepare("
                SELECT
                    m.full_name,
                    m.department,
                    t.amount,
                    t.date_paid,
                    t.month_covered,
                    t.payment_method
                FROM tithes t
                JOIN members m ON t.member_id = m.id
                WHERE DATE_FORMAT(t.date_paid, '%Y-%m') = ?
                ORDER BY t.date_paid DESC, m.full_name ASC
            ");
            $stmt->bind_param("s", $filter_month);
            $stmt->execute();
            $result = $stmt->get_result();
        } else {
            $query = "
                SELECT
                    m.full_name,
                    m.department,
                    t.amount,
                    t.date_paid,
                    t.month_covered,
                    t.payment_method
                FROM tithes t
                JOIN members m ON t.member_id = m.id
                ORDER BY t.date_paid DESC, m.full_name ASC
            ";
            $result = $conn->query($query);
        }
        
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
        
        <h1><i class="fa-solid fa-church me-1"></i>Tithe Report</h1>
        ' . ($filter_month !== '' ? '<p>Month: ' . htmlspecialchars(date('F Y', strtotime($filter_month . '-01'))) . '</p>' : '') . '
        <p>Generated on: ' . date('F d, Y \a\t g:i A') . '</p>
        
        <table>
            <thead>
                <tr>
                    <th>Member Name</th>
                    <th>Department</th>
                    <th>Month Covered</th>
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
                    <td>' . htmlspecialchars($row['department'] ?? '-') . '</td>
                    <td>' . htmlspecialchars($row['month_covered'] ?? '-') . '</td>
                    <td class="amount">GHS ' . number_format($row['amount'], 2) . '</td>
                    <td>' . date('M d, Y', strtotime($row['date_paid'])) . '</td>
                    <td>' . htmlspecialchars($row['payment_method']) . '</td>
                </tr>
            ';
        }
        
        $html .= '
                <tr class="total-row">
                    <td colspan="3">TOTAL</td>
                    <td class="amount" style="color: #C9A84C;">GHS ' . number_format($total_amount, 2) . '</td>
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
     * Generate Finance HTML content
     */
    private static function generateFinanceHTML($year = null) {
        global $conn;

        $filter_year = $year ? intval($year) : intval(date('Y'));
        if($filter_year < 2000 || $filter_year > 2100) {
            $filter_year = intval(date('Y'));
        }

        $stmt = $conn->prepare("
            SELECT
                SUM(f.total_tithe) as tithe,
                SUM(f.total_offering) as offering,
                SUM(f.total_special) as special,
                (SUM(f.total_tithe) + SUM(f.total_offering) + SUM(f.total_special)) as grand
            FROM service_finance f
            JOIN services s ON f.service_id = s.id
            WHERE YEAR(s.service_date) = ?
        ");
        $stmt->bind_param("i", $filter_year);
        $stmt->execute();
        $totals = $stmt->get_result()->fetch_assoc();

        $total_tithe = $totals['tithe'] ?? 0;
        $total_offering = $totals['offering'] ?? 0;
        $total_special = $totals['special'] ?? 0;
        $grand_total = $totals['grand'] ?? 0;

        $stmt2 = $conn->prepare("
            SELECT
                s.service_name,
                s.service_date,
                s.service_type,
                f.total_tithe,
                f.total_offering,
                f.total_special,
                f.notes,
                (f.total_tithe + f.total_offering + f.total_special) as total
            FROM service_finance f
            JOIN services s ON f.service_id = s.id
            WHERE YEAR(s.service_date) = ?
            ORDER BY s.service_date DESC
        ");
        $stmt2->bind_param("i", $filter_year);
        $stmt2->execute();
        $records = $stmt2->get_result();

        $html = '
        <style>
            body { font-family: Arial, sans-serif; font-size: 11px; color: #333; }
            h1 { color: #1B2A4A; border-bottom: 3px solid #C9A84C; padding-bottom: 10px; }
            .summary { margin: 20px 0; display: flex; gap: 12px; flex-wrap: wrap; }
            .summary-box {
                border: 1px solid #ddd;
                border-left: 4px solid #1B2A4A;
                padding: 12px;
                min-width: 180px;
                background: #f9f9f9;
            }
            .summary-box strong { display: block; color: #1B2A4A; margin-bottom: 6px; }
            table { width: 100%; border-collapse: collapse; margin-top: 20px; }
            th { background-color: #1B2A4A; color: white; padding: 10px; text-align: left; font-weight: bold; }
            td { padding: 8px; border-bottom: 1px solid #ddd; }
            tr:nth-child(even) { background-color: #f9f9f9; }
            .footer { margin-top: 20px; font-size: 10px; color: #666; border-top: 1px solid #ddd; padding-top: 10px; }
        </style>

        <h1>Finance Report</h1>
        <p>Year: ' . $filter_year . '</p>
        <p>Generated on: ' . date('F d, Y \a\t g:i A') . '</p>

        <div class="summary">
            <div class="summary-box">
                <strong>Grand Total</strong>
                GHS ' . number_format($grand_total, 2) . '
            </div>
            <div class="summary-box">
                <strong>Total Tithe</strong>
                GHS ' . number_format($total_tithe, 2) . '
            </div>
            <div class="summary-box">
                <strong>Total Offering</strong>
                GHS ' . number_format($total_offering, 2) . '
            </div>
            <div class="summary-box">
                <strong>Total Special Seed</strong>
                GHS ' . number_format($total_special, 2) . '
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Service</th>
                    <th>Type</th>
                    <th>Date</th>
                    <th>Tithe</th>
                    <th>Offering</th>
                    <th>Special</th>
                    <th>Total</th>
                    <th>Notes</th>
                </tr>
            </thead>
            <tbody>
        ';

        while($row = $records->fetch_assoc()) {
            $html .= '
                <tr>
                    <td>' . htmlspecialchars($row['service_name']) . '</td>
                    <td>' . htmlspecialchars($row['service_type'] ?: 'Special') . '</td>
                    <td>' . date('M d, Y', strtotime($row['service_date'])) . '</td>
                    <td>GHS ' . number_format($row['total_tithe'], 2) . '</td>
                    <td>GHS ' . number_format($row['total_offering'], 2) . '</td>
                    <td>GHS ' . number_format($row['total_special'], 2) . '</td>
                    <td>GHS ' . number_format($row['total'], 2) . '</td>
                    <td>' . htmlspecialchars($row['notes'] ?? '-') . '</td>
                </tr>
            ';
        }

        $html .= '
            </tbody>
        </table>

        <div class="footer">
            <p>Church Management System © ' . date('Y') . '</p>
        </div>
        ';

        return $html;
    }

    /**
     * Render a print-friendly document that users can save as PDF.
     */
    private static function renderPrintableDocument($title, $html) {
        if (ob_get_length()) {
            ob_clean();
        }

        header('Content-Type: text/html; charset=UTF-8');
        
        echo '<!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <title>' . $title . '</title>
            <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
            <style>
                @page {
                    size: A4;
                    margin: 12mm;
                }
                @media print {
                    body { margin: 0; padding: 0; }
                    .no-print { display: none; }
                }
                body {
                    font-family: Arial, sans-serif;
                    margin: 20px;
                    line-height: 1.6;
                    color: #222;
                    background: #fff;
                }
                .print-toolbar {
                    margin-bottom: 20px;
                    display: flex;
                    justify-content: flex-end;
                    gap: 10px;
                }
                .print-button {
                    border: none;
                    background: #1B2A4A;
                    color: #fff;
                    padding: 10px 16px;
                    cursor: pointer;
                    border-radius: 6px;
                    font-size: 14px;
                }
                .print-button.secondary {
                    background: #C9A84C;
                    color: #1B2A4A;
                }
            </style>
        </head>
        <body>
            <div class="print-toolbar no-print">
                <button class="print-button" onclick="window.print()">Print / Save as PDF</button>
                <button class="print-button secondary" onclick="window.close()">Close</button>
            </div>
            ' . $html . '
            <script>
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
        case 'finance':
            $year = $_GET['year'] ?? null;
            PDFExporter::exportFinanceReport($year);
            break;
        default:
            echo "Invalid export action";
    }
}
?>
