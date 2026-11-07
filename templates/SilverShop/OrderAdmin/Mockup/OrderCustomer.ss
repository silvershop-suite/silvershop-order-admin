<%-- Customer (right rail) — STATIC (Phase 1): the v4 customer card (identity, email/phone, the "Customer
     details" foldout). Phase 2 drives it from the order's Member / email / phone + the member stats helpers. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-user ss-panel__icon"></i>
        <h2 class="ss-panel__title">Customer</h2>
    </div>
    <div class="ss-panel__actions">
        <a class="btn btn-sm btn-outline-secondary" href="#"><i class="ss-icon ss-icon-external-link"></i>Open member</a>
    </div>
</div>
<div class="ss-panel__body">
    <div class="oa-person">
        <div class="oa-avatar">EJ</div>
        <div class="who">
            <div class="name">Emma Johnson <span class="badge ss-badge ss-badge--neutral">Member #214</span><span class="badge ss-badge ss-badge--info">Returning</span></div>
            <div class="line"><i class="ss-icon ss-icon-mail"></i><a href="mailto:emma.johnson@example.nl">emma.johnson@example.nl</a></div>
            <div class="line"><i class="ss-icon ss-icon-phone"></i><a href="tel:+31623456789">+31 6 2345 6789</a></div>
        </div>
    </div>
    <details class="oa-details">
        <summary>Customer details <i class="ss-icon ss-icon-chevron-down"></i></summary>
        <div class="oa-stats">
            <div><div class="oa-fact__lbl">Orders</div><div class="oa-fact__val">6 <a href="#" class="oa-fact__sub">(view all)</a></div></div>
            <div><div class="oa-fact__lbl">Lifetime</div><div class="oa-fact__val">€1.284,50</div></div>
            <div><div class="oa-fact__lbl">Customer since</div><div class="oa-fact__val">Mar 2024</div></div>
            <div><div class="oa-fact__lbl">Locale</div><div class="oa-fact__val">nl_NL</div></div>
        </div>
    </details>
</div>
