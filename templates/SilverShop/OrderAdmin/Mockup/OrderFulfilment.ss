<%-- Fulfilment (left rail) — STATIC (Phase 1): the v4 facts grid in its "not yet fulfilled" state. Phase 2
     drives it from Order.Printed/Dispatched + the shipping-labels accessors (tracking / label / packing slip). --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-package-check ss-panel__icon"></i>
        <h2 class="ss-panel__title">Fulfilment</h2>
        <span class="ss-panel__count">PostNL Standaard &middot; €6,95</span>
    </div>
    <div class="ss-panel__actions">
        <span class="badge ss-badge ss-badge--neutral">Not dispatched</span>
        <button class="btn btn-sm btn-outline-secondary" type="button"><i class="ss-icon ss-icon-truck"></i>Create label</button>
    </div>
</div>
<div class="ss-panel__body">
    <div class="oa-facts">
        <div>
            <div class="oa-fact__lbl">Tracking</div>
            <div class="oa-fact__val oa-fact__val--empty">—</div>
            <div class="oa-fact__sub">available once a label exists</div>
        </div>
        <div>
            <div class="oa-fact__lbl">Label</div>
            <div class="oa-fact__val oa-fact__val--empty">none yet</div>
            <div class="oa-fact__sub"><a href="#">Create label</a> → PDF + tracking</div>
        </div>
        <div>
            <div class="oa-fact__lbl">Packing slip</div>
            <div class="oa-fact__val oa-fact__val--empty">not printed</div>
            <div class="oa-fact__sub"><a href="#">Print packing slip</a> &middot; sets <code>Order.Printed</code></div>
        </div>
        <div>
            <div class="oa-fact__lbl">Dispatched</div>
            <div class="oa-fact__val oa-fact__val--empty">—</div>
            <div class="oa-fact__sub">set by status “Sent” (<code>Order.Dispatched</code>)</div>
        </div>
    </div>
</div>
