<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\MasterControllerTrait;
use App\Models\CustomerModel;
use App\Models\CustomerPaymentModel;
use App\Models\InvoiceModel;
use App\Services\DocumentSequenceService;
use App\Services\PaymentService;
use RuntimeException;

class CustomerPaymentController extends Controller
{
    use MasterControllerTrait;

    private CustomerPaymentModel $model;
    private CustomerModel $customerModel;
    private InvoiceModel $invoiceModel;
    private PaymentService $paymentService;
    private DocumentSequenceService $sequences;

    public function __construct()
    {
        parent::__construct();
        $this->model = new CustomerPaymentModel();
        $this->customerModel = new CustomerModel();
        $this->invoiceModel = new InvoiceModel();
        $this->paymentService = new PaymentService();
        $this->sequences = new DocumentSequenceService();
    }

    public function index(): void
    {
        Auth::requirePermission('payments.view');
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = app_config('per_page', 15);
        $filters = [
            'search' => trim($_GET['search'] ?? ''),
            'customer_id' => $_GET['customer_id'] ?? '',
        ];
        $result = $this->model->paginate($page, $perPage, $filters);

        $this->view->render('payments/index', [
            'title' => 'Customer Payments',
            'items' => $result['data'],
            'customers' => $this->customerModel->allActiveForSelect(),
            'filters' => $filters,
            'pagination' => paginate($result['total'], $page, $perPage),
        ]);
    }

    public function show(string $id): void
    {
        Auth::requirePermission('payments.view');
        $payment = $this->model->findWithAllocations((int) $id);
        if (!$payment) {
            flash('error', 'Payment not found.');
            $this->redirect('/payments');
        }
        $this->view->render('payments/view', [
            'title' => $payment['payment_number'],
            'payment' => $payment,
        ]);
    }

    public function create(): void
    {
        Auth::requirePermission('payments.manage');
        $this->view->render('payments/form', [
            'title' => 'Record Payment',
            'customers' => $this->customerModel->allActiveForSelect(),
            'prefill_customer_id' => (int) ($_GET['customer_id'] ?? 0),
            'action' => base_url('/payments/store'),
        ]);
    }

    public function store(): void
    {
        Auth::requirePermission('payments.manage');
        $this->requireCsrf();
        $parsed = $this->parseSubmission();
        if (isset($parsed['errors'])) {
            $this->respondValidationError($parsed['errors'], '/payments/create');
        }

        try {
            $header = array_merge($parsed['header'], [
                'payment_number' => $this->sequences->nextNumber('payment'),
                'created_by' => Auth::id(),
            ]);
            $id = $this->paymentService->record($header, $parsed['allocations']);
            $this->audit->log('payments', 'create', 'customer_payment', $id);
            $this->respondSuccess('Payment recorded.', '/payments/' . $id);
        } catch (RuntimeException $e) {
            $this->respondValidationError([$e->getMessage()], '/payments/create');
        }
    }

    public function openInvoicesJson(string $customerId): void
    {
        Auth::requirePermission('payments.manage');
        $cid = (int) $customerId;
        $customer = $this->customerModel->findDetail($cid);
        if (!$customer) {
            $this->view->json(['success' => false], 404);
            return;
        }
        $this->view->json([
            'success' => true,
            'customer' => [
                'id' => $cid,
                'name' => $customer['name'],
                'outstanding_balance' => (float) $customer['outstanding_balance'],
            ],
            'invoices' => $this->invoiceModel->openForCustomer($cid),
        ]);
    }

    private function parseSubmission(): array
    {
        $errors = [];
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $amount = (float) ($_POST['amount'] ?? 0);
        $date = $_POST['payment_date'] ?? '';
        $method = $_POST['payment_method'] ?? 'cash';

        if ($customerId <= 0) {
            $errors[] = 'Customer is required.';
        }
        if ($amount <= 0) {
            $errors[] = 'Payment amount is required.';
        }
        if (!$date) {
            $errors[] = 'Payment date is required.';
        }
        if (!in_array($method, ['cash', 'cheque', 'bank_transfer', 'card', 'other'], true)) {
            $errors[] = 'Invalid payment method.';
        }

        $allocations = [];
        foreach ($_POST['allocations'] ?? [] as $row) {
            $invoiceId = (int) ($row['invoice_id'] ?? 0);
            $allocAmt = (float) ($row['allocated_amount'] ?? 0);
            if ($invoiceId <= 0 || $allocAmt <= 0) {
                continue;
            }
            $allocations[] = [
                'invoice_id' => $invoiceId,
                'allocated_amount' => $allocAmt,
            ];
        }
        if (empty($allocations)) {
            $errors[] = 'Allocate to at least one invoice.';
        }

        if ($errors) {
            return ['errors' => $errors];
        }

        return [
            'header' => [
                'customer_id' => $customerId,
                'payment_date' => $date,
                'amount' => $amount,
                'payment_method' => $method,
                'reference_no' => trim($_POST['reference_no'] ?? '') ?: null,
                'notes' => trim($_POST['notes'] ?? '') ?: null,
            ],
            'allocations' => $allocations,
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
