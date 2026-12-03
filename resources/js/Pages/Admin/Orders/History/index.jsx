import AdminLayout from "@/Layouts/AdminLayout";
import { Head, Link, router } from "@inertiajs/react";
import { useEffect, useRef, useState } from "react";

export default function OrderHistoryIndex({
    orders = { data: [], links: [] },
    summary = { total_orders: 0, paid_orders: 0, total_revenue: 0 },
    filters = {},
}) {
    const [search, setSearch] = useState(filters.search || "");
    const [fromDate, setFromDate] = useState(filters.from_date || "");
    const [toDate, setToDate] = useState(filters.to_date || "");
    const [paymentStatus, setPaymentStatus] = useState(filters.payment_status || "");
    const [selectedOrder, setSelectedOrder] = useState(null);

    const isInitialMount = useRef(true);

    const applyFilters = (nextFilters) => {
        const params = {};
        if (nextFilters.search) params.search = nextFilters.search;
        if (nextFilters.from_date) params.from_date = nextFilters.from_date;
        if (nextFilters.to_date) params.to_date = nextFilters.to_date;
        if (nextFilters.payment_status) params.payment_status = nextFilters.payment_status;

        router.get(route("admin.orders.history"), params, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    useEffect(() => {
        if (isInitialMount.current) {
            isInitialMount.current = false;
            return;
        }

        const timer = setTimeout(() => {
            applyFilters({
                search,
                from_date: fromDate,
                to_date: toDate,
                payment_status: paymentStatus,
            });
        }, 300);

        return () => clearTimeout(timer);
    }, [search, fromDate, toDate, paymentStatus]);

    const handleReset = () => {
        setSearch("");
        setFromDate("");
        setToDate("");
        setPaymentStatus("");
    };

    const hasActiveFilters = Boolean(search || fromDate || toDate || paymentStatus);

    const formatCurrency = (amount) => {
        return `₹${Number(amount || 0).toLocaleString("en-IN", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        })}`;
    };

    const formatDateTime = (value) => {
        if (!value) return "-";
        const date = new Date(value);
        if (Number.isNaN(date.getTime())) return value;
        return date.toLocaleString("en-IN", {
            day: "2-digit",
            month: "short",
            year: "numeric",
            hour: "2-digit",
            minute: "2-digit",
        });
    };

    const getPaymentBadgeClass = (status) => {
        switch ((status || "").toLowerCase()) {
            case "paid":
                return "bg-success-subtle text-success border border-success-subtle";
            case "failed":
                return "bg-danger-subtle text-danger border border-danger-subtle";
            default:
                return "bg-warning-subtle text-warning border border-warning-subtle";
        }
    };

    const getOrderStatusBadgeClass = (status) => {
        switch ((status || "").toLowerCase()) {
            case "delivered":
            case "completed":
                return "bg-success text-white";
            case "cancelled":
                return "bg-danger text-white";
            case "confirmed":
            case "processing":
            case "shipped":
                return "bg-info text-white";
            default:
                return "bg-secondary text-white";
        }
    };

    return (
        <AdminLayout
            title="Order History"
            breadcrumbs={["Admin", "Order History"]}
        >
            <Head title="Order History - BuilDeck Admin" />

            {/* Summary Cards */}
            <div className="row g-3 mb-3">
                <div className="col-md-4">
                    <div className="card shadow-sm border-0 mb-0">
                        <div className="card-body d-flex align-items-center justify-content-between">
                            <div>
                                <div className="text-muted fs-12 text-uppercase fw-semibold">Matching Orders</div>
                                <h4 className="mb-0 mt-1 fw-bold">{summary.total_orders}</h4>
                            </div>
                            <div className="avatar-sm rounded bg-primary-subtle text-primary d-flex align-items-center justify-content-center" style={{ width: "44px", height: "44px" }}>
                                <i className="ri-shopping-bag-3-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div className="col-md-4">
                    <div className="card shadow-sm border-0 mb-0">
                        <div className="card-body d-flex align-items-center justify-content-between">
                            <div>
                                <div className="text-muted fs-12 text-uppercase fw-semibold">Paid Orders</div>
                                <h4 className="mb-0 mt-1 fw-bold text-success">{summary.paid_orders}</h4>
                            </div>
                            <div className="avatar-sm rounded bg-success-subtle text-success d-flex align-items-center justify-content-center" style={{ width: "44px", height: "44px" }}>
                                <i className="ri-checkbox-circle-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
                <div className="col-md-4">
                    <div className="card shadow-sm border-0 mb-0">
                        <div className="card-body d-flex align-items-center justify-content-between">
                            <div>
                                <div className="text-muted fs-12 text-uppercase fw-semibold">Paid Revenue</div>
                                <h4 className="mb-0 mt-1 fw-bold text-primary">{formatCurrency(summary.total_revenue)}</h4>
                            </div>
                            <div className="avatar-sm rounded bg-info-subtle text-info d-flex align-items-center justify-content-center" style={{ width: "44px", height: "44px" }}>
                                <i className="ri-money-rupee-circle-line fs-20"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Search & Date Filter Card */}
            <div className="card shadow-sm border-0">
                <div className="card-header bg-transparent py-3 border-bottom">
                    <div className="row g-2 align-items-end">
                        <div className="col-lg-4 col-md-6">
                            <label className="form-label fs-12 text-muted mb-1">Search Orders</label>
                            <div className="input-group">
                                <span className="input-group-text">
                                    <i className="ri-search-line"></i>
                                </span>
                                <input
                                    type="text"
                                    className="form-control"
                                    placeholder="Order #, customer, mobile, product, vendor..."
                                    value={search}
                                    onChange={(e) => setSearch(e.target.value)}
                                />
                                {search && (
                                    <button
                                        type="button"
                                        className="btn btn-outline-secondary"
                                        onClick={() => setSearch("")}
                                        title="Clear search"
                                    >
                                        <i className="ri-close-line"></i>
                                    </button>
                                )}
                            </div>
                        </div>

                        <div className="col-lg-2 col-md-3 col-6">
                            <label className="form-label fs-12 text-muted mb-1">From Date</label>
                            <input
                                type="date"
                                className="form-control"
                                value={fromDate}
                                max={toDate || undefined}
                                onChange={(e) => setFromDate(e.target.value)}
                            />
                        </div>

                        <div className="col-lg-2 col-md-3 col-6">
                            <label className="form-label fs-12 text-muted mb-1">To Date</label>
                            <input
                                type="date"
                                className="form-control"
                                value={toDate}
                                min={fromDate || undefined}
                                onChange={(e) => setToDate(e.target.value)}
                            />
                        </div>

                        <div className="col-lg-2 col-md-4 col-6">
                            <label className="form-label fs-12 text-muted mb-1">Payment Status</label>
                            <select
                                className="form-select"
                                value={paymentStatus}
                                onChange={(e) => setPaymentStatus(e.target.value)}
                            >
                                <option value="">All Payments</option>
                                <option value="paid">Paid</option>
                                <option value="pending">Pending</option>
                                <option value="failed">Failed</option>
                            </select>
                        </div>

                        <div className="col-lg-2 col-md-4 col-6">
                            <button
                                type="button"
                                className="btn btn-outline-secondary w-100"
                                onClick={handleReset}
                                disabled={!hasActiveFilters}
                            >
                                <i className="ri-refresh-line me-1"></i> Reset
                            </button>
                        </div>
                    </div>
                </div>

                {/* Orders Table */}
                <div className="card-body p-0">
                    <div className="table-responsive">
                        <table className="table table-hover align-middle mb-0">
                            <thead className="table-light">
                                <tr>
                                    <th>Order # & Date</th>
                                    <th>Customer</th>
                                    <th>Items</th>
                                    <th>Amount</th>
                                    <th>Payment</th>
                                    <th>Order Status</th>
                                    <th className="text-end">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                {!orders?.data || orders.data.length === 0 ? (
                                    <tr>
                                        <td colSpan="7" className="text-center py-5 text-muted">
                                            <i className="ri-file-list-3-line fs-32 d-block mb-2"></i>
                                            No orders found matching your filters.
                                        </td>
                                    </tr>
                                ) : (
                                    orders.data.map((order) => (
                                        <tr key={order.id}>
                                            <td>
                                                <div className="fw-semibold text-primary font-monospace">
                                                    {order.order_number}
                                                </div>
                                                <div className="text-muted fs-12">
                                                    {formatDateTime(order.created_at)}
                                                </div>
                                            </td>
                                            <td>
                                                <div className="fw-medium text-dark">
                                                    {order.user?.name || "Guest / Deleted User"}
                                                </div>
                                                <div className="text-muted fs-12">
                                                    {order.delivery_mobile || order.user?.mobile || order.user?.email || "-"}
                                                </div>
                                            </td>
                                            <td>
                                                <span className="badge bg-light text-dark border">
                                                    {order.items_count ?? order.items?.length ?? 0} item(s)
                                                </span>
                                                {order.items && order.items.length > 0 && (
                                                    <div className="text-muted fs-12 mt-1 text-truncate" style={{ maxWidth: "220px" }}>
                                                        {order.items.map((item) => item.product?.name).filter(Boolean).join(", ")}
                                                    </div>
                                                )}
                                            </td>
                                            <td>
                                                <div className="fw-semibold text-dark">
                                                    {formatCurrency(order.grand_total)}
                                                </div>
                                                <div className="text-muted fs-11">
                                                    Subtotal: {formatCurrency(order.items_subtotal)}
                                                </div>
                                            </td>
                                            <td>
                                                <span className={`badge text-uppercase ${getPaymentBadgeClass(order.payment_status)}`}>
                                                    {order.payment_status || "pending"}
                                                </span>
                                                {order.paid_at && (
                                                    <div className="text-muted fs-11 mt-1">
                                                        {formatDateTime(order.paid_at)}
                                                    </div>
                                                )}
                                            </td>
                                            <td>
                                                <span className={`badge text-uppercase ${getOrderStatusBadgeClass(order.order_status)}`}>
                                                    {order.order_status || "pending"}
                                                </span>
                                            </td>
                                            <td className="text-end">
                                                <button
                                                    type="button"
                                                    className="btn btn-sm btn-outline-primary"
                                                    onClick={() => setSelectedOrder(order)}
                                                >
                                                    <i className="ri-eye-line me-1"></i> View
                                                </button>
                                            </td>
                                        </tr>
                                    ))
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>

                {/* Pagination */}
                {orders?.links && orders.links.length > 3 && (
                    <div className="card-footer bg-transparent d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div className="text-muted fs-13">
                            Showing {orders.from || 0} to {orders.to || 0} of {orders.total || 0} orders
                        </div>
                        <nav>
                            <ul className="pagination pagination-sm mb-0">
                                {orders.links.map((link, idx) => (
                                    <li
                                        key={idx}
                                        className={`page-item ${link.active ? "active" : ""} ${!link.url ? "disabled" : ""}`}
                                    >
                                        {link.url ? (
                                            <Link
                                                href={link.url}
                                                className="page-link"
                                                preserveState
                                                preserveScroll
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        ) : (
                                            <span
                                                className="page-link"
                                                dangerouslySetInnerHTML={{ __html: link.label }}
                                            />
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </nav>
                    </div>
                )}
            </div>

            {/* Order Details Modal */}
            {selectedOrder && (
                <div
                    className="modal fade show d-block"
                    tabIndex="-1"
                    style={{ backgroundColor: "rgba(0,0,0,0.5)" }}
                    onClick={() => setSelectedOrder(null)}
                >
                    <div
                        className="modal-dialog modal-lg modal-dialog-scrollable"
                        onClick={(e) => e.stopPropagation()}
                    >
                        <div className="modal-content">
                            <div className="modal-header">
                                <div>
                                    <h5 className="modal-title fw-bold mb-0">
                                        Order {selectedOrder.order_number}
                                    </h5>
                                    <small className="text-muted">
                                        Placed on {formatDateTime(selectedOrder.created_at)}
                                    </small>
                                </div>
                                <button
                                    type="button"
                                    className="btn-close"
                                    onClick={() => setSelectedOrder(null)}
                                ></button>
                            </div>
                            <div className="modal-body">
                                <div className="row g-3 mb-3">
                                    <div className="col-md-6">
                                        <div className="p-3 rounded border bg-light h-100">
                                            <div className="fw-semibold mb-1">Customer & Delivery</div>
                                            <div className="fs-13">
                                                <div><strong>Name:</strong> {selectedOrder.user?.name || "-"}</div>
                                                <div><strong>Mobile:</strong> {selectedOrder.delivery_mobile || selectedOrder.user?.mobile || "-"}</div>
                                                {selectedOrder.delivery_alternate_mobile && (
                                                    <div><strong>Alt Mobile:</strong> {selectedOrder.delivery_alternate_mobile}</div>
                                                )}
                                                <div><strong>Address:</strong> {selectedOrder.delivery_address || "-"}</div>
                                                {selectedOrder.delivery_lat && selectedOrder.delivery_long && (
                                                    <div className="mt-2 d-flex flex-wrap gap-2">
                                                        <a
                                                            href={`https://www.google.com/maps?q=${selectedOrder.delivery_lat},${selectedOrder.delivery_long}`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="btn btn-sm btn-outline-primary"
                                                        >
                                                            <i className="ri-map-pin-line me-1"></i> Open Map
                                                        </a>
                                                        <a
                                                            href={`https://wa.me/?text=${encodeURIComponent(
                                                                [
                                                                    `Order: ${selectedOrder.order_number}`,
                                                                    `Customer: ${selectedOrder.user?.name || "Customer"}`,
                                                                    `Mobile: ${selectedOrder.delivery_mobile || selectedOrder.user?.mobile || "-"}`,
                                                                    `Address: ${selectedOrder.delivery_address || "-"}`,
                                                                    `Location: https://www.google.com/maps?q=${selectedOrder.delivery_lat},${selectedOrder.delivery_long}`,
                                                                ].join("\n")
                                                            )}`}
                                                            target="_blank"
                                                            rel="noreferrer"
                                                            className="btn btn-sm btn-success"
                                                        >
                                                            <i className="ri-whatsapp-line me-1"></i> Share on WhatsApp
                                                        </a>
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                    <div className="col-md-6">
                                        <div className="p-3 rounded border bg-light h-100">
                                            <div className="fw-semibold mb-1">Payment Summary</div>
                                            <div className="fs-13">
                                                <div className="d-flex justify-content-between">
                                                    <span>Items Subtotal:</span>
                                                    <span>{formatCurrency(selectedOrder.items_subtotal)}</span>
                                                </div>
                                                <div className="d-flex justify-content-between">
                                                    <span>Delivery Charge:</span>
                                                    <span>{formatCurrency(selectedOrder.delivery_charge_total)}</span>
                                                </div>
                                                <div className="d-flex justify-content-between">
                                                    <span>Platform Fee:</span>
                                                    <span>
                                                        {selectedOrder.is_platform_fee_waived
                                                            ? "Waived"
                                                            : formatCurrency(selectedOrder.payable_platform_fee)}
                                                    </span>
                                                </div>
                                                <hr className="my-2" />
                                                <div className="d-flex justify-content-between fw-bold">
                                                    <span>Grand Total:</span>
                                                    <span className="text-primary">{formatCurrency(selectedOrder.grand_total)}</span>
                                                </div>
                                                {selectedOrder.latest_payment_transaction?.cf_order_id && (
                                                    <div className="text-muted fs-12 mt-2">
                                                        Ref: {selectedOrder.latest_payment_transaction.cf_order_id}
                                                    </div>
                                                )}
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <h6 className="fw-semibold mb-2">Order Items</h6>
                                <div className="table-responsive">
                                    <table className="table table-sm table-bordered align-middle mb-0">
                                        <thead className="table-light">
                                            <tr>
                                                <th>Product</th>
                                                <th>Vendor</th>
                                                <th>Vendor Status</th>
                                                <th>Qty</th>
                                                <th className="text-end">Unit Price</th>
                                                <th className="text-end">Total</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {(selectedOrder.items || []).map((item) => (
                                                <tr key={item.id}>
                                                    <td>
                                                        <div className="fw-medium">{item.product?.name || "-"}</div>
                                                        {item.variant_label && (
                                                            <small className="text-muted">{item.variant_label}</small>
                                                        )}
                                                    </td>
                                                    <td>{item.vendor?.vendor_name || "-"}</td>
                                                    <td>
                                                        <span
                                                            className={`badge text-uppercase ${
                                                                item.vendor_status === "accepted"
                                                                    ? "bg-success-subtle text-success"
                                                                    : item.vendor_status === "rejected"
                                                                      ? "bg-danger-subtle text-danger"
                                                                      : "bg-warning-subtle text-warning"
                                                            }`}
                                                        >
                                                            {(item.vendor_status || "pending_review").replace("_", " ")}
                                                        </span>
                                                    </td>
                                                    <td>
                                                        {item.quantity} {item.uom?.symbol || ""}
                                                    </td>
                                                    <td className="text-end">{formatCurrency(item.unit_price)}</td>
                                                    <td className="text-end fw-semibold">{formatCurrency(item.total_price)}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                            <div className="modal-footer">
                                <button
                                    type="button"
                                    className="btn btn-secondary"
                                    onClick={() => setSelectedOrder(null)}
                                >
                                    Close
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}
        </AdminLayout>
    );
}
