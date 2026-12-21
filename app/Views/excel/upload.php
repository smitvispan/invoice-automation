<div class="row g-4">
    <div class="col-lg-8">
        <div class="if-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 mb-0">Upload Billing Excel / CSV</h2>
                <a href="<?= e(base_url('excel/template')) ?>" class="btn btn-sm btn-outline-primary">
                    <i data-lucide="download" width="16"></i> Download Sample Template (.xlsx)
                </a>
            </div>
            <form method="POST" action="<?= e(base_url('excel/upload')) ?>" enctype="multipart/form-data" id="excelUploadForm">
                <?= \App\Helpers\Security::csrfField() ?>
                <div class="if-dropzone mb-3" id="dropZone">
                    <i data-lucide="upload-cloud" width="40" class="text-primary mb-2"></i>
                    <p class="fw-semibold mb-1">Drag & drop your Excel (.xlsx, .xls) or CSV file here</p>
                    <p class="text-muted small mb-2">or click to browse from your computer (Max 20 MB)</p>
                    <input type="file" name="excel_file" id="excelFileInput" accept=".xlsx,.xls,.csv" class="d-none" required>
                    <div id="selectedFileName" class="badge bg-primary-subtle text-primary d-none"></div>
                </div>
                <div class="progress mb-3 d-none" id="uploadProgressWrap" style="height: 8px;">
                    <div class="progress-bar progress-bar-striped progress-bar-animated" style="width: 100%"></div>
                </div>
                <button type="submit" class="btn btn-primary">Upload & Analyze Sheet</button>
            </form>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="if-card p-4">
            <h3 class="h6 fw-semibold mb-2">Intelligent Import Rules</h3>
            <ul class="small text-muted ps-3 mb-0">
                <li class="mb-1">Automatically detects column aliases (e.g., <em>Customer Name</em> → <em>Client Name</em>, <em>Mail ID</em> → <em>Email Address</em>).</li>
                <li class="mb-1">Groups multiple service rows with the same <strong>Billing Reference</strong> into one multi-item invoice.</li>
                <li class="mb-1">Validates GSTIN, email syntax, dates, non-negative totals, and duplicates.</li>
                <li>Macros are never executed; invalid rows are blocked from the billing queue.</li>
            </ul>
        </div>
    </div>
</div>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const dz = document.getElementById('dropZone');
    const inp = document.getElementById('excelFileInput');
    const lbl = document.getElementById('selectedFileName');
    const form = document.getElementById('excelUploadForm');
    dz.addEventListener('click', () => inp.click());
    dz.addEventListener('dragover', e => { e.preventDefault(); dz.classList.add('dragover'); });
    dz.addEventListener('dragleave', () => dz.classList.remove('dragover'));
    dz.addEventListener('drop', e => {
        e.preventDefault();
        dz.classList.remove('dragover');
        if (e.dataTransfer.files.length) {
            inp.files = e.dataTransfer.files;
            lbl.textContent = e.dataTransfer.files[0].name;
            lbl.classList.remove('d-none');
        }
    });
    inp.addEventListener('change', () => {
        if (inp.files.length) {
            lbl.textContent = inp.files[0].name;
            lbl.classList.remove('d-none');
        }
    });
    form.addEventListener('submit', () => {
        document.getElementById('uploadProgressWrap').classList.remove('d-none');
    });
});
</script>
