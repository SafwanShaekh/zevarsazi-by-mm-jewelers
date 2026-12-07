			</div><!-- .container-fluid -->
		</div><!-- .page-content -->

		<footer class="footer">
			<div class="container-fluid d-flex flex-column flex-sm-row justify-content-between gap-1">
				<span>&copy; <?php echo date('Y'); ?> ZevarSazi</span>
				<span class="d-none d-sm-inline">Admin Panel</span>
			</div>
		</footer>
	</div><!-- .main-content -->
</div><!-- #layout-wrapper -->

<!-- Confirmation dialog used by every form with data-confirm="..." (see assets/admin.js) -->
<div class="modal fade" id="zsConfirmModal" tabindex="-1" aria-labelledby="zsConfirmTitle" aria-hidden="true">
	<div class="modal-dialog modal-dialog-centered">
		<div class="modal-content">
			<div class="modal-body text-center p-4">
				<div class="confirm-icon"><i class="ri-delete-bin-6-line"></i></div>
				<h5 class="mt-3 mb-2" id="zsConfirmTitle">Are you sure?</h5>
				<p class="text-muted mb-4" data-confirm-message></p>
				<div class="d-flex gap-2 justify-content-center">
					<button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
					<button type="button" class="btn btn-danger" data-confirm-accept>Yes, continue</button>
				</div>
			</div>
		</div>
	</div>
</div>

<script src="assets/vendor/bootstrap/bootstrap.bundle.min.js?v=<?php echo asset_version('admin/assets/vendor/bootstrap/bootstrap.bundle.min.js'); ?>"></script>
<script src="assets/admin.js?v=<?php echo asset_version('admin/assets/admin.js'); ?>"></script>
</body>
</html>
