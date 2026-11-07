<%-- Customer (right rail), live from the order's Member / email / phone + member stats. Component:
     {@see SilverShop\OrderAdmin\Form\OrderCustomerField}. Dynamic twin of Includes/OrderCustomer.ss (frozen
     under Mockup/ for the dev A/B). Scope = the field. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-user ss-panel__icon"></i>
        <h2 class="ss-panel__title"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.TITLE "Customer" %></h2>
    </div>
    <% if $MemberLink %>
    <div class="ss-panel__actions">
        <a class="btn btn-sm btn-outline-secondary" href="$MemberLink"><i class="ss-icon ss-icon-external-link"></i><%t SilverShop\OrderAdmin\Form\OrderCustomerField.OPEN_MEMBER "Open member" %></a>
    </div>
    <% end_if %>
</div>
<div class="ss-panel__body">
    <div class="oa-person">
        <div class="oa-avatar">$Initials</div>
        <div class="who">
            <div class="name">$Name
                <% if $MemberId %><span class="badge ss-badge ss-badge--neutral"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.MEMBER "Member" %> #$MemberId</span><% else %><span class="badge ss-badge ss-badge--neutral"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.GUEST "Guest" %></span><% end_if %>
                <% if $IsReturning %><span class="badge ss-badge ss-badge--info"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.RETURNING "Returning" %></span><% end_if %>
            </div>
            <% if $Email %><div class="line"><i class="ss-icon ss-icon-mail"></i><a href="mailto:$Email">$Email</a></div><% end_if %>
            <% if $Phone %><div class="line"><i class="ss-icon ss-icon-phone"></i><a href="tel:$Phone">$Phone</a></div><% end_if %>
        </div>
    </div>
    <% if $MemberId %>
    <details class="oa-details">
        <summary><%t SilverShop\OrderAdmin\Form\OrderCustomerField.DETAILS "Customer details" %> <i class="ss-icon ss-icon-chevron-down"></i></summary>
        <div class="oa-stats">
            <div><div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.ORDERS "Orders" %></div><div class="oa-fact__val">$OrderCount</div></div>
            <div><div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.LIFETIME "Lifetime" %></div><div class="oa-fact__val">$LifetimeNice</div></div>
            <div><div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.SINCE "Customer since" %></div><div class="oa-fact__val">$CustomerSince</div></div>
            <div><div class="oa-fact__lbl"><%t SilverShop\OrderAdmin\Form\OrderCustomerField.LOCALE "Locale" %></div><div class="oa-fact__val">$Locale</div></div>
        </div>
    </details>
    <% end_if %>
</div>
