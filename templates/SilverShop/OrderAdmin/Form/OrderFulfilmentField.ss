<%-- Fulfilment (left rail), live from Order.Printed / Order.Dispatched + the shipping-labels relation.
     Component: {@see SilverShop\OrderAdmin\Form\OrderFulfilmentField}. Read-only state only — the
     create-label / print-packing-slip actions live in the Order-actions panel. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-package-check ss-panel__icon"></i>
        <h2 class="ss-panel__title"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.TITLE "Fulfilment" %></h2>
        <% if $CountLabel %><span class="ss-panel__count">$CountLabel</span><% end_if %>
    </div>
    <div class="ss-panel__actions">
        <% if $IsDispatched %>
            <span class="badge ss-badge ss-badge--success"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.DISPATCHED "Dispatched" %></span>
        <% else %>
            <span class="badge ss-badge ss-badge--neutral"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.NOT_DISPATCHED "Not dispatched" %></span>
        <% end_if %>
    </div>
</div>
<div class="ss-panel__body">
    <div class="oa-facts">
        <div>
            <div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.TRACKING "Tracking" %></div>
            <% if $TrackingNumber %>
                <div class="oa-fact__val oa-ref-mono">$TrackingNumber</div>
            <% else %>
                <div class="oa-fact__val oa-fact__val--empty">&mdash;</div>
                <div class="oa-fact__sub"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.TRACKING_SUB "available once a label exists" %></div>
            <% end_if %>
        </div>
        <div>
            <div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.LABEL "Label" %></div>
            <% if $HasLabels %>
                <div class="oa-fact__val"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.LABEL_COUNT "{count} created" count=$LabelCount %></div>
            <% else %>
                <div class="oa-fact__val oa-fact__val--empty"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.LABEL_NONE "none yet" %></div>
            <% end_if %>
        </div>
        <div>
            <div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.PACKING_SLIP "Packing slip" %></div>
            <% if $IsPrinted %>
                <div class="oa-fact__val"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.PRINTED "Printed" %></div>
                <div class="oa-fact__sub">$PrintedNice</div>
            <% else %>
                <div class="oa-fact__val oa-fact__val--empty"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.NOT_PRINTED "not printed" %></div>
            <% end_if %>
        </div>
        <div>
            <div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderFulfilmentField.DISPATCHED "Dispatched" %></div>
            <% if $IsDispatched %>
                <div class="oa-fact__val">$DispatchedNice</div>
            <% else %>
                <div class="oa-fact__val oa-fact__val--empty">&mdash;</div>
            <% end_if %>
        </div>
    </div>
</div>
