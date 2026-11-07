<%-- Live clone-on-write address Edit control, rendered for {@see SilverShop\HasOneField\GridFieldHasOneEditButton}.
     This override (most specific template name, so it wins over the module's GridFieldAddNewButton.ss) supplies
     only the CONTENT: the `ss-icon-pencil` glyph + the "Edit" label, marked with the generic cms-ui class
     `ss-panel__action`. cms-ui's PanelHeaderField owns the look + placement (`.ss-panel__action` face; the head's
     flexbox right-aligns + vertically centres it) — no order-admin button CSS. The GridField detail-nav classes
     (action / action-detail / new-link) are kept so the admin's entwine still routes the click to the detail form. --%>
<a href="$NewLink" class="ss-panel__action action action-detail new new-link" role="button">
    <i class="ss-icon ss-icon-pencil" aria-hidden="true"></i><span class="ss-panel__action-label">$ButtonName</span>
</a>
