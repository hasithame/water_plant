<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\ProductModel;
use App\Models\ProductionPlanModel;
use App\Services\DocumentSequenceService;

class ProductionPlanController extends Controller
{
    use MasterControllerTrait;

    private ProductionPlanModel $model;
    private ProductModel $productModel;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new ProductionPlanModel();
        $this->productModel = new ProductModel();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('production_plans.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $result = $this->model->paginate($page, app_config('per_page', 15), [
            'search' => trim($_GET['search'] ?? ''),
            'status' => $_GET['status'] ?? '',
        ]);
        $this->view->render('production_plans/index', [
            'title' => 'Production Plans',
            'items' => $result['data'],
            'filters' => ['search' => $_GET['search'] ?? '', 'status' => $_GET['status'] ?? ''],
            'pagination' => paginate($result['total'], $page, app_config('per_page', 15)),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('production_plans.view');
        $plan = $this->model->findWithItems((int) $id);
        if (!$plan) {
            flash('error', 'Plan not found.');
            $this->redirect('/production-plans');
        }
        $this->view->render('production_plans/view', ['title' => $plan['plan_number'], 'plan' => $plan]);
    }

    public function create(): void
    {
        Auth::requirePermission('production_plans.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('production_plans.manage');
        $this->requireCsrf();
        $parsed = $this->parseInput();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/production-plans/create');
        }
        $id = $this->model->create(array_merge($parsed['header'], [
            'plan_number' => $this->sequences->nextNumber('production_plan'),
            'status' => 'draft',
            'created_by' => Auth::id(),
        ]), $parsed['items']);
        $this->audit->log('production_plans', 'create', 'production_plan', $id);
        $this->respondSuccess('Production plan created.', '/production-plans/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('production_plans.manage');
        $plan = $this->model->findWithItems((int) $id);
        if (!$plan || $plan['status'] !== 'draft') {
            flash('error', 'Only draft plans can be edited.');
            $this->redirect('/production-plans/' . $id);
        }
        $this->renderForm($plan);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('production_plans.manage');
        $this->requireCsrf();
        $parsed = $this->parseInput();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/production-plans/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $parsed['header'], $parsed['items'])) {
            $this->view->json(['success' => false, 'message' => 'Update failed.'], 422);
        }
        $this->audit->log('production_plans', 'update', 'production_plan', (int) $id);
        $this->respondSuccess('Plan updated.', '/production-plans/' . $id);
    }

    public function approve(string $id): void
    {
        Auth::requirePermission('production_plans.manage');
        $this->requireCsrf();
        if (!$this->model->approve((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot approve.'], 422);
        }
        $this->audit->log('production_plans', 'approve', 'production_plan', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Plan approved.', 'redirect' => base_url('/production-plans/' . $id)]);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('production_plans.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only draft plans can be deleted.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/production-plans')]);
    }

    private function renderForm(?array $plan): void
    {
        $this->view->render('production_plans/form', [
            'title' => $plan ? 'Edit Plan' : 'New Plan',
            'plan' => $plan,
            'products' => $this->productModel->allActiveForSelect(),
            'action' => $plan ? base_url('/production-plans/' . $plan['id'] . '/update') : base_url('/production-plans/store'),
        ]);
    }

    private function parseInput(): array
    {
        $errors = [];
        $start = $_POST['period_start'] ?? '';
        $end = $_POST['period_end'] ?? '';
        if (!$start || !$end) {
            $errors[] = 'Period start and end are required.';
        }
        $items = [];
        foreach ($_POST['items'] ?? [] as $row) {
            $pid = (int) ($row['product_id'] ?? 0);
            $qty = (float) ($row['planned_qty'] ?? 0);
            if ($pid > 0 && $qty > 0) {
                $items[] = ['product_id' => $pid, 'planned_qty' => $qty];
            }
        }
        if (empty($items)) {
            $errors[] = 'Add at least one product line.';
        }
        if ($errors) {
            return ['errors' => $errors];
        }
        return [
            'header' => [
                'plan_date' => $_POST['plan_date'] ?? date('Y-m-d'),
                'period_start' => $start,
                'period_end' => $end,
                'notes' => trim($_POST['notes'] ?? '') ?: null,
            ],
            'items' => $items,
        ];
    }

    private function respondSuccess(string $message, string $path): void
    {
        $redirect = base_url($path);
        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => $message, 'redirect' => $redirect]);
        }
        flash('success', $message);
        $this->redirect($path);
    }
}
