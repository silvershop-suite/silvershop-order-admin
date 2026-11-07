<%-- Shipping address (left rail, paired with billing) — STATIC (Phase 1). Phase 2 restores the editable
     HasOneButtonField (clone-on-write via OrderAddressItemRequest) behind the head Edit action. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-truck ss-panel__icon"></i>
        <h2 class="ss-panel__title">Shipping address</h2>
    </div>
    <div class="ss-panel__actions">
        <button class="btn btn-sm btn-outline-secondary" type="button"><i class="ss-icon ss-icon-pencil"></i>Edit</button>
    </div>
</div>
<div class="ss-panel__body">
    <address class="oa-address"><strong>Emma Johnson</strong><br>Keizersgracht 123<br>1015 CJ Amsterdam<br>Nederland</address>
</div>
