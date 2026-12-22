<%-- Documents (right rail), live from invoicing Invoices()/CreditMemos() + shipping-labels ShippingLabels().
     Component: {@see SilverShop\OrderAdmin\Form\OrderDocumentsField}. The "All" button jumps to the full
     Documents tab (handled by order-admin.js). --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-files ss-panel__icon"></i>
        <h2 class="ss-panel__title"><%t SilverShop\OrderAdmin\Form\OrderDocumentsField.TITLE "Documents" %></h2>
        <span class="ss-panel__count">$CountLabel</span>
    </div>
    <div class="ss-panel__actions">
        <a class="btn btn-sm btn-outline-secondary" href="#" data-oa-tab="Documents_set"><%t SilverShop\OrderAdmin\Form\OrderDocumentsField.ALL "All" %><i class="ss-icon ss-icon-arrow-right"></i></a>
    </div>
</div>
<div class="ss-panel__body ss-panel__body--flush">
    <% if $HasDocuments %>
    <ul class="oa-doclist">
        <% loop $Documents %>
        <li>
            <a class="oa-doc" href="$Href" data-oa-doc-href="$Href" target="_blank" rel="noopener" title="<%t SilverShop\OrderAdmin\Form\OrderDocumentsField.VIEW "View document" %>">
                <i class="ss-icon ss-icon-$Glyph"></i>
                <span class="oa-doc__main">
                    <span class="oa-doc__title oa-ref-mono">$Label</span>
                    <span class="oa-doc__sub">$Type &middot; $DateNice</span>
                </span>
                <i class="ss-icon ss-icon-external-link oa-doc__go"></i>
            </a>
        </li>
        <% end_loop %>
    </ul>
    <% else %>
    <div class="oa-empty"><%t SilverShop\OrderAdmin\Form\OrderDocumentsField.EMPTY "No documents yet." %><% if $CanCreate %> <%t SilverShop\OrderAdmin\Form\OrderDocumentsField.EMPTY_CREATE "Create them from Order actions." %><% end_if %></div>
    <% end_if %>
</div>
