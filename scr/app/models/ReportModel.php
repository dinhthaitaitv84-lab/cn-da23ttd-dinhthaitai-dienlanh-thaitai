<?php
require_once __DIR__ . '/../../config/database.php';

class ReportModel
{
    private $conn;

    public function __construct()
    {
        $database = new Database();
        $this->conn = $database->getConnection();
        if (!($this->conn instanceof PDO)) {
            throw new RuntimeException('Không thể kết nối cơ sở dữ liệu.');
        }
    }

    private function requestRange($start, $end, $alias = 'requests')
    {
        return [
            $alias . '.created_at >= :request_start AND ' . $alias . '.created_at < :request_end',
            [':request_start' => $start . ' 00:00:00', ':request_end' => $this->exclusiveEnd($end)],
        ];
    }

    private function revenueRange($start, $end, $alias = 'requests')
    {
        $completedAt = $this->completionTimestamp($alias);
        return [
            $alias . ".status = 'completed' AND {$completedAt} >= :revenue_start
             AND {$completedAt} < :revenue_end",
            [':revenue_start' => $start . ' 00:00:00', ':revenue_end' => $this->exclusiveEnd($end)],
        ];
    }

    private function exclusiveEnd($end)
    {
        return (new DateTimeImmutable($end))->modify('+1 day')->format('Y-m-d 00:00:00');
    }

