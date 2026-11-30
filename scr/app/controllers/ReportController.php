<?php
class ReportController extends Controller
{
    private function authorize()
    {
        $this->requireRole('admin');
    }

    private function filters()
    {
        $today = new DateTimeImmutable('today');
        $defaultStart = $today->modify('first day of this month')->format('Y-m-d');
        $defaultEnd = $today->format('Y-m-d');
        $start = $this->validDate($_GET['from'] ?? '') ?: $defaultStart;
        $end = $this->validDate($_GET['to'] ?? '') ?: $defaultEnd;
        if ($start > $end) {
            $start = $defaultStart;
            $end = $defaultEnd;
        }
        return ['from' => $start, 'to' => $end];
    }

    private function validDate($value)
    {
        if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        return $date && $date->format('Y-m-d') === $value ? $value : null;
    }

    private function pageData($title, $filters, $report, $extra = [])
    {
        return array_merge([
            'title' => $title,
            'filters' => $filters,
            'report' => $report,
        ], $extra);
    }

    public function index()
    {
        $this->authorize();
        $filters = $this->filters();
        $report = $this->model('ReportModel')->overview($filters['from'], $filters['to']);
        $this->view('admin/reports/index', $this->pageData('Báo cáo tổng quan', $filters, $report));
    }

    public function services()
    {
        $this->authorize();
        $filters = $this->filters();
        $model = $this->model('ReportModel');
        $pagination = $this->paginationData($model->countServiceRows());
        $rows = $model->serviceRows($filters['from'], $filters['to'], $pagination['perPage'], $pagination['offset']);
        $allRows = $model->serviceRows($filters['from'], $filters['to']);
        $this->view('admin/reports/services', $this->pageData(
            'Báo cáo theo dịch vụ',
            $filters,
            $rows,
            ['categorySeries' => $model->serviceCategories($allRows), 'printRows' => $allRows]
        ) + $pagination);
    }

    public function technicians()
    {
        $this->authorize();
        $filters = $this->filters();
        $model = $this->model('ReportModel');
        $pagination = $this->paginationData($model->countTechnicianRows());
        $rows = $model->technicianRows($filters['from'], $filters['to'], $pagination['perPage'], $pagination['offset']);
        $chartRows = $model->technicianRows($filters['from'], $filters['to']);
        $this->view('admin/reports/technicians', $this->pageData(
            'Báo cáo theo kỹ thuật viên',
            $filters,
            $rows
        ) + $pagination + ['chartRows' => $chartRows, 'printRows' => $chartRows]);
    }

    public function status()
    {
        $this->authorize();
        $filters = $this->filters();
        $model = $this->model('ReportModel');
        $this->view('admin/reports/status', $this->pageData(
            'Báo cáo trạng thái',
            $filters,
            ['statuses' => $model->statusRows($filters['from'], $filters['to']),
                'priorities' => $model->priorityRows($filters['from'], $filters['to'])]
        ));
    }

    public function parts()
    {
        $this->authorize();
        $filters = $this->filters();
        $model = $this->model('ReportModel');
        $pagination = $this->paginationData($model->countLowStockParts());
        $report = $model->partRows($filters['from'], $filters['to'], $pagination['perPage'], $pagination['offset']);
        $printReport = $model->partRows($filters['from'], $filters['to']);
        $this->view('admin/reports/parts', $this->pageData('Báo cáo linh kiện', $filters, $report) + $pagination + ['printReport' => $printReport]);
    }

