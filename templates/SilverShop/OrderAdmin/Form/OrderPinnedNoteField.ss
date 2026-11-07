<%-- Pinned internal note(s) (right rail), live from the order's OrderStatusLog entries flagged Pinned.
     Component: {@see SilverShop\OrderAdmin\Form\OrderPinnedNoteField}. Body-only callout (the .oa-note class
     is applied to the PanelField); the panel is only built when a pinned note exists, so there is no empty
     state. Pin / unpin happens from the Activity feed. --%>
<div class="ss-panel__body">
    <% loop $PinnedNotes %>
    <div class="oa-note__label"><i class="ss-icon ss-icon-$Glyph"></i>$NoteTitle<span class="meta">$AuthorName &middot; $DateNice</span></div>
    <% if $Text %><div class="oa-note__text">$Text</div><% end_if %>
    <% end_loop %>
</div>
