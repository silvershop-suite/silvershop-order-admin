<%-- Order actions (right rail) — STATIC (Phase 1): the v4 one-section actions card — a primary status
     advance + grouped document / customer / payment / status rows. Phase 2 wires these to the cms-actions
     handlers (the guided status transitions currently live in the stock action bar) + the module services. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-list-checks ss-panel__icon"></i>
        <h2 class="ss-panel__title">Order actions</h2>
    </div>
</div>
<div class="ss-panel__body ss-panel__body--flush">
    <div class="oa-primary">
        <button class="btn btn-primary oa-primary__btn" type="button"><i class="ss-icon ss-icon-cog"></i>Mark as processing</button>
        <div class="oa-primary__note"><i class="ss-icon ss-icon-mail"></i> emails customer</div>
    </div>

    <div class="oa-actions__group">Documents</div>
    <a class="oa-action" href="#"><i class="ss-icon ss-icon-file-text"></i><span class="oa-action__main"><span class="oa-action__title">Create &amp; print invoice</span><span class="oa-action__sub">creates the invoice and opens the PDF</span></span></a>
    <a class="oa-action" href="#"><i class="ss-icon ss-icon-truck"></i><span class="oa-action__main"><span class="oa-action__title">Create shipping label</span><span class="oa-action__sub">PostNL &middot; generates the tracking code</span></span></a>
    <a class="oa-action" href="#"><i class="ss-icon ss-icon-clipboard-list"></i><span class="oa-action__main"><span class="oa-action__title">Print packing slip</span><span class="oa-action__sub">marks the order as printed</span></span></a>

    <div class="oa-actions__group">Customer</div>
    <a class="oa-action" href="#"><i class="ss-icon ss-icon-mail"></i><span class="oa-action__main"><span class="oa-action__title">Send email <i class="ss-icon ss-icon-chevron-down"></i></span><span class="oa-action__sub">resend confirmation &middot; invoice &middot; custom message</span></span></a>

    <div class="oa-actions__group">Payment</div>
    <a class="oa-action" href="#"><i class="ss-icon ss-icon-rotate-ccw"></i><span class="oa-action__main"><span class="oa-action__title">Refund…</span><span class="oa-action__sub">iDEAL supports online refunds &middot; creates a credit memo</span></span></a>

    <div class="oa-actions__group">Status</div>
    <div class="oa-action oa-action--field">
        <i class="ss-icon ss-icon-sliders-horizontal"></i>
        <span class="oa-action__main">
            <span class="oa-action__title">Set status manually</span>
            <span class="oa-action__sub">the raw field &middot; saved with Save &middot; sends no email</span>
            <select class="form-select form-select-sm" aria-label="Status">
                <option>Unpaid</option>
                <option selected>Paid</option>
                <option>Processing</option>
                <option>Sent</option>
                <option>Complete</option>
                <option>Admin cancelled</option>
                <option>Member cancelled</option>
            </select>
        </span>
    </div>
    <div class="oa-actions__divider"></div>
    <a class="oa-action oa-action--danger" href="#"><i class="ss-icon ss-icon-ban"></i><span class="oa-action__main"><span class="oa-action__title">Cancel order…</span><span class="oa-action__sub">sets “Admin cancelled” &middot; asks for confirmation &middot; emails the customer</span></span></a>
</div>
