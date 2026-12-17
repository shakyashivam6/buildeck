import AdminLayout from "@/Layouts/AdminLayout";
import { Head, useForm, usePage } from "@inertiajs/react";

export default function SupportSettingIndex({ supportSetting }) {
    const { flash } = usePage().props;

    const { data, setData, post, processing, errors } = useForm({
        title: supportSetting?.title ?? "Need Help?",
        subtitle: supportSetting?.subtitle ?? "Our support team is here to help you",
        phone: supportSetting?.phone ?? "+91XXXXXXXXXX",
        whatsapp: supportSetting?.whatsapp ?? "+91XXXXXXXXXX",
        email: supportSetting?.email ?? "support@buildeck.in",
    });

    const handleSubmit = (e) => {
        e.preventDefault();
        post(route("admin.master.support-settings.update"));
    };

    return (
        <AdminLayout
            title="Support Contact Settings"
            breadcrumbs={["Admin", "Master", "Support Contact"]}
        >
            <Head title="Support Contact Settings - BuilDeck Admin" />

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
                                <i className="ri-customer-service-2-line me-2 text-primary"></i>
                                Customer Support Contact Details
                            </h5>
                            <small className="text-muted">
                                Configure the &ldquo;Need Help?&rdquo; contact details shown on the customer app homescreen
                            </small>
                        </div>

                        <form onSubmit={handleSubmit}>
                            <div className="card-body">
                                <div className="mb-3">
                                    <label htmlFor="support_title" className="form-label fw-medium">
                                        Card Title <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        id="support_title"
                                        type="text"
                                        maxLength={150}
                                        className={`form-control ${errors.title ? "is-invalid" : ""}`}
                                        value={data.title}
                                        onChange={(e) => setData("title", e.target.value)}
                                        placeholder="Need Help?"
                                        required
                                    />
                                    {errors.title && <div className="invalid-feedback">{errors.title}</div>}
                                </div>

                                <div className="mb-3">
                                    <label htmlFor="support_subtitle" className="form-label fw-medium">
                                        Subtitle <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        id="support_subtitle"
                                        type="text"
                                        maxLength={255}
                                        className={`form-control ${errors.subtitle ? "is-invalid" : ""}`}
                                        value={data.subtitle}
                                        onChange={(e) => setData("subtitle", e.target.value)}
                                        placeholder="Our support team is here to help you"
                                        required
                                    />
                                    {errors.subtitle && <div className="invalid-feedback">{errors.subtitle}</div>}
                                </div>

                                <div className="row g-3">
                                    <div className="col-md-6">
                                        <label htmlFor="support_phone" className="form-label fw-medium">
                                            Phone Number <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            id="support_phone"
                                            type="text"
                                            maxLength={30}
                                            className={`form-control ${errors.phone ? "is-invalid" : ""}`}
                                            value={data.phone}
                                            onChange={(e) => setData("phone", e.target.value)}
                                            placeholder="+919876543210"
                                            required
                                        />
                                        {errors.phone && <div className="invalid-feedback">{errors.phone}</div>}
                                    </div>

                                    <div className="col-md-6">
                                        <label htmlFor="support_whatsapp" className="form-label fw-medium">
                                            WhatsApp Number <span className="text-danger">*</span>
                                        </label>
                                        <input
                                            id="support_whatsapp"
                                            type="text"
                                            maxLength={30}
                                            className={`form-control ${errors.whatsapp ? "is-invalid" : ""}`}
                                            value={data.whatsapp}
                                            onChange={(e) => setData("whatsapp", e.target.value)}
                                            placeholder="+919876543210"
                                            required
                                        />
                                        {errors.whatsapp && <div className="invalid-feedback">{errors.whatsapp}</div>}
                                    </div>
                                </div>

                                <div className="mt-3">
                                    <label htmlFor="support_email" className="form-label fw-medium">
                                        Support Email <span className="text-danger">*</span>
                                    </label>
                                    <input
                                        id="support_email"
                                        type="email"
                                        maxLength={150}
                                        className={`form-control ${errors.email ? "is-invalid" : ""}`}
                                        value={data.email}
                                        onChange={(e) => setData("email", e.target.value)}
                                        placeholder="support@buildeck.in"
                                        required
                                    />
                                    {errors.email && <div className="invalid-feedback">{errors.email}</div>}
                                </div>
                            </div>

                            <div className="card-footer bg-transparent border-top d-flex justify-content-between align-items-center py-3">
                                <small className="text-muted">
                                    {supportSetting?.updated_at
                                        ? `Last updated: ${supportSetting.updated_at}${
                                              supportSetting.updated_by_name
                                                  ? ` by ${supportSetting.updated_by_name}`
                                                  : ""
                                          }`
                                        : "Using default configuration"}
                                </small>
                                <button type="submit" className="btn btn-primary" disabled={processing}>
                                    <i className="ri-save-line me-1"></i>
                                    {processing ? "Saving..." : "Save Support Settings"}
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
                                Mobile Homescreen Card Preview
                            </h5>
                            <small className="text-muted">
                                Live preview of the &ldquo;Need Help?&rdquo; section returned by <code>/api/customer/config</code>
                            </small>
                        </div>
                        <div className="card-body">
                            <div className="p-3 rounded border bg-body-tertiary">
                                <div className="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 className="fw-bold mb-1">{data.title || "Need Help?"}</h6>
                                        <p className="text-muted small mb-0">
                                            {data.subtitle || "Our support team is here to help you"}
                                        </p>
                                    </div>
                                    <span className="badge bg-primary-subtle text-primary">
                                        Contact Us &rarr;
                                    </span>
                                </div>
                                <hr className="my-2" />
                                <div className="d-flex flex-column gap-1 small">
                                    <div>
                                        <i className="ri-phone-line me-2 text-primary"></i>
                                        <strong>Phone:</strong> {data.phone}
                                    </div>
                                    <div>
                                        <i className="ri-whatsapp-line me-2 text-success"></i>
                                        <strong>WhatsApp:</strong> {data.whatsapp}
                                    </div>
                                    <div>
                                        <i className="ri-mail-line me-2 text-info"></i>
                                        <strong>Email:</strong> {data.email}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </AdminLayout>
    );
}
