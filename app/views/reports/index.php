<div class="page-header mb-4">
    <h1 class="page-title">Reports</h1>
    <p class="page-subtitle text-muted mb-0">Operational and financial summaries</p>
</div>
<div class="row g-4">
    <div class="col-md-6 col-xl-3">
        <a href="<?= base_url('/reports/sales') ?>" class="card card-panel text-decoration-none h-100 report-card">
            <div class="card-body">
                <div class="report-icon text-primary"><i class="bi bi-graph-up"></i></div>
                <h5 class="mt-3">Sales Report</h5>
                <p class="text-muted small mb-0">Invoices, collections, and outstanding by period</p>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3">
        <a href="<?= base_url('/reports/inventory') ?>" class="card card-panel text-decoration-none h-100 report-card">
            <div class="card-body">
                <div class="report-icon text-info"><i class="bi bi-boxes"></i></div>
                <h5 class="mt-3">Inventory Valuation</h5>
                <p class="text-muted small mb-0">Stock on hand and value by warehouse</p>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3">
        <a href="<?= base_url('/reports/production') ?>" class="card card-panel text-decoration-none h-100 report-card">
            <div class="card-body">
                <div class="report-icon text-warning"><i class="bi bi-gear-wide-connected"></i></div>
                <h5 class="mt-3">Production Report</h5>
                <p class="text-muted small mb-0">Completed batches and output by product</p>
            </div>
        </a>
    </div>
    <div class="col-md-6 col-xl-3">
        <a href="<?= base_url('/reports/finance') ?>" class="card card-panel text-decoration-none h-100 report-card">
            <div class="card-body">
                <div class="report-icon text-success"><i class="bi bi-wallet2"></i></div>
                <h5 class="mt-3">Finance Report</h5>
                <p class="text-muted small mb-0">Payments, expenses, and receivables</p>
            </div>
        </a>
    </div>
</div>
