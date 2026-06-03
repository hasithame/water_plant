<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\InvoiceModel;
use App\Models\SalesReturnModel;
use App\Services\DocumentSequenceService;
use App\Services\SalesReturnService;

class SalesReturnController extends Controller
{
    use MasterControllerTrait;

    private SalesReturnModel $model;
    private InvoiceModel $invoiceModel;
    private DocumentSequenceService $sequences;
    private SalesReturnService $returnService;

    public function __construct()
    {
        parent::__construct();
        $this->model = new SalesReturnModel();
        $this->invoiceModel = new InvoiceModel();
        $this->sequences = new DocumentSequenceService();
        $this->returnService = new SalesReturnService();
    }

    public function index(): void
    {
        Auth::requirePermission('sales_returns.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'status' => $_GET['status'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('sales_returns/index', [
            'title' => 'Sales Returns',
            'items' => $result['data'],
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('sales_returns.view');
        $ret = $this->model->findWithItems((int) $id);
        if (!$ret) {
            flash('error', 'Return not found.');
            $this->redirect('/sales-returns');
        }
        $this->view->render('sales_returns/view', [
            'title' => $ret['return_number'],
            'return' => $ret,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('sales_returns.manage');
        $this->view->render('sales_returns/form', [
            'title' => 'New Sales Return',
            'return' => null,
            'invoices' => $this->invoiceModel->forReturnSelect(),
            'prefill_invoice_id' => (int) ($_GET['invoice_id'] ?? 0),
            'action' => base_url('/sales-returns/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('sales_returns.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/sales-returns/create');
        }
        $header = array_merge($parsed['header'], [
            'return_number' => $this->sequences->nextNumber('sales_return'),
            'status' => 'draft',
            'created_by' => Auth::id(),
        ]);
        $id = $this->model->create($header, $parsed['items']);
        $this->audit->log('sales_returns', 'create', 'sales_return', $id);
        $this->respondSuccess('Return created.', '/sales-returns/' . $id);
    }

    public function edit(string $id): void
    {
        Auth::requirePermission('sales_returns.manage');
        $ret = $this->model->findWithItems((int) $id);
        if (!$ret || $ret['status'] !== 'draft') {
            flash('error', 'Only draft returns can be edited.');
            $this->redirect('/sales-returns/' . $id);
        }
        $this->view->render('sales_returns/form', [
            'title' => 'Edit Return',
            'return' => $ret,
            'invoices' => $this->invoiceModel->forReturnSelect(),
            'prefill_invoice_id' => 0,
            'action' => base_url('/sales-returns/' . $id . '/update'),
        ]);
    }

    public function update(string $id): void
    {
        Auth::requirePermission('sales_returns.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission(true);
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/sales-returns/' . $id . '/edit');
        }
        if (!$this->model->update((int) $id, $parsed['header'], $parsed['items'])) {
            $this->view->json(['success' => false, 'message' => 'Could not update return.'], 422);
        }
        $this->respondSuccess('Return updated.', '/sales-returns/' . $id);
    }

    public function post(string $id): void
    {
        Auth::requirePermission('sales_returns.manage');
        $this->requireCsrf();
        $result = $this->returnService->post((int) $id, Auth::id() ?? 0);
        if (!$result['success']) {
            $this->view->json(['success' => false, 'message' => $result['message']], 422);
        }
        $this->audit->log('sales_returns', 'post', 'sales_return', (int) $id);
        $this->view->json([
            'success' => true,
            'message' => $result['message'],
            'redirect' => base_url('/sales-returns/' . $id),
        ]);
    }

    public function delete(string $id): void
    {
        Auth::requirePermission('sales_returns.manage');
        $this->requireCsrf();
        if (!$this->model->delete((int) $id)) {
            $this->view->json(['success' => false, 'message' => 'Only draft returns can be deleted.'], 422);
        }
        $this->view->json(['success' => true, 'message' => 'Deleted.', 'redirect' => base_url('/sales-returns')]);
    }

    private function parseSubmission(bool $isUpdate = false): array
    {
        $errors = [];
        $invoiceId = (int) ($_POST['invoice_id'] ?? 0);
        $invoice = $this->invoiceModel->findWithItems($invoiceId);
        if (!$invoice) {
            $errors[] = 'Valid posted invoice is required.';
        } elseif (!in_array($invoice['status'], ['posted', 'partial_paid', 'paid'], true)) {
            $errors[] = 'Invoice must be posted before creating a return.';
        }

        $items = $this->parseLineItems($_POST['items'] ?? []);
        if (empty($items)) {
            $errors[] = 'At least one return line is required.';
        }

        $total = 0.0;
        foreach ($items as $item) {
            $total += (float) $item['line_total'];
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'header' => [
                'invoice_id' => $invoiceId,
                'customer_id' => (int) $invoice['customer_id'],
                'warehouse_id' => (int) $invoice['warehouse_id'],
                'return_date' => $_POST['return_date'] ?? date('Y-m-d'),
                'total_amount' => round($total, 2),
                'reason' => trim($_POST['reason'] ?? '') ?: null,
            ],
            'items' => $items,
        ];
    }

    private function parseLineItems(array $raw): array
    {
        $items = [];
        foreach ($raw as $row) {
            $productId = (int) ($row['product_id'] ?? 0);
            $qty = (float) ($row['quantity'] ?? 0);
            $price = (float) ($row['unit_price'] ?? 0);
            if ($productId <= 0 || $qty <= 0) {
                continue;
            }
            $items[] = [
                'product_id' => $productId,
                'quantity' => $qty,
                'unit_price' => $price,
                'line_total' => round($qty * $price, 2),
            ];
        }
        return $items;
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
