    </div> <!-- End Main Content -->
</div> <!-- End Wrapper -->

<!-- Bootstrap Bundle with Popper -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<!-- jQuery (optional but useful for simple DOM/Ajax) -->
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<!-- Chart.js (Loaded only if needed or globally) -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
    $(document).ready(function () {
        $('#sidebarCollapse').on('click', function () {
            $('#sidebar').toggleClass('active');
        });
    });
</script>

<?php if (isset($extra_js)) echo $extra_js; ?>

</body>
</html>
