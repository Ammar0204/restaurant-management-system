<?php
/**
 * Admin Panel Shared Footer
 */

declare(strict_types=1);
?>
        </div>
    </div>
</div>

<!-- Toast Container -->
<div id="toastContainer" class="toast-container" aria-live="polite"></div>

<!-- Confirmation Dialog Modal -->
<div id="confirmModal" class="modal-backdrop" hidden role="dialog" aria-modal="true" aria-labelledby="confirmModalTitle">
    <div class="modal-card">
        <div class="modal-icon"><i class="fa-solid fa-triangle-exclamation"></i></div>
        <h3 id="confirmModalTitle">Confirm Action</h3>
        <p id="confirmModalMessage">Are you sure you want to continue?</p>
        <div class="modal-actions">
            <button type="button" class="btn btn-outline" id="confirmCancelBtn">Cancel</button>
            <button type="button" class="btn btn-danger" id="confirmProceedBtn">Confirm</button>
        </div>
    </div>
</div>

<?php if (!empty($loadCharts)): ?>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.3/dist/chart.umd.min.js"></script>
<?php endif; ?>
<script src="<?= e(app_url('assets/js/app.js')) ?>"></script>
<script src="<?= e(app_url('assets/js/admin.js')) ?>"></script>
</body>
</html>

