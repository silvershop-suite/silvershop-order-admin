<%-- A single pinned internal note (right rail), live from one OrderStatusLog entry flagged Pinned.
     Component: {@see SilverShop\OrderAdmin\Form\OrderPinnedNoteField}. Body-only callout (the .oa-note class
     is applied to the PanelField); one panel is built per pinned note. Pin / unpin happens from the Activity
     feed. --%>
<div class="ss-panel__body">
    <div class="oa-note__label"><i class="ss-icon ss-icon-$Glyph"></i>$NoteTitle<span class="meta">$AuthorName &middot; $DateNice</span></div>
    <% if $HasText %><div class="oa-note__text">$Text</div><% end_if %>
</div>
