<?php
class ActivityController extends Controller
{
    public function index()
    {
        $this->requireRole('admin');

        $filters = [
            'search' => $this->queryString('search', 100),
            'role' => $this->queryString('role', 20),
            'from' => $this->queryString('from', 10),
            'to' => $this->queryString('to', 10),
        ];
        $filterError = '';
        $roles = ['admin', 'technician', 'customer', 'guest'];
        if ($filters['role'] !== '' && !in_array($filters['role'], $roles, true)) {
            $filters['role'] = '';
            $filterError = 'Vai trò lọc không hợp lệ.';
        }

        foreach (['from', 'to'] as $dateKey) {
            $date = $filters[$dateKey];
            if ($date !== '' && !$this->isValidDate($date)) {
                $filters[$dateKey] = '';
                $filterError = 'Ngày lọc không hợp lệ.';
            }
        }
        if ($filters['from'] !== '' && $filters['to'] !== '' && $filters['from'] > $filters['to']) {
            $filters['from'] = '';
            $filters['to'] = '';
            $filterError = 'Khoảng ngày lọc không hợp lệ.';
        }

        $model = $this->model('ActivityLogModel');
        $total = $model->countAll($filters);
        $perPage = $this->queryString('per_page', 2);
        $page = $this->queryInt('page', 1);
        $pagination = paginate($total, $perPage !== '' ? $perPage : 10, $page);
        $baseQuery = ['per_page' => $pagination['perPage']];
        foreach ($filters as $key => $value) {
            if ($value !== '') {
                $baseQuery[$key] = $value;
            }
        }

        $this->view('admin/activity/index', [
            'title' => 'Lịch sử hoạt động',
            'pageDesc' => 'Theo dõi đăng nhập, đăng xuất và các thao tác gửi dữ liệu trên toàn hệ thống.',
            'logs' => $model->getAll($filters, $pagination['perPage'], $pagination['offset']),
            'filters' => $filters,
            'filterError' => $filterError,
            'total' => $total,
            'page' => $pagination['page'],
            'perPage' => $pagination['perPage'],
            'totalPages' => $pagination['totalPages'],
            'offset' => $pagination['offset'],
            'baseQuery' => $baseQuery,
        ]);
    }

    private function isValidDate($value)
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        $errors = DateTime::getLastErrors();
        return $date !== false
            && ($errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))
            && $date->format('Y-m-d') === $value;
    }
}
