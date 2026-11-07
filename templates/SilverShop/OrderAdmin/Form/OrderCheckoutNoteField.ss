<%-- Checkout note (right rail), live from the core Order.Notes field. Component:
     {@see SilverShop\OrderAdmin\Form\OrderCheckoutNoteField}. Body-only callout (the panel is flush + headless);
     the yellow sticky-note look comes from the oa-note--sticky class on the PanelField. --%>
<div class="ss-panel__body">
    <div class="oa-note__label"><i class="ss-icon ss-icon-pin"></i><%t SilverShop\OrderAdmin\Form\OrderCheckoutNoteField.LABEL "Note at checkout" %></div>
    <% if $HasNote %>
        <div class="oa-note__text">$Note</div>
    <% else %>
        <div class="oa-note__text oa-muted"><%t SilverShop\OrderAdmin\Form\OrderCheckoutNoteField.NONE "No note left at checkout." %></div>
    <% end_if %>
</div>
