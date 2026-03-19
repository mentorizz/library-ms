    </div> <!-- container -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.0/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.0/js/dataTables.bootstrap5.min.js"></script>
    <script>
<script>
$(document).ready(function() {
    // Destroy existing DataTable first, then init with destroy option
    if ($.fn.DataTable.isDataTable('#borrowersTable')) {
        $('#borrowersTable').DataTable().destroy();
    }
    if ($.fn.DataTable.isDataTable('table')) {
        $('table').DataTable().destroy();
    }
    
    $('table').DataTable({
        responsive: true,
        pageLength: 25,
        destroy: true,  // Key fix: allows safe re-init
        retrieve: true,
        stateSave: false
    });
});
</script>
    </script>
</body>
</html>
