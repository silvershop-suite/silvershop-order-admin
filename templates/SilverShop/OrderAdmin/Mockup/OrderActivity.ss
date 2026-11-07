<%-- Activity (left rail, under Fulfilment) — STATIC (Phase 1): the v4 composer + event feed (default
     state). Phase 2 wires the OrderTimelineProvider feed + the private/customer Add-note box to OrderStatusLog
     (core log_status stays off). --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-history ss-panel__icon"></i>
        <h2 class="ss-panel__title">Activity</h2>
        <span class="ss-panel__count">5 events</span>
    </div>
    <div class="ss-panel__actions">
        <a class="btn btn-sm btn-outline-secondary" href="#Root_Timeline">Full timeline<i class="ss-icon ss-icon-arrow-right"></i></a>
    </div>
</div>
<div class="ss-panel__body">
    <div class="oa-compose">
        <textarea class="form-control" placeholder="Add a note to this order…"></textarea>
        <div class="oa-compose__row">
            <span class="oa-seg" role="radiogroup" aria-label="Note visibility">
                <input type="radio" name="oa-vis" id="oa-vis-private" checked><label for="oa-vis-private"><i class="ss-icon ss-icon-lock"></i>Private</label>
                <input type="radio" name="oa-vis" id="oa-vis-customer"><label for="oa-vis-customer"><i class="ss-icon ss-icon-eye"></i>Visible to customer</label>
            </span>
            <label class="oa-check"><input type="checkbox" disabled> Email customer</label>
            <button class="btn btn-sm btn-primary" type="button"><i class="ss-icon ss-icon-plus"></i>Add note</button>
        </div>
    </div>
    <ul class="oa-events">
        <li class="oa-event oa-event--pinned">
            <span class="oa-event__icon oa-event__icon--neutral"><i class="ss-icon ss-icon-lock"></i></span>
            <div class="oa-event__main">
                <div class="oa-event__title">Private note</div>
                <div class="oa-event__body">Klant vraagt om levering ná 17 okt (vakantie). Niet eerder verzenden.</div>
                <div class="oa-event__meta">13 Oct 2026, 09:12 &middot; Remy V.</div>
            </div>
            <span class="badge ss-badge ss-badge--neutral">note</span>
            <button type="button" class="oa-event__pin oa-event__pin--active" title="Pinned to top — click to unpin"><i class="ss-icon ss-icon-pin"></i></button>
        </li>
        <li class="oa-event">
            <span class="oa-event__icon oa-event__icon--info"><i class="ss-icon ss-icon-mail"></i></span>
            <div class="oa-event__main">
                <div class="oa-event__title">Email sent: “Orderbevestiging (receipt)”</div>
                <div class="oa-event__body">to emma.johnson@example.nl &middot; <a href="#">Resend</a></div>
                <div class="oa-event__meta">11 Oct 2026, 14:34 &middot; system (core receipt)</div>
            </div>
            <span class="badge ss-badge ss-badge--info">email</span>
            <button type="button" class="oa-event__pin" title="Pin to top"><i class="ss-icon ss-icon-pin"></i></button>
        </li>
        <li class="oa-event">
            <span class="oa-event__icon"><i class="ss-icon ss-icon-refresh-cw"></i></span>
            <div class="oa-event__main">
                <div class="oa-event__title">Status changed: Unpaid → Paid</div>
                <div class="oa-event__meta">11 Oct 2026, 14:33 &middot; system &middot; payment captured</div>
            </div>
            <span class="badge ss-badge ss-badge--neutral">status</span>
            <button type="button" class="oa-event__pin" title="Pin to top"><i class="ss-icon ss-icon-pin"></i></button>
        </li>
        <li class="oa-event">
            <span class="oa-event__icon oa-event__icon--success"><i class="ss-icon ss-icon-credit-card"></i></span>
            <div class="oa-event__main">
                <div class="oa-event__title">Payment captured: €185,15</div>
                <div class="oa-event__body">iDEAL &middot; Mollie &middot; <span class="oa-ref-mono">tr_WDqYK6vllg</span> &middot; ledger posting #1042</div>
                <div class="oa-event__meta">11 Oct 2026, 14:33</div>
            </div>
            <span class="badge ss-badge ss-badge--success">payment</span>
            <button type="button" class="oa-event__pin" title="Pin to top"><i class="ss-icon ss-icon-pin"></i></button>
        </li>
        <li class="oa-event">
            <span class="oa-event__icon"><i class="ss-icon ss-icon-shopping-cart"></i></span>
            <div class="oa-event__main">
                <div class="oa-event__title">Order placed</div>
                <div class="oa-event__body">€185,15 &middot; 3 items &middot; WELKOM10 applied</div>
                <div class="oa-event__meta">11 Oct 2026, 14:32 &middot; Emma Johnson</div>
            </div>
            <span class="badge ss-badge ss-badge--neutral">order</span>
            <button type="button" class="oa-event__pin" title="Pin to top"><i class="ss-icon ss-icon-pin"></i></button>
        </li>
    </ul>
</div>
<div class="ss-panel__foot oa-more"><a href="#Root_Timeline">All 5 events shown → full timeline</a></div>
