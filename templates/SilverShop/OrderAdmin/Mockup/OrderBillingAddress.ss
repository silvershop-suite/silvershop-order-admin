<%-- Billing address (left rail, paired with shipping) — STATIC (Phase 1). Phase 2 restores the editable
     HasOneButtonField (clone-on-write via OrderAddressItemRequest) behind the head Edit action. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-receipt ss-panel__icon"></i>
        <h2 class="ss-panel__title">Billing address</h2>
    </div>
    <div class="ss-panel__actions">
        <button class="btn btn-sm btn-outline-secondary" type="button"><i class="ss-icon ss-icon-pencil"></i>Edit</button>
    </div>
</div>
<div class="ss-panel__body">
    <address class="oa-address"><strong>Studio Johnson B.V.</strong><br>t.a.v. Emma Johnson<br>Keizersgracht 123-H<br>1015 CJ Amsterdam<br>Nederland<br><span class="vat">BTW NL812345678B01</span></address>
</div>
