@extends('admin.adminLayout')

@section('title', 'Subcategories | Mahalakshmi Admin')

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.2/css/dataTables.dataTables.min.css">
@endpush

@section('content')
    <section class="admin-dashboard">
        <div class="admin-dashboard-heading">
            <div>
                <p class="admin-dashboard-eyebrow">SUBCATEGORY MANAGEMENT</p>
                <h1>Subcategories</h1>
                <p class="admin-dashboard-description">Manage child categories and their parent categories.</p>
            </div>
            <button
                class="admin-product-add-button"
                type="button"
                data-subcategory-modal-open
                data-url="{{ route('admin.subcategories.create') }}"
            >Add Subcategory</button>
        </div>

        <div class="admin-product-table-card">
            <div class="admin-product-table-wrapper">
                <table id="subcategories-table" class="admin-product-table">
                    <thead>
                        <tr>
                            <th>Subcategory</th>
                            <th>Category</th>
                            <th>Status</th>
                            <th>Products</th>
                            <th>Created</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </section>

    <dialog id="subcategory-modal" class="admin-product-modal admin-product-modal--compact" aria-labelledby="subcategory-modal-title">
        <div class="admin-product-modal-panel">
            <div class="admin-product-modal-header">
                <h2 id="subcategory-modal-title">Subcategory</h2>
                <button class="admin-product-modal-close" type="button" data-subcategory-modal-close aria-label="Close">&times;</button>
            </div>
            <div id="subcategory-modal-body" class="admin-product-modal-body">
                <p class="admin-product-modal-loading">Loading subcategory form...</p>
            </div>
        </div>
    </dialog>
@endsection

@push('scripts')
    <script src="https://cdn.datatables.net/2.3.2/js/dataTables.min.js"></script>
    <script>
        $(function () {
            var subcategoryTable = $('#subcategories-table').DataTable({
                retrieve: true,
                serverSide: true,
                processing: true,
                paging: true,
                lengthMenu: [10, 25, 50, 100],
                pageLength: 10,
                ajax: {
                    url: @json(route('admin.subcategories.data')),
                    type: 'GET'
                },
                columns: [
                    { data: 'name', name: 'name', render: $.fn.dataTable.render.text() },
                    { data: 'category_name', name: 'category_name', render: $.fn.dataTable.render.text() },
                    { data: 'status', name: 'status', render: $.fn.dataTable.render.text() },
                    { data: 'products_count', name: 'products_count' },
                    { data: 'created_at', name: 'created_at', render: $.fn.dataTable.render.text() },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, render: function (value) { return value; } }
                ],
                order: [],
                language: {
                    emptyTable: 'No data found',
                    zeroRecords: 'No matching subcategories found.',
                    loadingRecords: 'Please wait, loading subcategories...',
                    processing: 'Loading subcategories...'
                }
            });

            var subcategoryModal = document.getElementById('subcategory-modal');
            var modalBody = $('#subcategory-modal-body');
            var request = null;

            function loadForm(url) {
                if (request) {
                    request.abort();
                }

                modalBody.html('<p class="admin-product-modal-loading">Loading subcategory form...</p>');

                if (!subcategoryModal.open) {
                    subcategoryModal.showModal();
                }

                request = $.ajax({
                    url: url,
                    method: 'GET',
                    dataType: 'json',
                    headers: { Accept: 'application/json' },
                    success: function (response) {
                        request = null;
                        $('#subcategory-modal-title').text(response.title);
                        modalBody.html(response.html);
                    },
                    error: function (xhr, status) {
                        request = null;

                        if (status !== 'abort') {
                            modalBody.html('<p class="admin-product-modal-loading" role="alert">Unable to load the subcategory form.</p>');
                            snippetapp.toast.error('Error', xhr.responseJSON?.message || 'Unable to load the subcategory form.');
                        }
                    }
                });
            }

            $(document).on('click', '[data-subcategory-modal-open], .editSubcategory', function () {
                loadForm($(this).data('url'));
            });

            $(document).on('click', '[data-subcategory-modal-close]', function () {
                subcategoryModal.close();
            });

            subcategoryModal.addEventListener('click', function (event) {
                if (event.target === subcategoryModal) {
                    subcategoryModal.close();
                }
            });

            subcategoryModal.addEventListener('close', function () {
                if (request) {
                    request.abort();
                    request = null;
                }

                modalBody.html('<p class="admin-product-modal-loading">Loading subcategory form...</p>');
            });

            $(document).on('submit', '#subcategory-form', function (event) {
                event.preventDefault();

                var form = this;
                var submitButton = $(form).find('button[type="submit"]');
                submitButton.prop('disabled', true);
                $(form).find('[data-subcategory-form-errors]').text('');

                $.ajax({
                    url: form.action,
                    method: 'POST',
                    data: new FormData(form),
                    processData: false,
                    contentType: false,
                    dataType: 'json',
                    headers: { Accept: 'application/json' },
                    success: function (response) {
                        subcategoryModal.close();
                        subcategoryTable.ajax.reload(null, false);
                        snippetapp.toast.success('Success', response.message);
                    },
                    error: function (xhr) {
                        var errors = xhr.responseJSON?.errors || {};
                        var message = Object.values(errors).flat().join(' ') || xhr.responseJSON?.message || 'Unable to save the subcategory.';
                        $(form).find('[data-subcategory-form-errors]').text(message);
                    },
                    complete: function () {
                        submitButton.prop('disabled', false);
                    }
                });
            });

            $(document).on('click', '.deleteSubcategory', function () {
                var button = $(this);
                var deleteRequest = function () {
                    $.ajax({
                        url: button.data('url'),
                        method: 'DELETE',
                        data: { _token: @json(csrf_token()) },
                        dataType: 'json',
                        headers: { Accept: 'application/json' },
                        success: function (response) {
                            subcategoryTable.ajax.reload(null, false);
                            snippetapp.toast.success('Success', response.message);
                        },
                        error: function (xhr) {
                            snippetapp.toast.error('Error', xhr.responseJSON?.message || 'Unable to delete the subcategory.');
                        }
                    });
                };

                if (window.Swal) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Are you sure?',
                        text: 'Products assigned to this subcategory will become uncategorized.',
                        showCancelButton: true,
                        confirmButtonText: 'Yes, delete it',
                        confirmButtonColor: '#a8263f'
                    }).then(function (result) {
                        if (result.isConfirmed) {
                            deleteRequest();
                        }
                    });
                } else if (window.confirm('Delete this subcategory?')) {
                    deleteRequest();
                }
            });
        });
    </script>
@endpush
