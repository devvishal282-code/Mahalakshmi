<form
    id="subcategory-form"
    class="admin-product-form admin-product-form--modal"
    method="POST"
    action="{{ $subcategory ? route('admin.subcategories.update', $subcategory) : route('admin.subcategories.store') }}"
>
    @csrf
    @if ($subcategory)
        @method('PUT')
    @endif

    <div class="admin-product-form-content">
        <p data-subcategory-form-errors class="admin-product-field-error" role="alert" aria-live="assertive"></p>

        <div class="admin-product-form-grid">
            <div class="admin-product-field">
                <label for="subcategory-category-id">Category <span aria-hidden="true">*</span></label>
                <select id="subcategory-category-id" name="category_id" required>
                    <option value="">Select category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) old('category_id', $subcategory?->category_id) === (string) $category->id)>
                            {{ $category->name }}{{ $category->status === 'draft' ? ' (Draft)' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="admin-product-field">
                <label for="subcategory-name">Subcategory name <span aria-hidden="true">*</span></label>
                <input id="subcategory-name" name="name" type="text" value="{{ old('name', $subcategory?->name) }}" maxlength="255" required autofocus>
            </div>

            <div class="admin-product-field">
                <label for="subcategory-status">Status <span aria-hidden="true">*</span></label>
                <select id="subcategory-status" name="status" required>
                    <option value="active" @selected(old('status', $subcategory?->status ?? 'active') === 'active')>Active</option>
                    <option value="draft" @selected(old('status', $subcategory?->status) === 'draft')>Draft</option>
                </select>
            </div>
        </div>
    </div>

    <div class="admin-product-form-actions">
        <button class="admin-product-back-button" type="button" data-subcategory-modal-close>Cancel</button>
        <button class="admin-product-add-button" type="submit">{{ $subcategory ? 'Update Subcategory' : 'Save Subcategory' }}</button>
    </div>
</form>
