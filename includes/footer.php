<?php
/**
 * LedgerTrack - Common Footer Layout
 *
 * Renders copyright notes, closes the main wrapper element, and loads CDN script assets.
 */
?>
        <!-- Main Footer -->
        <footer class="app-footer">
            <!-- To the right -->
            <div class="float-end d-none d-sm-inline">
                Financial Entries & Audit Management
            </div>
            <!-- Default to the left -->
            <strong>Copyright &copy; <?php echo date('Y'); ?> <a href="<?php echo BASE_URL; ?>index.php" class="text-decoration-none"><?php echo APP_NAME; ?></a>.</strong> All rights reserved.
        </footer>
    </div> <!-- End .app-wrapper -->

    <!-- Required Scripts -->
    <!-- Bootstrap 5 Bundle (includes Popper for tooltips/dropdowns) -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE v4 JS -->
    <script src="https://cdn.jsdelivr.net/npm/admin-lte@4.0.0-beta2/dist/js/adminlte.min.js"></script>
    
    <!-- Custom scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/custom.js"></script>
</body>
</html>