    public function export($type = '')
    {
        $this->authorize();
        if (!in_array($type, ['index', 'services', 'technicians', 'status', 'parts'], true)) {
            http_response_code(404);
            return;
        }
        $format = $_GET['format'] ?? 'csv';
        if (!is_string($format) || !in_array($format, ['csv', 'xlsx', 'pdf'], true)) {
            http_response_code(400);
            return;
        }

        $filters = $this->filters();
        $model = $this->model('ReportModel');
        list($headers, $rows) = $this->exportData($type, $model, $filters);
        $reportTitles = [
            'index' => 'Báo cáo tổng quan / doanh thu',
            'services' => 'Báo cáo theo dịch vụ',
            'technicians' => 'Báo cáo theo kỹ thuật viên',
            'status' => 'Báo cáo trạng thái',
            'parts' => 'Báo cáo linh kiện',
        ];
        $title = $reportTitles[$type];
        $period = date('d/m/Y', strtotime($filters['from'])) . ' - '
            . date('d/m/Y', strtotime($filters['to']));
        $filename = 'bao-cao-' . $type . '-' . $filters['from'] . '-' . $filters['to'];

        if ($format === 'csv') {
            header('Content-Type: text/csv; charset=UTF-8');
            header('Content-Disposition: attachment; filename="' . $filename . '.csv"');
            $output = fopen('php://output', 'w');
            if ($output === false) {
                throw new RuntimeException('Không thể tạo tệp CSV.');
            }
            fwrite($output, "\xEF\xBB\xBF");
            $this->writeCsv($output, $headers, $rows);
            fclose($output);
            exit;
        }

        if ($format === 'xlsx') {
            $this->writeExcel($filename . '.xls', $title, $period, $headers, $rows);
            exit;
        }

        $admin = $_SESSION['user'] ?? [];
        $adminName = trim((string) ($admin['full_name'] ?? ''));
        if ($adminName === '') {
            $adminName = trim((string) ($admin['email'] ?? '')) ?: 'Quản trị viên';
        }
        $this->writePrintReport($title, $period, $headers, $rows, $adminName);
        exit;
    }

    private function exportData($type, $model, $filters)
    {
        switch ($type) {
            case 'index':
                $report = $model->overview($filters['from'], $filters['to']);
                $rows = [
                    ['Tổng doanh thu', $report['revenue']],
                    ['Đã thu', $report['collected']],
                    ['Chưa thu', $report['unpaid']],
                    ['Số yêu cầu hoàn thành', $report['completed']],
                    ['Giá trị trung bình/đơn', $report['average_order']],
                    ['Điểm đánh giá trung bình', $report['average_rating']],
                ];
                foreach ($report['revenue_series']['items'] as $item) {
                    $rows[] = ['Doanh thu ' . $item['label'], $item['value']];
                }
                return [['Chỉ số / thời gian', 'Giá trị'], $rows];
            case 'services':
                $rows = $model->serviceRows($filters['from'], $filters['to']);
                return [
                    ['Nhóm dịch vụ', 'Dịch vụ', 'Số yêu cầu', 'Hoàn thành', 'Doanh thu', 'Đã thu', 'Chưa thu', 'Tỷ lệ hoàn thành (%)'],
                    array_map(function ($row) {
                        return [$row['category_name'], $row['service_name'], $row['request_count'],
                            $row['completed_count'], $row['revenue'], $row['collected'], $row['unpaid'],
                            round($row['completion_rate'], 2)];
                    }, $rows),
                ];
            case 'technicians':
                $rows = $model->technicianRows($filters['from'], $filters['to']);
                return [
                    ['Kỹ thuật viên', 'Được giao', 'Hoàn thành', 'Doanh thu', 'Đã thu', 'Chưa thu', 'Điểm đánh giá', 'Thời gian xử lý trung bình (giờ)'],
                    array_map(function ($row) {
                        return [$row['technician_name'], $row['assigned_count'], $row['completed_count'],
                            $row['revenue'], $row['collected'], $row['unpaid'],
                            $row['average_rating'] ?? 0, $row['average_hours']];
                    }, $rows),
                ];
            case 'status':
                $statuses = $model->statusRows($filters['from'], $filters['to']);
                $priorities = $model->priorityRows($filters['from'], $filters['to']);
                return [
                    ['Loại', 'Trạng thái / Mức ưu tiên', 'Số yêu cầu'],
                    array_merge(
                        array_map(function ($row) {
                            return ['Trạng thái', $row['status'], $row['total']];
                        }, $statuses),
                        array_map(function ($row) {
                            return ['Ưu tiên', $row['priority'], $row['total']];
                        }, $priorities)
                    ),
                ];
            case 'parts':
                $report = $model->partRows($filters['from'], $filters['to']);
                $rows = array_map(function ($row) {
                    return ['Top sử dụng', $row['name'], $row['sku'], $row['used_qty'], $row['unit'], $row['request_count']];
                }, $report['top']);
                $rows = array_merge($rows, array_map(function ($row) {
                    return ['Sắp hết hàng', $row['name'], $row['sku'], $row['stock_qty'], $row['unit'], ''];
                }, $report['low_stock']));
                return [['Nhóm', 'Linh kiện', 'SKU', 'Số lượng', 'Đơn vị', 'Số yêu cầu'], $rows];
        }
        throw new InvalidArgumentException('Loại báo cáo không hợp lệ.');
    }

