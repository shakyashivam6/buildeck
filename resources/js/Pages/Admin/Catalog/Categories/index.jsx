import AdminLayout from "@/Layouts/AdminLayout";
import SearchableSelect from "@/Components/SearchableSelect";
import FormTrainingModal, { FormTrainingButton } from "@/Components/FormTrainingModal";
import { Head, useForm, router } from "@inertiajs/react";
import { useState, useMemo, useRef } from "react";

export default function CategoriesIndex({ categories = [], uoms = [] }) {
    // Keep selectedCategory synced with updated category list
    const [selectedCategoryId, setSelectedCategoryId] = useState(categories[0]?.id || null);

    const selectedCategory = useMemo(() => {
        return categories.find(c => c.id === selectedCategoryId) || categories[0] || null;
    }, [categories, selectedCategoryId]);

    // Training Modals State
    const [showCategoryTraining, setShowCategoryTraining] = useState(false);
    const [showSubCategoryTraining, setShowSubCategoryTraining] = useState(false);

    // Format UOMs for SearchableSelect
    const formattedUoms = useMemo(() => {
        return uoms.map(u => ({
            id: u.id,
            name: `${u.name} (${u.symbol})`,
        }));
    }, [uoms]);

    // Category modal & edit state
    const [editingCategory, setEditingCategory] = useState(null);
    const [showCategoryModal, setShowCategoryModal] = useState(false);
    const [categoryImagePreview, setCategoryImagePreview] = useState(null);
    const categoryImageInputRef = useRef(null);

    const categoryForm = useForm({
        name: '',
        code: '',
        display_order: 1,
        is_active: true,
        image: null,
        remove_image: false,
    });

    const resetCategoryImageInput = () => {
        if (categoryImageInputRef.current) {
            categoryImageInputRef.current.value = '';
        }
    };

    const openCreateCategoryModal = () => {
        setEditingCategory(null);
        categoryForm.reset();
        categoryForm.clearErrors();
        categoryForm.setData({
            name: '',
            code: '',
            display_order: (categories.length + 1),
            is_active: true,
            image: null,
            remove_image: false,
        });
        setCategoryImagePreview(null);
        resetCategoryImageInput();
        setShowCategoryModal(true);
    };

    const openEditCategoryModal = (cat) => {
        setEditingCategory(cat);
        categoryForm.clearErrors();
        categoryForm.setData({
            name: cat.name,
            code: cat.code,
            display_order: cat.display_order || 1,
            is_active: !!cat.is_active,
            image: null,
            remove_image: false,
        });
        setCategoryImagePreview(cat.image_url || null);
        resetCategoryImageInput();
        setShowCategoryModal(true);
    };

    const handleCategoryImageChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            categoryForm.setData((prev) => ({
                ...prev,
                image: file,
                remove_image: false,
            }));
            setCategoryImagePreview(URL.createObjectURL(file));
        }
    };

    const handleRemoveCategoryImage = () => {
        categoryForm.setData((prev) => ({
            ...prev,
            image: null,
            remove_image: true,
        }));
        setCategoryImagePreview(null);
        resetCategoryImageInput();
    };

    const submitCategory = (e) => {
        e.preventDefault();
        if (editingCategory) {
            categoryForm.post(route('admin.catalog.categories.update', editingCategory.id), {
                forceFormData: true,
                onSuccess: () => {
                    categoryForm.reset();
                    setCategoryImagePreview(null);
                    resetCategoryImageInput();
                    setShowCategoryModal(false);
                    setEditingCategory(null);
                },
            });
        } else {
            categoryForm.post(route('admin.catalog.categories.store'), {
                forceFormData: true,
                onSuccess: () => {
                    categoryForm.reset();
                    setCategoryImagePreview(null);
                    resetCategoryImageInput();
                    setShowCategoryModal(false);
                },
            });
        }
    };

    const handleToggleCategoryStatus = (cat) => {
        router.post(route('admin.catalog.categories.toggle-status', cat.id));
    };

    const handleDeleteCategory = (cat) => {
        if (confirm(`Are you sure you want to delete category "${cat.name}" and all its sub-categories?`)) {
            router.delete(route('admin.catalog.categories.destroy', cat.id));
        }
    };

    // Sub-Category modal & edit state
    const [editingSubCategory, setEditingSubCategory] = useState(null);
    const [showSubModal, setShowSubModal] = useState(false);

    const subCategoryForm = useForm({
        category_id: selectedCategory?.id || '',
        name: '',
        code: '',
        default_base_uom_id: '',
        packing_rule_desc: '',
        allows_loose_by_default: false,
        display_order: 1,
        is_active: true,
        variant_attributes_template: [],
    });

    const openCreateSubModal = () => {
        setEditingSubCategory(null);
        subCategoryForm.reset();
        subCategoryForm.setData({
            category_id: selectedCategory?.id || '',
            name: '',
            code: '',
            default_base_uom_id: uoms[0]?.id || '',
            packing_rule_desc: '',
            allows_loose_by_default: false,
            display_order: ((selectedCategory?.sub_categories?.length || 0) + 1),
            is_active: true,
            variant_attributes_template: [],
        });
        setShowSubModal(true);
    };

    const openEditSubModal = (sub) => {
        setEditingSubCategory(sub);
        subCategoryForm.setData({
            category_id: sub.category_id,
            name: sub.name,
            code: sub.code,
            default_base_uom_id: sub.default_base_uom_id,
            packing_rule_desc: sub.packing_rule_desc || '',
            allows_loose_by_default: !!sub.allows_loose_by_default,
            display_order: sub.display_order || 1,
            is_active: !!sub.is_active,
            variant_attributes_template: Array.isArray(sub.variant_attributes_template)
                ? sub.variant_attributes_template.map((a) => ({
                    name: a.name || '',
                    values: Array.isArray(a.values) ? a.values : [],
                }))
                : [],
        });
        setShowSubModal(true);
    };

    const addSubVariantAttr = () => {
        subCategoryForm.setData('variant_attributes_template', [
            ...(subCategoryForm.data.variant_attributes_template || []),
            { name: '', values: [] },
        ]);
    };

    const removeSubVariantAttr = (idx) => {
        subCategoryForm.setData(
            'variant_attributes_template',
            (subCategoryForm.data.variant_attributes_template || []).filter((_, i) => i !== idx)
        );
    };

    const updateSubVariantAttr = (idx, field, val) => {
        const updated = [...(subCategoryForm.data.variant_attributes_template || [])];
        if (field === 'valuesText') {
            updated[idx] = {
                ...updated[idx],
                values: val.split(',').map((v) => v.trim()).filter(Boolean),
                _valuesText: val,
            };
        } else {
            updated[idx] = { ...updated[idx], [field]: val };
        }
        subCategoryForm.setData('variant_attributes_template', updated);
    };

    const submitSubCategory = (e) => {
        e.preventDefault();
        if (editingSubCategory) {
            subCategoryForm.post(route('admin.catalog.sub-categories.update', editingSubCategory.id), {
                onSuccess: () => {
                    subCategoryForm.reset();
                    setShowSubModal(false);
                    setEditingSubCategory(null);
                },
            });
        } else {
            subCategoryForm.post(route('admin.catalog.sub-categories.store'), {
                onSuccess: () => {
                    subCategoryForm.reset();
                    setShowSubModal(false);
                },
            });
        }
    };

    const handleToggleSubCategoryStatus = (sub) => {
        router.post(route('admin.catalog.sub-categories.toggle-status', sub.id));
    };

    const handleDeleteSubCategory = (sub) => {
        if (confirm(`Are you sure you want to delete sub-category "${sub.name}"?`)) {
            router.delete(route('admin.catalog.sub-categories.destroy', sub.id));
        }
    };

    return (
        <AdminLayout
            title="Categories & Sub-Categories Master"
            breadcrumbs={['Admin', 'Product Master', 'Categories']}
        >
            <Head title="Categories & Sub-Categories - BuilDeck Admin" />

            <div className="row g-3">
                {/* Left Column: Categories List */}
                <div className="col-lg-4 col-md-5">
                    <div className="card shadow-sm border-0 h-100">
                        <div className="card-header bg-transparent d-flex justify-content-between align-items-center py-3 border-bottom">
                            <h5 className="card-title mb-0 fw-semibold">
                                <i className="ri-folder-3-line me-2 text-primary"></i>
                                Main Categories
                            </h5>
                            <div className="d-flex align-items-center gap-1">
                                <FormTrainingButton
                                    onClick={() => setShowCategoryTraining(true)}
                                    label="Guide"
                                />
                                <button
                                    className="btn btn-sm btn-outline-primary"
                                    onClick={openCreateCategoryModal}
                                >
                                    <i className="ri-add-line me-1"></i> New
                                </button>
                            </div>
                        </div>
                        <div className="list-group list-group-flush">
                            {categories.map((cat) => {
                                const isSelected = selectedCategory?.id === cat.id;
                                return (
                                    <div
                                        key={cat.id}
                                        onClick={() => setSelectedCategoryId(cat.id)}
                                        className={`list-group-item list-group-item-action d-flex justify-content-between align-items-center p-3 border-start-0 border-end-0 cursor-pointer ${
                                            isSelected ? 'bg-primary-subtle border-primary text-primary fw-bold' : ''
                                        }`}
                                    >
                                        <div className="d-flex align-items-center gap-2">
                                            {/* Status Dot */}
                                            <span
                                                className={`badge rounded-circle p-1 ${cat.is_active ? 'bg-success' : 'bg-secondary'}`}
                                                style={{ width: '8px', height: '8px' }}
                                                title={cat.is_active ? 'Active Category' : 'Inactive Category'}
                                            ></span>
                                            {cat.image_url ? (
                                                <img
                                                    src={cat.image_url}
                                                    alt={cat.name}
                                                    className="rounded border object-fit-cover flex-shrink-0"
                                                    style={{ width: '36px', height: '36px' }}
                                                />
                                            ) : (
                                                <div
                                                    className="rounded border bg-body-tertiary d-flex align-items-center justify-content-center text-muted flex-shrink-0"
                                                    style={{ width: '36px', height: '36px' }}
                                                >
                                                    <i className="ri-image-line fs-16"></i>
                                                </div>
                                            )}
                                            <div>
                                                <div className="fs-14">{cat.name}</div>
                                                <span className="text-muted fs-11 font-monospace">{cat.code}</span>
                                            </div>
                                        </div>

                                        <div className="d-flex align-items-center gap-2">
                                            <span className={`badge rounded-pill ${isSelected ? 'bg-primary text-white' : 'bg-body-secondary text-body'}`}>
                                                {cat.sub_categories?.length || 0} sub
                                            </span>
                                            <button
                                                type="button"
                                                className="btn btn-sm btn-outline-secondary p-1 px-2"
                                                onClick={(e) => {
                                                    e.stopPropagation();
                                                    openEditCategoryModal(cat);
                                                }}
                                                title="Edit Category"
                                            >
                                                <i className="ri-pencil-line fs-13"></i>
                                            </button>
                                        </div>
                                    </div>
                                );
                            })}
                        </div>
                    </div>
                </div>

                {/* Right Column: Sub-Categories in selected Category */}
                <div className="col-lg-8 col-md-7">
                    <div className="card shadow-sm border-0 h-100">
                        {/* Header with Category Controls */}
                        <div className="card-header bg-transparent py-3 border-bottom">
                            <div className="d-flex flex-wrap justify-content-between align-items-center gap-2">
                                <div className="d-flex align-items-center gap-3">
                                    {selectedCategory?.image_url && (
                                        <img
                                            src={selectedCategory.image_url}
                                            alt={selectedCategory.name}
                                            className="rounded border object-fit-cover flex-shrink-0"
                                            style={{ width: '44px', height: '44px' }}
                                        />
                                    )}
                                    <div>
                                        <div className="d-flex align-items-center gap-2">
                                            <h5 className="card-title mb-0 fw-semibold text-body">
                                                <i className="ri-node-tree me-1 text-primary"></i>
                                                {selectedCategory?.name}
                                            </h5>
                                            <button
                                                type="button"
                                                onClick={() => selectedCategory && handleToggleCategoryStatus(selectedCategory)}
                                                className={`badge border-0 cursor-pointer ${
                                                    selectedCategory?.is_active
                                                        ? 'bg-success-subtle text-success'
                                                        : 'bg-danger-subtle text-danger'
                                                }`}
                                                title="Click to toggle Category Active/Inactive"
                                            >
                                                {selectedCategory?.is_active ? '● Active' : '○ Inactive'}
                                            </button>
                                        </div>
                                        <small className="text-muted">
                                            Code: <code className="text-body bg-body-secondary px-1">{selectedCategory?.code}</code> | Sub-Categories: {selectedCategory?.sub_categories?.length || 0}
                                        </small>
                                    </div>
                                </div>

                                <div className="d-flex align-items-center gap-2">
                                    <FormTrainingButton
                                        onClick={() => setShowSubCategoryTraining(true)}
                                        label="Sub-Category Guide"
                                    />
                                    {selectedCategory && (
                                        <>
                                            <button
                                                className="btn btn-sm btn-outline-secondary"
                                                onClick={() => openEditCategoryModal(selectedCategory)}
                                                title="Edit this Category"
                                            >
                                                <i className="ri-edit-line me-1"></i> Edit
                                            </button>
                                            <button
                                                className="btn btn-sm btn-outline-danger"
                                                onClick={() => handleDeleteCategory(selectedCategory)}
                                                title="Delete Category"
                                            >
                                                <i className="ri-delete-bin-line me-1"></i> Delete
                                            </button>
                                        </>
                                    )}
                                    <button
                                        className="btn btn-sm btn-success ms-1"
                                        onClick={openCreateSubModal}
                                    >
                                        <i className="ri-add-line me-1"></i> Add Sub-Category
                                    </button>
                                </div>
                            </div>
                        </div>

                        {/* Table */}
                        <div className="card-body p-0">
                            <div className="table-responsive">
                                <table className="table table-hover align-middle mb-0">
                                    <thead className="table-light">
                                        <tr>
                                            <th>Sub-Category</th>
                                            <th>Base UOM</th>
                                            <th>Packing / Sizing Rule</th>
                                            <th>Loose Sale</th>
                                            <th>Status</th>
                                            <th className="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {!selectedCategory?.sub_categories || selectedCategory.sub_categories.length === 0 ? (
                                            <tr>
                                                <td colSpan="6" className="text-center py-5 text-muted">
                                                    No sub-categories in this category yet. Click "Add Sub-Category" to create one.
                                                </td>
                                            </tr>
                                        ) : (
                                            selectedCategory.sub_categories.map((sub) => (
                                                <tr key={sub.id} className={!sub.is_active ? 'opacity-75 bg-light-subtle' : ''}>
                                                    <td>
                                                        <div className="fw-semibold text-dark">{sub.name}</div>
                                                        <span className="text-muted fs-11 font-monospace">{sub.code}</span>
                                                    </td>
                                                    <td>
                                                        <span className="badge bg-secondary-subtle text-secondary border">
                                                            {sub.default_base_uom?.name} ({sub.default_base_uom?.symbol})
                                                        </span>
                                                    </td>
                                                    <td className="fs-12 text-muted" style={{ maxWidth: '200px' }}>
                                                        {sub.packing_rule_desc || '-'}
                                                    </td>
                                                    <td>
                                                        <span className={`badge ${sub.allows_loose_by_default ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger'}`}>
                                                            {sub.allows_loose_by_default ? 'Loose OK' : 'Full Pack'}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <button
                                                            type="button"
                                                            onClick={() => handleToggleSubCategoryStatus(sub)}
                                                            className={`badge border-0 cursor-pointer ${
                                                                sub.is_active
                                                                    ? 'bg-success-subtle text-success'
                                                                    : 'bg-secondary-subtle text-secondary'
                                                            }`}
                                                            title="Click to toggle status"
                                                        >
                                                            {sub.is_active ? 'Active' : 'Inactive'}
                                                        </button>
                                                    </td>
                                                    <td className="text-end">
                                                        <div className="btn-group btn-group-sm">
                                                            <button
                                                                className="btn btn-outline-primary"
                                                                onClick={() => openEditSubModal(sub)}
                                                                title="Edit Sub-Category"
                                                            >
                                                                <i className="ri-pencil-line"></i>
                                                            </button>
                                                            <button
                                                                className="btn btn-outline-danger"
                                                                onClick={() => handleDeleteSubCategory(sub)}
                                                                title="Delete Sub-Category"
                                                            >
                                                                <i className="ri-delete-bin-line"></i>
                                                            </button>
                                                        </div>
                                                    </td>
                                                </tr>
                                            ))
                                        )}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Category Modal (Create & Edit) */}
            {showCategoryModal && (
                <div className="modal show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.5)' }}>
                    <div className="modal-dialog">
                        <div className="modal-content">
                            <div className="modal-header d-flex justify-content-between align-items-center">
                                <div className="d-flex align-items-center gap-2">
                                    <h5 className="modal-title mb-0">
                                        {editingCategory ? `Edit Category: ${editingCategory.name}` : 'Create Main Category'}
                                    </h5>
                                    <FormTrainingButton
                                        onClick={() => setShowCategoryTraining(true)}
                                        label="Input Training"
                                    />
                                </div>
                                <button type="button" className="btn-close" onClick={() => setShowCategoryModal(false)}></button>
                            </div>
                            <form onSubmit={submitCategory}>
                                <div className="modal-body">
                                    <div className="mb-3">
                                        <label className="form-label fw-semibold">Category Name <span className="text-danger">*</span></label>
                                        <input
                                            type="text"
                                            className="form-control"
                                            value={categoryForm.data.name}
                                            onChange={(e) => categoryForm.setData('name', e.target.value)}
                                            placeholder="e.g. Structural & Masonry Materials"
                                            required
                                        />
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label fw-semibold">Category Code <span className="text-danger">*</span></label>
                                        <input
                                            type="text"
                                            className="form-control"
                                            value={categoryForm.data.code}
                                            onChange={(e) => categoryForm.setData('code', e.target.value.toUpperCase())}
                                            placeholder="e.g. CAT_STRUCTURAL"
                                            required
                                        />
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label fw-semibold d-flex justify-content-between align-items-center">
                                            <span>Category Image</span>
                                            {categoryImagePreview && (
                                                <button
                                                    type="button"
                                                    className="btn btn-sm btn-link text-danger p-0 text-decoration-none"
                                                    onClick={handleRemoveCategoryImage}
                                                >
                                                    <i className="ri-delete-bin-line me-1"></i>Remove
                                                </button>
                                            )}
                                        </label>

                                        {categoryImagePreview ? (
                                            <div className="text-center border rounded bg-body-tertiary p-2 mb-2">
                                                <img
                                                    src={categoryImagePreview}
                                                    alt="Category preview"
                                                    className="rounded img-fluid"
                                                    style={{ maxHeight: '140px', objectFit: 'contain' }}
                                                />
                                            </div>
                                        ) : (
                                            <div className="border border-dashed rounded p-3 text-center bg-body-tertiary mb-2 text-muted">
                                                <i className="ri-image-add-line fs-24 text-primary d-block mb-1"></i>
                                                <span className="fs-12">Upload category image (optional)</span>
                                            </div>
                                        )}

                                        <input
                                            ref={categoryImageInputRef}
                                            type="file"
                                            accept="image/*"
                                            className={`form-control ${categoryForm.errors.image ? 'is-invalid' : ''}`}
                                            onChange={handleCategoryImageChange}
                                        />
                                        <small className="text-muted fs-11">Max 5MB (JPG, PNG, WebP, GIF, SVG).</small>
                                        {categoryForm.errors.image && (
                                            <div className="invalid-feedback">{categoryForm.errors.image}</div>
                                        )}
                                    </div>
                                    <div className="mb-3">
                                        <label className="form-label fw-semibold">Display Order</label>
                                        <input
                                            type="number"
                                            className="form-control"
                                            value={categoryForm.data.display_order}
                                            onChange={(e) => categoryForm.setData('display_order', e.target.value)}
                                        />
                                    </div>
                                    <div className="form-check form-switch mb-3">
                                        <input
                                            type="checkbox"
                                            className="form-check-input"
                                            id="categoryActiveSwitch"
                                            checked={categoryForm.data.is_active}
                                            onChange={(e) => categoryForm.setData('is_active', e.target.checked)}
                                        />
                                        <label className="form-check-label" htmlFor="categoryActiveSwitch">
                                            Status: {categoryForm.data.is_active ? 'Active' : 'Inactive'}
                                        </label>
                                    </div>
                                </div>
                                <div className="modal-footer">
                                    <button type="button" className="btn btn-light" onClick={() => setShowCategoryModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-primary" disabled={categoryForm.processing}>
                                        <i className="ri-save-line me-1"></i>
                                        {editingCategory ? 'Update Category' : 'Save Category'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* Sub-Category Modal (Create & Edit) */}
            {showSubModal && (
                <div className="modal show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.5)' }}>
                    <div className="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                        <div className="modal-content">
                            <div className="modal-header d-flex justify-content-between align-items-center">
                                <div className="d-flex align-items-center gap-2">
                                    <h5 className="modal-title mb-0">
                                        {editingSubCategory ? `Edit Sub-Category: ${editingSubCategory.name}` : `Add Sub-Category to ${selectedCategory?.name}`}
                                    </h5>
                                    <FormTrainingButton
                                        onClick={() => setShowSubCategoryTraining(true)}
                                        label="Input Training"
                                    />
                                </div>
                                <button type="button" className="btn-close" onClick={() => setShowSubModal(false)}></button>
                            </div>
                            <form onSubmit={submitSubCategory} className="d-flex flex-column flex-grow-1 overflow-hidden">
                                <div className="modal-body overflow-auto">
                                    <div className="row g-3 mb-3">
                                        <div className="col-md-6">
                                            <label className="form-label fw-semibold">Parent Category <span className="text-danger">*</span></label>
                                            <SearchableSelect
                                                options={categories}
                                                value={subCategoryForm.data.category_id}
                                                onChange={(val) => subCategoryForm.setData('category_id', val)}
                                                placeholder="Select Parent Category..."
                                                error={subCategoryForm.errors.category_id}
                                            />
                                            {subCategoryForm.errors.category_id && (
                                                <div className="text-danger fs-12 mt-1">{subCategoryForm.errors.category_id}</div>
                                            )}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label fw-semibold">Default Base UOM <span className="text-danger">*</span></label>
                                            <SearchableSelect
                                                options={formattedUoms}
                                                value={subCategoryForm.data.default_base_uom_id}
                                                onChange={(val) => subCategoryForm.setData('default_base_uom_id', val)}
                                                placeholder="Search and Select Base Unit..."
                                            />
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label fw-semibold">Sub-Category Name <span className="text-danger">*</span></label>
                                            <input
                                                type="text"
                                                className="form-control"
                                                value={subCategoryForm.data.name}
                                                onChange={(e) => subCategoryForm.setData('name', e.target.value)}
                                                placeholder="e.g. Cement, TMT Steel Bars, Ceramic Tiles"
                                                required
                                            />
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label fw-semibold">Code <span className="text-danger">*</span></label>
                                            <input
                                                type="text"
                                                className="form-control"
                                                value={subCategoryForm.data.code}
                                                onChange={(e) => subCategoryForm.setData('code', e.target.value.toUpperCase())}
                                                placeholder="e.g. SUB_CEMENT"
                                                required
                                            />
                                        </div>
                                        <div className="col-12">
                                            <label className="form-label fw-semibold">Packing / Sizing Rule Description</label>
                                            <input
                                                type="text"
                                                className="form-control"
                                                value={subCategoryForm.data.packing_rule_desc}
                                                onChange={(e) => subCategoryForm.setData('packing_rule_desc', e.target.value)}
                                                placeholder="e.g. Standard 50 Kg Moisture-Proof Bag"
                                            />
                                        </div>
                                    </div>
                                    <div className="border rounded p-2 mb-3 bg-light-subtle">
                                        <div className="d-flex justify-content-between align-items-center mb-2">
                                            <div>
                                                <span className="fw-semibold fs-13">Dynamic Variant Attributes (Optional)</span>
                                                <div className="text-muted" style={{ fontSize: '11px' }}>
                                                    Set once here (e.g. Coil Size, Wire Thickness, Colour) — products will show dropdowns automatically.
                                                </div>
                                            </div>
                                            <button type="button" className="btn btn-sm btn-outline-primary" onClick={addSubVariantAttr}>
                                                + Add Attribute
                                            </button>
                                        </div>
                                        {(subCategoryForm.data.variant_attributes_template || []).map((attr, idx) => (
                                            <div className="row g-2 align-items-center mb-2" key={idx}>
                                                <div className="col-4">
                                                    <input
                                                        type="text"
                                                        className="form-control form-control-sm"
                                                        placeholder="Attribute (e.g. Coil Size)"
                                                        value={attr.name}
                                                        onChange={(e) => updateSubVariantAttr(idx, 'name', e.target.value)}
                                                    />
                                                </div>
                                                <div className="col-7">
                                                    <input
                                                        type="text"
                                                        className="form-control form-control-sm"
                                                        placeholder="Values: 90 Meters, 180 Meters"
                                                        value={attr._valuesText !== undefined ? attr._valuesText : (attr.values || []).join(', ')}
                                                        onChange={(e) => updateSubVariantAttr(idx, 'valuesText', e.target.value)}
                                                    />
                                                </div>
                                                <div className="col-1">
                                                    <button type="button" className="btn btn-sm btn-outline-danger w-100" onClick={() => removeSubVariantAttr(idx)}>×</button>
                                                </div>
                                            </div>
                                        ))}
                                    </div>
                                    <div className="row g-2 mb-3">
                                        <div className="col-6">
                                            <div className="form-check form-switch p-2 border rounded">
                                                <input
                                                    type="checkbox"
                                                    className="form-check-input ms-0 me-2"
                                                    id="allowsLooseSwitch"
                                                    checked={subCategoryForm.data.allows_loose_by_default}
                                                    onChange={(e) => subCategoryForm.setData('allows_loose_by_default', e.target.checked)}
                                                />
                                                <label className="form-check-label fs-13" htmlFor="allowsLooseSwitch">
                                                    Allow Loose Sale
                                                </label>
                                            </div>
                                        </div>
                                        <div className="col-6">
                                            <div className="form-check form-switch p-2 border rounded">
                                                <input
                                                    type="checkbox"
                                                    className="form-check-input ms-0 me-2"
                                                    id="subActiveSwitch"
                                                    checked={subCategoryForm.data.is_active}
                                                    onChange={(e) => subCategoryForm.setData('is_active', e.target.checked)}
                                                />
                                                <label className="form-check-label fs-13" htmlFor="subActiveSwitch">
                                                    Status: {subCategoryForm.data.is_active ? 'Active' : 'Inactive'}
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div className="modal-footer">
                                    <button type="button" className="btn btn-light" onClick={() => setShowSubModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-success" disabled={subCategoryForm.processing}>
                                        <i className="ri-save-line me-1"></i>
                                        {editingSubCategory ? 'Update Sub-Category' : 'Save Sub-Category'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* Form Training Modals */}
            <FormTrainingModal
                isOpen={showCategoryTraining}
                onClose={() => setShowCategoryTraining(false)}
                formKey="category"
            />

            <FormTrainingModal
                isOpen={showSubCategoryTraining}
                onClose={() => setShowSubCategoryTraining(false)}
                formKey="subCategory"
            />
        </AdminLayout>
    );
}
