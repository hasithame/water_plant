<form class="row g-3 align-items-end mb-4" method="GET">
    <div class="col-md-3">
        <label class="form-label">From</label>
        <input type="date" name="date_from" class="form-control" value="<?= e($date_from) ?>">
    </div>
    <div class="col-md-3">
        <label class="form-label">To</label>
        <input type="date" name="date_to" class="form-control" value="<?= e($date_to) ?>">
    </div>
    <div class="col-md-3">
        <button type="submit" class="btn btn-primary">Run Report</button>
        <a href="<?= base_url('/reports') ?>" class="btn btn-outline-secondary ms-1">All Reports</a>
    </div>
</form>
