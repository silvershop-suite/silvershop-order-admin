<%-- Shipping / Billing address BODY only, live from the order's Address. Component:
     {@see SilverShop\OrderAdmin\Form\OrderAddressField} (one class, $which selects shipping vs billing).
     The wrapping cms-ui PanelField owns the head (icon + title via setIcon()/title) and the clone-on-write
     Edit action (its reusable actions slot); this field renders only the formatted address inside the
     panel body. Dynamic twin of Includes/OrderShippingAddress.ss + OrderBillingAddress.ss (frozen under
     Mockup/ for the dev A/B). Scope = the field. --%>
<% if $HasAddress %>
<address class="oa-address"><strong>$LeadLine</strong><% loop $Lines %><br>$Text<% end_loop %></address>
<% else %>
<div class="oa-empty"><%t SilverShop\OrderAdmin\Form\OrderAddressField.NONE "No address on file." %></div>
<% end_if %>
