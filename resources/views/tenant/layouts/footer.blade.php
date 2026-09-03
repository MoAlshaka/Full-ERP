        <!-- Main Footer -->
        <footer class="main-footer">
            <strong>{{ ___('Copyright') }} &copy; {{ date('Y') }} <a href="#">ERP System</a>.</strong>
            {{ ___('All rights reserved') }}.
            <div class="float-right d-none d-sm-inline-block">
                <b>{{ ___('Version') }}</b> 1.0.0
            </div>
        </footer>
    </div>
    <!-- ./wrapper -->

    <!-- REQUIRED SCRIPTS -->
    <!-- jQuery -->
    <script src="{{ asset('assets/plugins/jquery/jquery.min.js') }}"></script>
    <!-- Bootstrap -->
    <script src="{{ asset('assets/plugins/bootstrap/js/bootstrap.bundle.min.js') }}"></script>
    <!-- overlayScrollbars -->
    <script src="{{ asset('assets/plugins/overlayScrollbars/js/jquery.overlayScrollbars.min.js') }}"></script>
    <!-- AdminLTE App -->
    <script src="{{ asset('assets/dist/js/adminlte.js') }}"></script>

    <!-- OPTIONAL SCRIPTS -->
    <!-- Select2 -->
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- Toastr -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>

    <script>
        $(document).ready(function() {
            // --- Toastr Configurations ---
            toastr.options = {
                "closeButton": true,
                "progressBar": true,
                "positionClass": "{{ app()->getLocale() == 'ar' ? 'toast-top-left' : 'toast-top-right' }}",
                "timeOut": "5000",
                "rtl": {{ app()->getLocale() == 'ar' ? 'true' : 'false' }}
            };

            // --- 1. Global Session Message Listener ---
            @if(session('success'))
                toastr.success("{{ session('success') }}");
            @endif
            @if(session('error'))
                toastr.error("{{ session('error') }}");
            @endif
            @if(session('info'))
                toastr.info("{{ session('info') }}");
            @endif
            @if(session('warning'))
                toastr.warning("{{ session('warning') }}");
            @endif

            // --- 2. Global AJAX Setup & Unified Notification ---
            $.ajaxSetup({
                headers: {
                    'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content')
                }
            });

            // Global Success Handler for JSON responses containing 'message'
            $(document).ajaxSuccess(function(event, xhr, settings, data) {
                if (data && data.message) {
                    toastr.success(data.message);
                }
            });

            // Global Error Handler
            $(document).ajaxError(function(event, xhr, settings, thrownError) {
                if (xhr.status === 422) {
                    // Validation Errors
                    let errors = xhr.responseJSON.errors;
                    $.each(errors, function(key, val) {
                        toastr.error(val[0]);
                    });
                } else if (xhr.status === 403) {
                    toastr.error(xhr.responseJSON.message || "{{ ___('Unauthorized Access') }}");
                } else if (xhr.status === 500) {
                    toastr.error("{{ ___('Internal Server Error. Please try again.') }}");
                }
            });

            // --- 3. Global Select2 Initializer ---
            function initSelect2() {
                $('.select2').each(function() {
                    $(this).select2({
                        theme: 'bootstrap4',
                        width: '100%',
                        dir: "{{ app()->getLocale() == 'ar' ? 'rtl' : 'ltr' }}",
                        placeholder: $(this).data('placeholder') || "{{ ___('Select an option') }}"
                    });
                });
            }

            initSelect2();

            // Re-init on AJAX (Common for our Modals)
            $(document).ajaxComplete(function() {
                initSelect2();
            });
            // --- 4. Global SweetAlert2 Delete Helper ---
            window.confirmDelete = function(url, callback) {
                Swal.fire({
                    title: "{{ ___('Are you sure?') }}",
                    text: "{{ ___('This action cannot be undone!') }}",
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#d33',
                    cancelButtonColor: '#3085d6',
                    confirmButtonText: "{{ ___('Yes, delete it!') }}",
                    cancelButtonText: "{{ ___('Cancel') }}",
                    reverseButtons: {{ app()->getLocale() == 'ar' ? 'true' : 'false' }},
                    customClass: {
                        popup: 'swal2-modern-popup',
                    }
                }).then((result) => {
                    if (result.isConfirmed) {
                        $.ajax({
                            url: url,
                            type: 'DELETE',
                            success: function(response) {
                                if(callback) callback(response);
                            },
                            error: function() {
                                toastr.error("{{ ___('Error occurred during deletion.') }}");
                            }
                        });
                    }
                });
            };
        });
    </script>

    @stack('scripts')
</body>

</html>
