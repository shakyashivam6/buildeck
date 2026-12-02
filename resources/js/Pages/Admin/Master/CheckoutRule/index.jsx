import AdminLayout from "@/Layouts/AdminLayout";
import { Head, useForm, usePage } from "@inertiajs/react";

export default function CheckoutRuleIndex({ checkoutRule }) {
    const { flash } = usePage().props;

    const { data, setData, post, processing, errors } = useForm({
        platform_fee: checkoutRule?.platform_fee ?? 0,
        is_platform_fee_waived: checkoutRule?.is_platform_fee_waived ?? true,
        waive_off_label: checkoutRule?.waive_off_label ?? "Waived Off",
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route("admin.master.checkout-rules.update"));
    };

    const configuredFee = Number(data.platform_fee || 0);
    const sampleSubtotal = 1000;
    const payablePlatformFee = data.is_platform_fee_waived ? 0 : configuredFee;
    const sampleGrandTotal = sampleSubtotal + payablePlatformFee;

    return (
        <AdminLayout
            title="Checkout Rule"
            breadcrumbs={["Admin", "Master", "Checkout Rule"]}
        >
            <Head title="Checkout Rule - BuilDeck Admin" />

            {flash?.success && (
                <div className="alert alert-success alert-dismissible fade show" role="alert">
                    <i className="ri-checkbox-circle-line me-2"></i>
                    {flash.success}
                </div>
            )}

            <div className="row g-4">
                <div className="col-lg-7">
                    <div className="card shadow-sm border-0">
                        <div className="card-header bg-transparent py-3 border-bottom">
                            <h5 className="card-title mb-0 fw-semibold">
                                <i className="ri-bill-line me-2 text-primary"></i>
                                Platform Fee &amp; Waive Off Rule
                            </h5>
                            <small className="text-muted">
                                Control the platform fee displayed during mobile application checkout
                            </small>
                        </div>

                        <form onSubmit={handleSubmit}>
                            <div className="card-body">
                                <div className="mb-3">
                                    <label htmlFor="platform_fee" className="form-label fw-medium">
                                        Platform Fee (₹) <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        id="platform_fee"
                                        type="number"
                                        step="0.01"
                                        min="0"
                                        className={`form-control ${errors.platform_fee ? "is-invalid" : ""}`}
                                        value={data.platform_fee}
                                        onChange={(e) => setData("platform_fee", e.target.value)}
                                        placeholder="e.g. 25.00"
                                    />
                                    {errors.platform_fee && (
                                        <div className="invalid-feedback">{errors.platform_fee}</div>
                                    )}
                                    <div className="form-text">
                                        Base platform fee shown in checkout payment details.
                                    </div>
                                </div>

                                <div className="mb-3 p-3 rounded border bg-light">
                                    <div className="form-check form-switch d-flex align-items-center justify-content-between ps-0">
                                        <div>
                                            <label
                                                className="form-check-label fw-semibold d-block"
                                                htmlFor="is_platform_fee_waived"
                                            >
                                                Waive Off Platform Fee
                                            </label>
                                            <small className="text-muted">
                                                When enabled, platform fee is shown as waived off (₹0.00 payable).
                                            </small>
                                        </div>
                                        <input
                                            className="form-check-input ms-3 fs-4"
                                            type="checkbox"
                                            role="switch"
                                            id="is_platform_fee_waived"
                                            checked={!!data.is_platform_fee_waived}
                                            onChange={(e) => setData("is_platform_fee_waived", e.target.checked)}
                                        />
                                    </div>
                                    {errors.is_platform_fee_waived && (
                                        <div className="text-danger small mt-1">
                                            {errors.is_platform_fee_waived}
                                        </div>
                                    )}
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="waive_off_label" className="form-label fw-medium">
                                        Waive Off Badge Label
                                    </label>
                                    <input
                                        id="waive_off_label"
                                        type="text"
                                        maxLength={100}
                                        className={`form-control ${errors.waive_off_label ? "is-invalid" : ""}`}
                                        value={data.waive_off_label}
                                        onChange={(e) => setData("waive_off_label", e.target.value)}
                                        placeholder="Waived Off"
                                    />
                                    {errors.waive_off_label && (
                                        <div className="invalid-feedback">{errors.waive_off_label}</div>
                                    )}
                                </div>
                            </div>

                            <div className="card-footer bg-transparent border-top d-flex justify-content-between align-items-center py-3">
                                <small className="text-muted">
                                    {checkoutRule?.updated_at
                                        ? `Last updated: ${checkoutRule.updated_at}${
                                              checkoutRule.updated_by_name
                                                  ? ` by ${checkoutRule.updated_by_name}`
                                                  : ""
                                          }`
                                        : "Using default configuration"}
                                </small>
                                <button type="submit" className="btn btn-primary" disabled={processing}>
                                    <i className="ri-save-line me-1"></i>
                                    {processing ? "Saving..." : "Save Checkout Rule"}
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <div className="col-lg-5">
                    <div className="card shadow-sm border-0">
                        <div className="card-header bg-transparent py-3 border-bottom">
                            <h5 className="card-title mb-0 fw-semibold">
                                <i className="ri-smartphone-line me-2 text-info"></i>
                                Mobile Checkout Preview
                            </h5>
                            <small className="text-muted">
                                Example payment summary for a ₹{sampleSubtotal.toFixed(2)} cart
                            </small>
                        </div>
                        <div className="card-body">
                            <div className="d-flex justify-content-between mb-2">
                                <span className="text-muted">Items Subtotal</span>
                                <span className="fw-medium">₹{sampleSubtotal.toFixed(2)}</span>
                            </div>

                            <div className="d-flex justify-content-between align-items-center mb-3">
                                <span className="text-muted">
                                    Platform Fee
                                    {data.is_platform_fee_waived && (
                                        <span className="badge bg-success-subtle text-success ms-2">
                                            {data.waive_off_label || "Waived Off"}
                                        </span>
                                    )}
                                </span>
                                <span>
                                    {data.is_platform_fee_waived ? (
                                        <>
                                            {configuredFee > 0 && (
                                                <del className="text-muted me-2">
                                                    ₹{configuredFee.toFixed(2)}
                                                </del>
                                            )}
                                            <span className="fw-semibold text-success">₹0.00</span>
                                        </>
                                    ) : (
                                        <span className="fw-medium">₹{configuredFee.toFixed(2)}</span>
                                    )}
                                </span>
                            </div>

                            <hr />

                            <div className="d-flex justify-content-between align-items-center">
                                <span className="fw-bold fs-6">Grand Total</span>
                                <span className="fw-bold fs-5 text-primary">
                                    ₹{sampleGrandTotal.toFixed(2)}
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