    private function completionTimestamp($alias = 'requests')
    {
        if (!in_array($alias, ['requests', 'reviewed_requests', 'r'], true)) {
            throw new InvalidArgumentException('Bí danh yêu cầu không hợp lệ.');
        }

        return "COALESCE((SELECT MIN(completion_logs.created_at)
                         FROM request_logs completion_logs
                         WHERE completion_logs.request_id = {$alias}.id
                           AND completion_logs.status = 'completed'),
                        {$alias}.updated_at)";
    }

    private function paymentRows($start, $end, $groupColumn = null)
    {
        $allowedColumns = ['service_id', 'technician_id'];
        if ($groupColumn !== null && !in_array($groupColumn, $allowedColumns, true)) {
            throw new InvalidArgumentException('Cột nhóm thanh toán không hợp lệ.');
        }
        $groupSelect = $groupColumn === null ? '' : 'requests.' . $groupColumn . ' AS group_id, ';
        $groupBy = $groupColumn === null ? '' : ' GROUP BY requests.' . $groupColumn;
        $completedAt = $this->completionTimestamp();
        $statement = $this->conn->prepare(
            'SELECT ' . $groupSelect . "
                    COALESCE(SUM(CASE WHEN requests.status = 'completed'
                        AND requests.payment_status = 'paid'
                        AND {$completedAt} >= :paid_start AND {$completedAt} < :paid_end
                        THEN COALESCE(requests.paid_amount, accepted_quotes.total_amount, report_totals.total_amount, 0)
                        ELSE 0 END), 0) AS collected,
                    COALESCE(SUM(CASE WHEN requests.status = 'completed'
                        AND requests.payment_status = 'unpaid'
                        AND {$completedAt} >= :unpaid_start AND {$completedAt} < :unpaid_end
                        THEN COALESCE(accepted_quotes.total_amount, report_totals.total_amount, 0)
                        ELSE 0 END), 0) AS unpaid
             FROM requests
             LEFT JOIN (
                SELECT request_id, SUM(total_amount) AS total_amount
                FROM quotes WHERE status = 'accepted' GROUP BY request_id
             ) accepted_quotes ON accepted_quotes.request_id = requests.id
             LEFT JOIN (
                SELECT repair_reports.request_id,
                       repair_reports.labor_cost + COALESCE(SUM(report_parts.qty * report_parts.unit_price), 0) AS total_amount
                FROM repair_reports
                LEFT JOIN report_parts ON report_parts.report_id = repair_reports.id
                GROUP BY repair_reports.request_id, repair_reports.id, repair_reports.labor_cost
             ) report_totals ON report_totals.request_id = requests.id" . $groupBy
        );
        $statement->execute([
            ':paid_start' => $start . ' 00:00:00',
            ':paid_end' => $this->exclusiveEnd($end),
            ':unpaid_start' => $start . ' 00:00:00',
            ':unpaid_end' => $this->exclusiveEnd($end),
        ]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function overview($start, $end)
    {
        list($revenueCondition, $revenueParams) = $this->revenueRange($start, $end);
        $revenue = $this->conn->prepare(
            "SELECT COALESCE(SUM(COALESCE(requests.paid_amount, accepted_quotes.total_amount, 0)), 0) AS revenue,
                    COUNT(requests.id) AS completed
             FROM requests
             LEFT JOIN (
                SELECT request_id, SUM(total_amount) AS total_amount
                FROM quotes WHERE status = 'accepted' GROUP BY request_id
             ) accepted_quotes ON accepted_quotes.request_id = requests.id
             WHERE " . $revenueCondition
        );
        $revenue->execute($revenueParams);
        $summary = $revenue->fetch(PDO::FETCH_ASSOC);
        $payments = $this->paymentRows($start, $end);
        $summary['collected'] = (float) $payments[0]['collected'];
        $summary['unpaid'] = (float) $payments[0]['unpaid'];

        $average = (int) $summary['completed'] > 0
            ? (float) $summary['revenue'] / (int) $summary['completed']
            : 0;
        $completedAt = $this->completionTimestamp();
        $review = $this->conn->prepare(
            'SELECT COALESCE(AVG(reviews.rating), 0)
             FROM reviews
             INNER JOIN requests ON requests.id = reviews.request_id
             WHERE requests.status = :status
               AND ' . $completedAt . ' >= :review_start AND ' . $completedAt . ' < :review_end'
        );
        $review->execute([
            ':status' => 'completed',
            ':review_start' => $start . ' 00:00:00',
            ':review_end' => $this->exclusiveEnd($end),
        ]);
        $summary['average_order'] = $average;
        $summary['average_rating'] = (float) $review->fetchColumn();
        $summary['revenue_series'] = $this->revenueSeries($start, $end);
        return $summary;
    }

    public function revenueSeries($start, $end)
    {
        $startDate = new DateTimeImmutable($start);
        $endDate = new DateTimeImmutable($end);
        $monthly = $startDate->diff($endDate)->days > 62;
        $completedAt = $this->completionTimestamp();
        if ($monthly) {
            $statement = $this->conn->prepare(
                "SELECT DATE_FORMAT({$completedAt}, '%Y-%m-01') AS period,
                        COALESCE(SUM(COALESCE(requests.paid_amount, accepted_quotes.total_amount, 0)), 0) AS revenue
                 FROM requests
                 LEFT JOIN (
                    SELECT request_id, SUM(total_amount) AS total_amount
                    FROM quotes WHERE status = 'accepted' GROUP BY request_id
                 ) accepted_quotes ON accepted_quotes.request_id = requests.id
                 WHERE requests.status = 'completed'
                   AND {$completedAt} >= :start_at AND {$completedAt} < :end_at
                 GROUP BY DATE_FORMAT({$completedAt}, '%Y-%m-01')
                 ORDER BY period"
            );
        } else {
            $statement = $this->conn->prepare(
                "SELECT DATE({$completedAt}) AS period,
                        COALESCE(SUM(COALESCE(requests.paid_amount, accepted_quotes.total_amount, 0)), 0) AS revenue
                 FROM requests
                 LEFT JOIN (
                    SELECT request_id, SUM(total_amount) AS total_amount
                    FROM quotes WHERE status = 'accepted' GROUP BY request_id
                 ) accepted_quotes ON accepted_quotes.request_id = requests.id
                 WHERE requests.status = 'completed'
                   AND {$completedAt} >= :start_at AND {$completedAt} < :end_at
                 GROUP BY DATE({$completedAt})
                 ORDER BY period"
            );
        }
        $statement->execute([
            ':start_at' => $start . ' 00:00:00',
            ':end_at' => $this->exclusiveEnd($end),
        ]);
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['period']] = (float) $row['revenue'];
        }
        $series = [];
        if ($monthly) {
            $period = $startDate->modify('first day of this month');
            $last = $endDate->modify('first day of this month');
            while ($period <= $last) {
                $key = $period->format('Y-m-01');
                $series[] = ['label' => $period->format('m/Y'), 'value' => $indexed[$key] ?? 0];
                $period = $period->modify('+1 month');
            }
        } else {
            $period = $startDate;
            while ($period <= $endDate) {
                $key = $period->format('Y-m-d');
                $series[] = ['label' => $period->format('d/m'), 'value' => $indexed[$key] ?? 0];
                $period = $period->modify('+1 day');
            }
        }
        return ['monthly' => $monthly, 'items' => $series];
    }

    public function countServiceRows()
    {
        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM services
             INNER JOIN service_categories ON service_categories.id = services.category_id'
        );
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    public function serviceRows($start, $end, $limit = null, $offset = 0)
    {
        list($requestCondition, $requestParams) = $this->requestRange($start, $end);
        $completedAt = $this->completionTimestamp();
        $statement = $this->conn->prepare(
            "SELECT service_categories.id AS category_id, service_categories.name AS category_name,
                    services.id AS service_id, services.name AS service_name,
                    COUNT(requests.id) AS request_count,
                    SUM(CASE WHEN requests.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                    COALESCE(SUM(CASE WHEN requests.status = 'completed'
                        AND {$completedAt} >= :revenue_start AND {$completedAt} < :revenue_end
                        THEN COALESCE(requests.paid_amount, (SELECT SUM(service_quotes.total_amount)
                              FROM quotes service_quotes
                              WHERE service_quotes.request_id = requests.id
                                AND service_quotes.status = 'accepted'), 0)
                        ELSE 0 END), 0) AS revenue
             FROM services
             INNER JOIN service_categories ON service_categories.id = services.category_id
             LEFT JOIN requests ON requests.service_id = services.id AND " . $requestCondition . "
             GROUP BY service_categories.id, service_categories.name, services.id, services.name
             ORDER BY service_categories.name, services.name" .
            ($limit !== null ? ' LIMIT :limit OFFSET :offset' : '')
        );
        $parameters = $requestParams + [
            ':revenue_start' => $start . ' 00:00:00',
            ':revenue_end' => $this->exclusiveEnd($end),
        ];
        if ($limit !== null) {
            $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
            foreach ($parameters as $key => $value) {
                $statement->bindValue($key, $value);
            }
            $statement->execute();
        } else {
            $statement->execute($parameters);
        }
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $paymentsByService = [];
        foreach ($this->paymentRows($start, $end, 'service_id') as $paymentRow) {
            $paymentsByService[(int) $paymentRow['group_id']] = $paymentRow;
        }
        foreach ($rows as &$row) {
            $row['request_count'] = (int) $row['request_count'];
            $row['completed_count'] = (int) $row['completed_count'];
            $row['revenue'] = (float) $row['revenue'];
            $paymentRow = $paymentsByService[(int) $row['service_id']] ?? ['collected' => 0, 'unpaid' => 0];
            $row['collected'] = (float) $paymentRow['collected'];
            $row['unpaid'] = (float) $paymentRow['unpaid'];
            $row['completion_rate'] = $row['request_count'] > 0
                ? 100 * $row['completed_count'] / $row['request_count']
                : 0;
        }
        unset($row);
        return $rows;
    }

    public function serviceCategories($rows)
    {
        $categories = [];
        foreach ($rows as $row) {
            if (!isset($categories[$row['category_id']])) {
                $categories[$row['category_id']] = [
                    'label' => $row['category_name'],
                    'value' => 0,
                ];
            }
            $categories[$row['category_id']]['value'] += $row['revenue'];
        }
        return array_values($categories);
    }

    public function countTechnicianRows()
    {
        $statement = $this->conn->prepare(
            'SELECT COUNT(*) FROM technicians INNER JOIN users ON users.id = technicians.user_id'
        );
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    public function technicianRows($start, $end, $limit = null, $offset = 0)
    {
        list($requestCondition) = $this->requestRange($start, $end);
        $completedAt = $this->completionTimestamp();
        $reviewedCompletedAt = $this->completionTimestamp('reviewed_requests');
        $statement = $this->conn->prepare(
            "SELECT technicians.id AS technician_id, users.full_name AS technician_name,
                    COUNT(requests.id) AS assigned_count,
                    SUM(CASE WHEN requests.status = 'completed' THEN 1 ELSE 0 END) AS completed_count,
                    COALESCE(SUM(CASE WHEN requests.status = 'completed'
                        AND {$completedAt} >= :revenue_start AND {$completedAt} < :revenue_end
                        THEN COALESCE(requests.paid_amount, (SELECT SUM(technician_quotes.total_amount)
                              FROM quotes technician_quotes
                              WHERE technician_quotes.request_id = requests.id
                                AND technician_quotes.status = 'accepted'), 0)
                        ELSE 0 END), 0) AS revenue,
                    COALESCE(AVG(CASE WHEN requests.status = 'completed'
                        THEN TIMESTAMPDIFF(MINUTE, requests.created_at, {$completedAt}) / 60 END), 0) AS average_hours,
                    (SELECT AVG(reviews.rating)
                     FROM reviews
                     INNER JOIN requests reviewed_requests ON reviewed_requests.id = reviews.request_id
                     WHERE reviewed_requests.technician_id = technicians.id
                       AND reviewed_requests.status = 'completed'
                       AND {$reviewedCompletedAt} >= :review_start
                       AND {$reviewedCompletedAt} < :review_end) AS average_rating
             FROM technicians
             INNER JOIN users ON users.id = technicians.user_id
             LEFT JOIN requests ON requests.technician_id = technicians.id AND " . $requestCondition . "
             GROUP BY technicians.id, users.full_name
             ORDER BY completed_count DESC, revenue DESC, users.full_name" .
            ($limit !== null ? ' LIMIT :limit OFFSET :offset' : '')
        );
        $parameters = [
            ':request_start' => $start . ' 00:00:00',
            ':request_end' => $this->exclusiveEnd($end),
            ':revenue_start' => $start . ' 00:00:00',
            ':revenue_end' => $this->exclusiveEnd($end),
            ':review_start' => $start . ' 00:00:00',
            ':review_end' => $this->exclusiveEnd($end),
        ];
        if ($limit !== null) {
            $statement->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
            foreach ($parameters as $key => $value) {
                $statement->bindValue($key, $value);
            }
            $statement->execute();
        } else {
            $statement->execute($parameters);
        }
        $rows = $statement->fetchAll(PDO::FETCH_ASSOC);
        $paymentsByTechnician = [];
        foreach ($this->paymentRows($start, $end, 'technician_id') as $paymentRow) {
            if ($paymentRow['group_id'] !== null) {
                $paymentsByTechnician[(int) $paymentRow['group_id']] = $paymentRow;
            }
        }
        foreach ($rows as &$row) {
            $paymentRow = $paymentsByTechnician[(int) $row['technician_id']] ?? ['collected' => 0, 'unpaid' => 0];
            $row['collected'] = (float) $paymentRow['collected'];
            $row['unpaid'] = (float) $paymentRow['unpaid'];
        }
        unset($row);
        return $rows;
    }

    public function statusRows($start, $end)
    {
        list($condition, $params) = $this->requestRange($start, $end);
        $statement = $this->conn->prepare(
            'SELECT requests.status, COUNT(*) AS total FROM requests
             WHERE ' . $condition . ' GROUP BY requests.status'
        );
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function priorityRows($start, $end)
    {
        list($condition, $params) = $this->requestRange($start, $end);
        $statement = $this->conn->prepare(
            'SELECT requests.priority, COUNT(*) AS total FROM requests
             WHERE ' . $condition . ' GROUP BY requests.priority'
        );
        $statement->execute($params);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countLowStockParts()
    {
        $statement = $this->conn->prepare('SELECT COUNT(*) FROM parts WHERE stock_qty <= 5 AND status = 1');
        $statement->execute();
        return (int) $statement->fetchColumn();
    }

    public function partRows($start, $end, $limit = null, $offset = 0)
    {
        $completedAt = $this->completionTimestamp('r');
        $statement = $this->conn->prepare(
            "SELECT p.id, p.name, p.sku, p.unit,
                    SUM(rp.qty) AS used_qty,
                    COUNT(DISTINCT r.id) AS request_count
             FROM report_parts rp
             INNER JOIN repair_reports rr ON rp.report_id = rr.id
             INNER JOIN requests r ON rr.request_id = r.id
             INNER JOIN parts p ON rp.part_id = p.id
             WHERE r.status = 'completed'
               AND {$completedAt} >= :request_start AND {$completedAt} < :request_end
             GROUP BY p.id, p.name, p.sku, p.unit
             ORDER BY used_qty DESC
             LIMIT 5"
        );
        $statement->execute([
            ':request_start' => $start . ' 00:00:00',
            ':request_end' => $this->exclusiveEnd($end),
        ]);
        $topParts = $statement->fetchAll(PDO::FETCH_ASSOC);
        $stock = $this->conn->prepare(
            'SELECT id, name, sku, unit, stock_qty, price
             FROM parts WHERE stock_qty <= 5 AND status = 1 ORDER BY stock_qty, name' .
            ($limit !== null ? ' LIMIT :limit OFFSET :offset' : '')
        );
        if ($limit !== null) {
            $stock->bindValue(':limit', (int) $limit, PDO::PARAM_INT);
            $stock->bindValue(':offset', (int) $offset, PDO::PARAM_INT);
        }
        $stock->execute();
        return [
            'top' => $topParts,
            'low_stock' => $stock->fetchAll(PDO::FETCH_ASSOC),
            'low_stock_total' => $this->countLowStockParts(),
        ];
    }

    public function dashboardRevenue($start, $end)
    {
        return $this->revenueSeries($start, $end);
    }

    public function topTechnicians($start, $end)
    {
        $completedAt = $this->completionTimestamp();
        $statement = $this->conn->prepare(
            "SELECT technicians.id, users.full_name,
                    COUNT(requests.id) AS completed_count,
                    COALESCE(SUM(COALESCE(requests.paid_amount, accepted_quotes.total_amount, 0)), 0) AS revenue
             FROM technicians
             INNER JOIN users ON users.id = technicians.user_id
             LEFT JOIN requests ON requests.technician_id = technicians.id
                AND requests.status = 'completed'
                AND {$completedAt} >= :start_at AND {$completedAt} < :end_at
             LEFT JOIN (
                SELECT request_id, SUM(total_amount) AS total_amount
                FROM quotes WHERE status = 'accepted' GROUP BY request_id
             ) accepted_quotes ON accepted_quotes.request_id = requests.id
             GROUP BY technicians.id, users.full_name
             ORDER BY completed_count DESC, revenue DESC, users.full_name LIMIT 3"
        );
        $statement->execute([
            ':start_at' => $start . ' 00:00:00',
            ':end_at' => $this->exclusiveEnd($end),
        ]);
        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}