    private function writeExcel($filename, $title, $period, $headers, $rows)
    {
        header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        echo "\xEF\xBB\xBF";
        echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel" lang="vi"><head><meta charset="UTF-8">';
        echo '<style>table{border-collapse:collapse}th,td{border:1px solid #999;padding:5px}th{font-weight:bold}</style>';
        echo '</head><body><table>';
        echo '<tr><th colspan="' . max(1, count($headers)) . '">'
            . $this->escapeHtml($title . ' — Kỳ báo cáo: ' . $period) . '</th></tr>';
        echo '<tr>';
        foreach ($headers as $header) {
            echo '<th>' . $this->escapeHtml($header) . '</th>';
        }
        echo '</tr>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row as $value) {
                $value = $this->safeSpreadsheetText($value);
                $cellType = is_numeric($value) ? ' x:num' : ' x:str';
                echo '<td' . $cellType . '>' . $this->escapeHtml($value) . '</td>';
            }
            echo '</tr>';
        }
        echo '</table></body></html>';
    }

    private function writePrintReport($title, $period, $headers, $rows, $adminName)
    {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="vi"><head><meta charset="UTF-8">';
        echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
        echo '<title>' . $this->escapeHtml($title) . '</title>';
        echo '<style>
            @page{size:A4 landscape;margin:12mm}
            *{box-sizing:border-box}
            body{font-family:Arial,system-ui,sans-serif;color:#222;margin:24px}
            h1{font-size:22px;margin:0 0 8px}
            .report-meta{margin:0 0 6px}
            table{width:100%;border-collapse:collapse;margin-top:18px;font-size:12px}
            th,td{border:1px solid #777;padding:6px;text-align:left;vertical-align:top}
            th{background:#eee}
            .no-print{margin-bottom:18px}
            @media print{body{margin:0}.no-print,nav,button{display:none!important}th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}}
        </style></head><body>';
        echo '<div class="no-print"><button type="button" onclick="window.print()">In / Lưu dạng PDF</button></div>';
        echo '<h1>' . $this->escapeHtml($title) . '</h1>';
        echo '<p class="report-meta">Kỳ báo cáo: ' . $this->escapeHtml($period) . '</p>';
        echo '<p class="report-meta">Ngày xuất: ' . $this->escapeHtml(date('d/m/Y H:i'))
            . ' · Người xuất: ' . $this->escapeHtml($adminName) . '</p>';
        echo '<table><thead><tr>';
        foreach ($headers as $header) {
            echo '<th>' . $this->escapeHtml($header) . '</th>';
        }
        echo '</tr></thead><tbody>';
        foreach ($rows as $row) {
            echo '<tr>';
            foreach ($row as $value) {
                echo '<td>' . $this->escapeHtml($value) . '</td>';
            }
            echo '</tr>';
        }
        echo '</tbody></table>';
        echo '<script>window.addEventListener("load",function(){window.print();});</script>';
        echo '</body></html>';
    }

    private function safeSpreadsheetText($value)
    {
        if (!is_numeric($value) && is_string($value) && preg_match('/^[\s]*[=+\-@]/u', $value)) {
            return "'" . $value;
        }
        return $value;
    }

    private function escapeHtml($value)
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    private function writeCsv($output, $headers, $rows)
    {
        fputcsv($output, $headers);
        foreach ($rows as $row) {
            fputcsv($output, array_map(function ($value) {
                if (is_string($value) && preg_match('/^[\s]*[=+\-@]/u', $value)) {
                    return "'" . $value;
                }
                return $value;
            }, $row));
        }
    }
}
