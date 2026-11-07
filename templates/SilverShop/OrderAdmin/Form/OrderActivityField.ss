<%-- Activity (left rail), live from the order's OrderStatusLog feed.
     Component: {@see SilverShop\OrderAdmin\Form\OrderActivityField}. The composer + per-event pin post
     back through cms-actions' doCustomAction router (action_doCustomAction[...]); order-admin.js turns the
     .oa-submit buttons into a form submit carrying the clicked button, and the handlers live on
     OrderAdminExtension. Read-only (no composer / pin) for a member without manage rights. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-history ss-panel__icon"></i>
        <h2 class="ss-panel__title"><%t SilverShop\OrderAdmin\Form\OrderActivityField.TITLE "Activity" %></h2>
        <span class="ss-panel__count">$CountLabel</span>
    </div>
</div>
<div class="ss-panel__body">
    <% if $CanManage %>
    <%-- The pin button's target log id rides in this hidden field (order-admin.js writes it on click): the
         admin's form submit does not reliably pass a <button>'s own value attribute, so we never depend on it. --%>
    <input type="hidden" name="OrderAdminPinId" value="" class="no-change-track" />
    <div class="oa-compose">
        <textarea class="form-control no-change-track" name="OrderAdminNewNote" placeholder="<%t SilverShop\OrderAdmin\Form\OrderActivityField.PLACEHOLDER "Add a note to this order…" %>"></textarea>
        <div class="oa-compose__row">
            <span class="oa-seg" role="radiogroup" aria-label="<%t SilverShop\OrderAdmin\Form\OrderActivityField.VIS_LABEL "Note visibility" %>">
                <input type="radio" class="no-change-track" name="OrderAdminNoteVisible" id="oa-vis-private" value="private" checked><label for="oa-vis-private"><i class="ss-icon ss-icon-lock"></i><%t SilverShop\OrderAdmin\Form\OrderActivityField.VIS_PRIVATE "Private" %></label>
                <input type="radio" class="no-change-track" name="OrderAdminNoteVisible" id="oa-vis-customer" value="customer"><label for="oa-vis-customer"><i class="ss-icon ss-icon-eye"></i><%t SilverShop\OrderAdmin\Form\OrderActivityField.VIS_CUSTOMER "Visible to customer" %></label>
            </span>
            <button class="btn btn-sm btn-primary oa-submit" type="submit" name="action_doCustomAction[doOrderAdminAddNote]" value="1"><i class="ss-icon ss-icon-plus"></i><%t SilverShop\OrderAdmin\Form\OrderActivityField.ADD_NOTE "Add note" %></button>
        </div>
    </div>
    <% end_if %>
    <% if $HasEvents %>
    <ul class="oa-events">
        <% loop $Events %>
        <li class="oa-event<% if $Pinned %> oa-event--pinned<% end_if %>">
            <span class="oa-event__icon oa-event__icon--$Tone"><i class="ss-icon ss-icon-$Glyph"></i></span>
            <div class="oa-event__main">
                <div class="oa-event__title">$EventTitle</div>
                <% if $HasBody %><div class="oa-event__body">$Body</div><% end_if %>
                <div class="oa-event__meta">$MetaDate &middot; $AuthorName</div>
            </div>
            <span class="badge ss-badge ss-badge--$Tone">$BadgeLabel</span>
            <% if $Up.CanManage %>
            <button type="submit" class="oa-event__pin oa-submit<% if $Pinned %> oa-event__pin--active<% end_if %>" name="action_doCustomAction[doOrderAdminTogglePin]" value="$ID" data-oa-pin-id="$ID" title="<% if $Pinned %><%t SilverShop\OrderAdmin\Form\OrderActivityField.UNPIN "Pinned to top — click to unpin" %><% else %><%t SilverShop\OrderAdmin\Form\OrderActivityField.PIN "Pin to top" %><% end_if %>"><i class="ss-icon ss-icon-pin"></i></button>
            <% end_if %>
        </li>
        <% end_loop %>
    </ul>
    <% else %>
    <div class="oa-empty"><%t SilverShop\OrderAdmin\Form\OrderActivityField.EMPTY "No activity yet. Status changes and notes you add will appear here." %></div>
    <% end_if %>
</div>
<% if $IsTruncated %>
<div class="ss-panel__foot oa-more"><%t SilverShop\OrderAdmin\Form\OrderActivityField.TRUNCATED "Showing the {shown} most recent of {total} events." shown=$ShownCount total=$TotalCount %></div>
<% end_if %>
