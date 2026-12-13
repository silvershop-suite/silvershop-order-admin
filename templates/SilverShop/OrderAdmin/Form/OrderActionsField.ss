<%-- Order actions (right rail), live. Component: {@see SilverShop\OrderAdmin\Form\OrderActionsField}.
     The guided status transitions + manual-status override + Cancel are real submit buttons
     (action_doCustomAction[...]) routed by order-admin.js through cms-actions to the record handlers; the
     document / refund rows are data-oa-tab links to the tabs where those flows live. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-list-checks ss-panel__icon"></i>
        <h2 class="ss-panel__title"><%t SilverShop\OrderAdmin\Form\OrderActionsField.TITLE "Order actions" %></h2>
    </div>
</div>
<div class="ss-panel__body ss-panel__body--flush">
    <% if $HasPrimaryActions %>
    <div class="oa-primary">
        <% loop $PrimaryActions %>
        <button class="btn oa-submit <% if $Primary %>btn-primary oa-primary__btn<% else %>btn-secondary oa-primary__btn oa-primary__btn--alt<% end_if %>" type="submit" name="action_doCustomAction[$ActionName]" value="1"><i class="ss-icon ss-icon-$Glyph"></i>$Title</button>
        <% end_loop %>
        <div class="oa-primary__note"><i class="ss-icon ss-icon-lock"></i> <%t SilverShop\OrderAdmin\Form\OrderActionsField.PRIMARY_NOTE "logs a private note; the shop's usual emails still go out, such as the receipt when paid" %></div>
    </div>
    <% end_if %>

    <% if $HasDocumentLinks %>
    <div class="oa-actions__group"><%t SilverShop\OrderAdmin\Form\OrderActionsField.GROUP_DOCUMENTS "Documents" %></div>
    <% loop $DocumentLinks %>
    <a class="oa-action" href="#" data-oa-tab="$Tab"><i class="ss-icon ss-icon-$Glyph"></i><span class="oa-action__main"><span class="oa-action__title">$Title</span><span class="oa-action__sub">$Sub</span></span></a>
    <% end_loop %>
    <% end_if %>

    <div class="oa-actions__group"><%t SilverShop\OrderAdmin\Form\OrderActionsField.GROUP_PAYMENT "Payment" %></div>
    <a class="oa-action" href="#" data-oa-tab="Payments"><i class="ss-icon ss-icon-rotate-ccw"></i><span class="oa-action__main"><span class="oa-action__title"><%t SilverShop\OrderAdmin\Form\OrderActionsField.REFUND "Refund…" %></span><span class="oa-action__sub"><%t SilverShop\OrderAdmin\Form\OrderActionsField.REFUND_SUB "refund / capture / void in the Payments tab" %></span></span></a>

    <div class="oa-actions__group"><%t SilverShop\OrderAdmin\Form\OrderActionsField.GROUP_STATUS "Status" %></div>
    <div class="oa-action oa-action--field">
        <i class="ss-icon ss-icon-sliders-horizontal"></i>
        <span class="oa-action__main">
            <span class="oa-action__title"><%t SilverShop\OrderAdmin\Form\OrderActionsField.SET_STATUS "Set status manually" %></span>
            <span class="oa-action__sub"><%t SilverShop\OrderAdmin\Form\OrderActionsField.SET_STATUS_SUB "the raw field; the shop's usual emails for that status still go out" %></span>
            <span class="oa-setstatus">
                <select class="form-select form-select-sm no-change-track" name="OrderAdminManualStatus" aria-label="<%t SilverShop\OrderAdmin\Form\OrderActionsField.SET_STATUS "Set status manually" %>">
                    <% loop $StatusOptions %><option value="$Value"<% if $Selected %> selected<% end_if %>>$Label</option><% end_loop %>
                </select>
                <button class="btn btn-sm btn-secondary oa-submit" type="submit" name="action_doCustomAction[doOrderAdminSetStatus]" value="1"><%t SilverShop\OrderAdmin\Form\OrderActionsField.SET "Set" %></button>
            </span>
        </span>
    </div>

    <% if $CanCancel %>
    <div class="oa-actions__divider"></div>
    <button type="submit" class="oa-action oa-action--danger oa-submit" name="action_doCustomAction[doOrderAdminCancel]" value="1" data-oa-confirm="$CancelConfirm.ATT"><i class="ss-icon ss-icon-ban"></i><span class="oa-action__main"><span class="oa-action__title"><%t SilverShop\OrderAdmin\Form\OrderActionsField.CANCEL "Cancel order…" %></span><span class="oa-action__sub"><%t SilverShop\OrderAdmin\Form\OrderActionsField.CANCEL_SUB "sets “Admin cancelled”" %></span></span></button>
    <% end_if %>
</div>
