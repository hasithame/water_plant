<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Models\AuditModel;
use App\Models\UserModel;

class AuditController extends Controller
{
    private AuditModel $model;
    private UserModel $userModel;

    public function __construct()
    {
        parent::__construct();
        $this->model = new AuditModel();
        $this->userModel = new UserModel();
    }

    public function index(): void
    {
        Auth::requirePermission('audit.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 20);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'module' => $_GET['module'] ?? '',
            'user_id' => $_GET['user_id'] ?? '',
            'date_from' => $_GET['date_from'] ?? '',
            'date_to' => $_GET['date_to'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('audit/index', [
            'title' => 'Audit Trail',
            'items' => $result['data'],
            'modules' => $this->model->distinctModules(),
            'users' => $this->userModel->listForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('audit.view');
        $log = $this->model->findDetail((int) $id);
        if (!$log) {
            flash('error', 'Audit entry not found.');
            $this->redirect('/audit');
        }
        $this->view->render('audit/view', [
            'title' => 'Audit #' . $log['id'],
            'log' => $log,
        ]);
    }
}
