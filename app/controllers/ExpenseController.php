<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\ExpenseCategoryModel;
use App\Models\ExpenseModel;
use App\Services\DocumentSequenceService;

class ExpenseController extends Controller
{
    use MasterControllerTrait;

    private ExpenseModel $model;
    private ExpenseCategoryModel $categoryModel;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new ExpenseModel();
        $this->categoryModel = new ExpenseCategoryModel();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('expenses.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'category_id' => $_GET['category_id'] ?? '',
            'status' => $_GET['status'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('expenses/index', [
            'title' => 'Expenses',
            'items' => $result['data'],
            'categories' => $this->categoryModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('expenses.view');
        $expense = $this->model->findDetail((int) $id);
        if (!$expense) {
            flash('error', 'Expense not found.');
            $this->redirect('/expenses');
        }
        $this->view->render('expenses/view', ['title' => $expense['expense_number'], 'expense' => $expense]);
    }

    public function create(): void
    {
        Auth::requirePermission('expenses.manage');
        $this->renderForm(null);
    }

    public function store(): void
    {
        Auth::requirePermission('expenses.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/expenses/create');
        }
        $data['expense_number'] = $this->sequences->nextNumber('expense');
        $data['status'] = 'draft';
        $data['created_by'] = Auth::id();
        $id = $this->model->create($data);
        $this->audit->log('expenses', 'create', 'expense', $id);
        $this->respondSuccess('Expense created.', '/expenses/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('expenses.manage');
        $expense = $this->model->findDetail((int) $id);
        if (!$expense || $expense['status'] !== 'draft') {
            flash('error', 'Only draft expenses can be edited.');
            $this->redirect('/expenses/' . $id);
        }
        $this->renderForm($expense);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('expenses.manage');
        $this->requireCsrf();
        $data = $this->validate();
        if (isset($data['errors'])) {
            $this->respondValidationError($data['errors'], '/expenses/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $data)) {
            $this->view->json(['success' => false, 'message' => 'Update failed.'], 422);
        }
        $this->respondSuccess('Expense updated.', '/expenses/' . $id);
    }

    public function approve(string $id): void
    {
        Auth::requirePermission('expenses.manage');
        $this->requireCsrf();
        if (!$this->model->approve((int) $id, Auth::id() ?? 0)) {
            $this->view->json(['success' => false, 'message' => 'Cannot approve.'], 422);
        }
        $this->audit->log('expenses', 'approve', 'expense', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Expense approved.', 'redirect' => base_url('/expenses/' . $id)]);
    }

    public function pay(string $id): void
    {
        Auth::requirePermission('expenses.manage');
        $this->requireCsrf();
        if (!$this->model->markPaid((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot mark paid.'], 422);
        }
        $this->audit->log('expenses', 'pay', 'expense', (int) $id);
        $this->view->json(['success' => true, 'message' => 'Expense marked as paid.', 'redirect' => base_url('/expenses/' . $id)]);
    }

    public function cancel(string $id): void
    {
        Auth::requirePermission('expenses.manage');
        $this->requireCsrf();
        if (!$this->model->cancel((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Cannot cancel.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Expense cancelled.']);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('expenses.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only draft expenses can be deleted.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/expenses')]);
    }

    private function renderForm(?array $expense): void
    {
        $this->view->render('expenses/form', [
            'title' => $expense ? 'Edit Expense' : 'New Expense',
            'expense' => $expense,
            'categories' => $this->categoryModel->allActiveForSelect(),
            'action' => $expense ? base_url('/expenses/' . $expense['id'] . '/update') : base_url('/expenses/store'),
        ]);
    }

    private function validate(): array
    {
        $errors = [];
        $categoryId = (int) ($_POST['category_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $date = $_POST['expense_date'] ?? '';
        $method = $_POST['payment_method'] ?? 'cash';

        if ($categoryId <= 0) {
            $errors[] = 'Category is required.';
        }
        if ($amount <= 0) {
            $errors[] = 'Amount is required.';
        }
        if (!$date) {
            $errors[] = 'Expense date is required.';
        }
        if (!in_array($method, ['cash', 'cheque', 'bank_transfer', 'card'], true)) {
            $errors[] = 'Invalid payment method.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'category_id' => $categoryId,
            'expense_date' => $date,
            'amount' => $amount,
            'description' => trim($_POST['description'] ?? '') ?: null,
            'payment_method' => $method,
            'reference_no' => trim($_POST['reference_no'] ?? '') ?: null,
        ];
    }

    private function respondSuccess(string $message, string $path): void
    {
        if ($this->isAjax()) {
            $this->view->json(['success' => true, 'message' => $message, 'redirect' => base_url($path)]);
        }
        flash('success', $message);
        $this->redirect($path);
    }
}
