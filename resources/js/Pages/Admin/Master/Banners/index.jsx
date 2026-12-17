import AdminLayout from "@/Layouts/AdminLayout";
import SearchableSelect from "@/Components/SearchableSelect";
import { Head, router, useForm, usePage } from "@inertiajs/react";
import { useMemo, useRef, useState } from "react";

export default function BannersIndex({ banners = [], categories = [], products = [] }) {
    const { flash } = usePage().props;

    const [showModal, setShowModal] = useState(false);
    const [editingBanner, setEditingBanner] = useState(null);
    const [imagePreview, setImagePreview] = useState(null);
    const [highlightInput, setHighlightInput] = useState("");
    const fileInputRef = useRef(null);

    const { data, setData, post, processing, errors, reset, clearErrors } = useForm({
        placement: "hero",
        title: "",
        subtitle: "",
        cta_text: "",
        image: null,
        image_url_input: "",
        remove_image: false,
        highlights: [],
        action_type: "none",
        action_target: "",
        display_order: 1,
        is_active: true,
    });

    const formattedCategories = useMemo(
        () => categories.map((c) => ({ id: String(c.id), name: `${c.name} (${c.code})` })),
        [categories]
    );

    const formattedProducts = useMemo(
        () => products.map((p) => ({ id: String(p.id), name: `${p.name}${p.sku ? ` (${p.sku})` : ""}` })),
        [products]
    );

    const resetFileInput = () => {
        if (fileInputRef.current) {
            fileInputRef.current.value = "";
        }
    };

    const openCreateModal = () => {
        setEditingBanner(null);
        reset();
        clearErrors();
        setData({
            placement: "hero",
            title: "",
            subtitle: "",
            cta_text: "",
            image: null,
            image_url_input: "",
            remove_image: false,
            highlights: [],
            action_type: "none",
            action_target: "",
            display_order: banners.length + 1,
            is_active: true,
        });
        setImagePreview(null);
        setHighlightInput("");
        resetFileInput();
        setShowModal(true);
    };

    const openEditModal = (banner) => {
        const isExternalUrl =
            typeof banner.image === "string" &&
            (banner.image.startsWith("http://") || banner.image.startsWith("https://"));

        setEditingBanner(banner);
        clearErrors();
        setData({
            placement: banner.placement || "hero",
            title: banner.title || "",
            subtitle: banner.subtitle || "",
            cta_text: banner.cta_text || "",
            image: null,
            image_url_input: isExternalUrl ? banner.image : "",
            remove_image: false,
            highlights: Array.isArray(banner.highlights) ? banner.highlights : [],
            action_type: banner.action_type || "none",
            action_target: banner.action_target || "",
            display_order: banner.display_order ?? 0,
            is_active: !!banner.is_active,
        });
        setImagePreview(banner.image_url || null);
        setHighlightInput("");
        resetFileInput();
        setShowModal(true);
    };

    const handleImageChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            setData((prev) => ({
                ...prev,
                image: file,
                image_url_input: "",
                remove_image: false,
            }));
            setImagePreview(URL.createObjectURL(file));
        }
    };

    const handleRemoveImage = () => {
        setData((prev) => ({
            ...prev,
            image: null,
            image_url_input: "",
            remove_image: true,
        }));
        setImagePreview(null);
        resetFileInput();
    };

    const handleAddHighlight = () => {
        const trimmed = highlightInput.trim();
        if (!trimmed) {
            return;
        }
        setData("highlights", [...data.highlights, trimmed]);
        setHighlightInput("");
    };

    const handleRemoveHighlight = (index) => {
        setData(
            "highlights",
            data.highlights.filter((_, i) => i !== index)
        );
    };

    const handleSubmit = (e) => {
        e.preventDefault();
        const options = {
            forceFormData: true,
            onSuccess: () => {
                reset();
                setImagePreview(null);
                resetFileInput();
                setShowModal(false);
                setEditingBanner(null);
            },
        };

        if (editingBanner) {
            post(route("admin.master.banners.update", editingBanner.id), options);
        } else {
            post(route("admin.master.banners.store"), options);
        }
    };

    const handleToggleStatus = (banner) => {
        router.post(route("admin.master.banners.toggle-status", banner.id));
    };

    const handleDelete = (banner) => {
        if (confirm(`Delete banner "${banner.title}"?`)) {
            router.delete(route("admin.master.banners.destroy", banner.id));
        }
    };

    return (
        <AdminLayout
            title="Homescreen Banners"
            breadcrumbs={["Admin", "Master", "Homescreen Banners"]}
        >
            <Head title="Homescreen Banners - BuilDeck Admin" />

            {flash?.success && (
                <div className="alert alert-success alert-dismissible fade show" role="alert">
                    <i className="ri-checkbox-circle-line me-2"></i>
                    {flash.success}
                </div>
            )}

            <div className="card shadow-sm border-0">
                <div className="card-header bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2 py-3 border-bottom">
                    <div>
                        <h5 className="card-title mb-0 fw-semibold">
                            <i className="ri-advertisement-line me-2 text-primary"></i>
                            Customer Homescreen Promotional Banners
                        </h5>
                        <small className="text-muted">
                            Manage Hero and Mid-Page banners served via <code>/api/customer/banners</code> &amp; <code>/api/customer/home</code>
                        </small>
                    </div>
                    <button type="button" className="btn btn-primary btn-sm" onClick={openCreateModal}>
                        <i className="ri-add-line me-1"></i> Add Banner
                    </button>
                </div>

                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table table-hover align-middle mb-0">
                            <thead className="table-light">
                                <tr>
                                    <th>Banner</th>
                                    <th>Placement</th>
                                    <th>CTA / Highlights</th>
                                    <th>Action Target</th>
                                    <th>Order</th>
                                    <th>Status</th>
                                    <th className="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {banners.length === 0 ? (
                                    <tr>
                                        <td colSpan="7" className="text-center py-5 text-muted">
                                            No banners configured yet. Click &ldquo;Add Banner&rdquo; to create your first hero or mid-page banner.
                                        </td>
                                    </tr>
                                ) : (
                                    banners.map((banner) => (
                                        <tr key={banner.id} className={!banner.is_active ? "opacity-75" : ""}>
                                            <td>
                                                <div className="d-flex align-items-center gap-3">
                                                    {banner.image_url ? (
                                                        <img
                                                            src={banner.image_url}
                                                            alt={banner.title}
                                                            className="rounded border object-fit-cover flex-shrink-0"
                                                            style={{ width: "64px", height: "40px" }}
                                                        />
                                                    ) : (
                                                        <div
                                                            className="rounded border bg-body-tertiary d-flex align-items-center justify-content-center text-muted flex-shrink-0"
                                                            style={{ width: "64px", height: "40px" }}
                                                        >
                                                            <i className="ri-image-line fs-18"></i>
                                                        </div>
                                                    )}
                                                    <div>
                                                        <div className="fw-semibold">{banner.title}</div>
                                                        {banner.subtitle && (
                                                            <small className="text-muted d-block">{banner.subtitle}</small>
                                                        )}
                                                    </div>
                                                </div>
                                            </td>
                                            <td>
                                                <span
                                                    className={`badge ${
                                                        banner.placement === "hero"
                                                            ? "bg-primary-subtle text-primary"
                                                            : "bg-info-subtle text-info"
                                                    }`}
                                                >
                                                    {banner.placement === "hero" ? "Hero Banner" : "Mid Banner"}
                                                </span>
                                            </td>
                                            <td>
                                                {banner.cta_text && (
                                                    <span className="badge bg-secondary-subtle text-secondary me-1">
                                                        {banner.cta_text}
                                                    </span>
                                                )}
                                                {Array.isArray(banner.highlights) && banner.highlights.length > 0 && (
                                                    <div className="d-flex flex-wrap gap-1 mt-1">
                                                        {banner.highlights.map((item, idx) => (
                                                            <span key={idx} className="badge bg-light text-dark border">
                                                                {item}
                                                            </span>
                                                        ))}
                                                    </div>
                                                )}
                                            </td>
                                            <td className="small">
                                                <span className="text-uppercase fw-semibold">{banner.action_type}</span>
                                                {banner.action_target && (
                                                    <div className="text-muted text-truncate" style={{ maxWidth: "160px" }}>
                                                        {banner.action_target}
                                                    </div>
                                                )}
                                            </td>
                                            <td>{banner.display_order}</td>
                                            <td>
                                                <button
                                                    type="button"
                                                    onClick={() => handleToggleStatus(banner)}
                                                    className={`badge border-0 cursor-pointer ${
                                                        banner.is_active
                                                            ? "bg-success-subtle text-success"
                                                            : "bg-secondary-subtle text-secondary"
                                                    }`}
                                                >
                                                    {banner.is_active ? "Active" : "Inactive"}
                                                </button>
                                            </td>
                                            <td className="text-end">
                                                <div className="btn-group btn-group-sm">
                                                    <button
                                                        type="button"
                                                        className="btn btn-outline-primary"
                                                        onClick={() => openEditModal(banner)}
                                                        title="Edit Banner"
                                                    >
                                                        <i className="ri-pencil-line"></i>
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="btn btn-outline-danger"
                                                        onClick={() => handleDelete(banner)}
                                                        title="Delete Banner"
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

            {showModal && (
                <div className="modal show d-block" tabIndex="-1" style={{ backgroundColor: "rgba(0,0,0,0.5)" }}>
                    <div className="modal-dialog modal-lg">
                        <div className="modal-content">
                            <div className="modal-header">
                                <h5 className="modal-title mb-0">
                                    {editingBanner ? `Edit Banner: ${editingBanner.title}` : "Create Promotional Banner"}
                                </h5>
                                <button type="button" className="btn-close" onClick={() => setShowModal(false)}></button>
                            </div>
                            <form onSubmit={handleSubmit}>
                                <div className="modal-body">
                                    <div className="row g-3">
                                        <div className="col-md-4">
                                            <label className="form-label fw-semibold">
                                                Placement <span className="text-danger">*</span>
                                            </label>
                                            <select
                                                className={`form-select ${errors.placement ? "is-invalid" : ""}`}
                                                value={data.placement}
                                                onChange={(e) => setData("placement", e.target.value)}
                                            >
                                                <option value="hero">Hero Banner (Top)</option>
                                                <option value="mid_banner">Mid-Page Promo Banner</option>
                                            </select>
                                            {errors.placement && <div className="invalid-feedback">{errors.placement}</div>}
                                        </div>

                                        <div className="col-md-4">
                                            <label className="form-label fw-semibold">Display Order</label>
                                            <input
                                                type="number"
                                                min="0"
                                                className={`form-control ${errors.display_order ? "is-invalid" : ""}`}
                                                value={data.display_order}
                                                onChange={(e) => setData("display_order", e.target.value)}
                                            />
                                        </div>

                                        <div className="col-md-4 d-flex align-items-end">
                                            <div className="form-check form-switch p-2 border rounded w-100">
                                                <input
                                                    type="checkbox"
                                                    className="form-check-input ms-0 me-2"
                                                    id="bannerActiveSwitch"
                                                    checked={data.is_active}
                                                    onChange={(e) => setData("is_active", e.target.checked)}
                                                />
                                                <label className="form-check-label fw-semibold" htmlFor="bannerActiveSwitch">
                                                    {data.is_active ? "Active" : "Inactive"}
                                                </label>
                                            </div>
                                        </div>

                                        <div className="col-md-8">
                                            <label className="form-label fw-semibold">
                                                Banner Title <span className="text-danger">*</span>
                                            </label>
                                            <input
                                                type="text"
                                                maxLength={200}
                                                className={`form-control ${errors.title ? "is-invalid" : ""}`}
                                                value={data.title}
                                                onChange={(e) => setData("title", e.target.value)}
                                                placeholder="e.g. Build Stronger With Builddeck"
                                                required
                                            />
                                            {errors.title && <div className="invalid-feedback">{errors.title}</div>}
                                        </div>

                                        <div className="col-md-4">
                                            <label className="form-label fw-semibold">CTA Button Text</label>
                                            <input
                                                type="text"
                                                maxLength={80}
                                                className="form-control"
                                                value={data.cta_text}
                                                onChange={(e) => setData("cta_text", e.target.value)}
                                                placeholder="e.g. Shop Now"
                                            />
                                        </div>

                                        <div className="col-12">
                                            <label className="form-label fw-semibold">Subtitle</label>
                                            <input
                                                type="text"
                                                maxLength={255}
                                                className="form-control"
                                                value={data.subtitle}
                                                onChange={(e) => setData("subtitle", e.target.value)}
                                                placeholder="e.g. Premium Construction Materials at Best Price"
                                            />
                                        </div>

                                        {/* Banner Image Upload or URL */}
                                        <div className="col-12">
                                            <label className="form-label fw-semibold d-flex justify-content-between align-items-center">
                                                <span>Banner Image</span>
                                                {imagePreview && (
                                                    <button
                                                        type="button"
                                                        className="btn btn-sm btn-link text-danger p-0 text-decoration-none"
                                                        onClick={handleRemoveImage}
                                                    >
                                                        <i className="ri-delete-bin-line me-1"></i>Remove
                                                    </button>
                                                )}
                                            </label>
                                            {imagePreview && (
                                                <div className="text-center border rounded bg-body-tertiary p-2 mb-2">
                                                    <img
                                                        src={imagePreview}
                                                        alt="Banner preview"
                                                        className="rounded img-fluid"
                                                        style={{ maxHeight: "140px", objectFit: "contain" }}
                                                    />
                                                </div>
                                            )}
                                            <div className="row g-2">
                                                <div className="col-md-6">
                                                    <input
                                                        ref={fileInputRef}
                                                        type="file"
                                                        accept="image/*"
                                                        className={`form-control ${errors.image ? "is-invalid" : ""}`}
                                                        onChange={handleImageChange}
                                                    />
                                                    {errors.image && <div className="invalid-feedback">{errors.image}</div>}
                                                    <small className="text-muted fs-11">Upload image (max 5MB)</small>
                                                </div>
                                                <div className="col-md-6">
                                                    <input
                                                        type="url"
                                                        className={`form-control ${errors.image_url_input ? "is-invalid" : ""}`}
                                                        value={data.image_url_input}
                                                        onChange={(e) => {
                                                            setData((prev) => ({
                                                                ...prev,
                                                                image_url_input: e.target.value,
                                                                image: null,
                                                                remove_image: false,
                                                            }));
                                                            setImagePreview(e.target.value || null);
                                                            resetFileInput();
                                                        }}
                                                        placeholder="Or paste external image URL (https://...)"
                                                    />
                                                    {errors.image_url_input && (
                                                        <div className="invalid-feedback">{errors.image_url_input}</div>
                                                    )}
                                                </div>
                                            </div>
                                        </div>

                                        {/* Action Type & Target */}
                                        <div className="col-md-5">
                                            <label className="form-label fw-semibold">Tap Action Type</label>
                                            <select
                                                className="form-select"
                                                value={data.action_type}
                                                onChange={(e) =>
                                                    setData((prev) => ({
                                                        ...prev,
                                                        action_type: e.target.value,
                                                        action_target: "",
                                                    }))
                                                }
                                            >
                                                <option value="none">None</option>
                                                <option value="category">Open Category</option>
                                                <option value="product">Open Product</option>
                                                <option value="url">Open External URL</option>
                                            </select>
                                        </div>

                                        <div className="col-md-7">
                                            <label className="form-label fw-semibold">Action Target</label>
                                            {data.action_type === "category" ? (
                                                <SearchableSelect
                                                    options={formattedCategories}
                                                    value={String(data.action_target || "")}
                                                    onChange={(val) => setData("action_target", String(val || ""))}
                                                    placeholder="Select Target Category..."
                                                />
                                            ) : data.action_type === "product" ? (
                                                <SearchableSelect
                                                    options={formattedProducts}
                                                    value={String(data.action_target || "")}
                                                    onChange={(val) => setData("action_target", String(val || ""))}
                                                    placeholder="Select Target Product..."
                                                />
                                            ) : (
                                                <input
                                                    type="text"
                                                    className="form-control"
                                                    disabled={data.action_type === "none"}
                                                    value={data.action_target}
                                                    onChange={(e) => setData("action_target", e.target.value)}
                                                    placeholder={
                                                        data.action_type === "url"
                                                            ? "https://buildeck.in/offers"
                                                            : "No target needed"
                                                    }
                                                />
                                            )}
                                        </div>

                                        {/* Highlights (for mid_banner) */}
                                        <div className="col-12">
                                            <label className="form-label fw-semibold">
                                                Highlights (Optional pills, e.g. for Mid-Page Banner)
                                            </label>
                                            <div className="input-group mb-2">
                                                <input
                                                    type="text"
                                                    className="form-control"
                                                    value={highlightInput}
                                                    onChange={(e) => setHighlightInput(e.target.value)}
                                                    onKeyDown={(e) => {
                                                        if (e.key === "Enter") {
                                                            e.preventDefault();
                                                            handleAddHighlight();
                                                        }
                                                    }}
                                                    placeholder="e.g. Trusted Quality"
                                                />
                                                <button
                                                    type="button"
                                                    className="btn btn-outline-secondary"
                                                    onClick={handleAddHighlight}
                                                >
                                                    Add
                                                </button>
                                            </div>
                                            {data.highlights.length > 0 && (
                                                <div className="d-flex flex-wrap gap-2">
                                                    {data.highlights.map((item, idx) => (
                                                        <span
                                                            key={idx}
                                                            className="badge bg-primary-subtle text-primary d-inline-flex align-items-center gap-1 py-2 px-2"
                                                        >
                                                            {item}
                                                            <button
                                                                type="button"
                                                                className="btn-close btn-close-sm ms-1"
                                                                style={{ fontSize: "0.6rem" }}
                                                                onClick={() => handleRemoveHighlight(idx)}
                                                            ></button>
                                                        </span>
                                                    ))}
                                                </div>
                                            )}
                                        </div>
                                    </div>
                                </div>
                                <div className="modal-footer">
                                    <button type="button" className="btn btn-light" onClick={() => setShowModal(false)}>
                                        Cancel
                                    </button>
                                    <button type="submit" className="btn btn-primary" disabled={processing}>
                                        <i className="ri-save-line me-1"></i>
                                        {editingBanner ? "Update Banner" : "Save Banner"}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
