<%-- Order status stepper (left rail), live from Order status + lifecycle dates. The component
     ({@see SilverShop\OrderAdmin\Form\OrderStatusStepperField}) owns the step model; this template is the
     dynamic twin of Includes/OrderStatusStepper.ss (which stays frozen under Mockup/ for the dev A/B). --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-flag ss-panel__icon"></i>
        <h2 class="ss-panel__title">$StatusTitle</h2>
        <span class="ss-panel__count">$StepCount</span>
    </div>
</div>
<div class="ss-panel__body oa-steps-body">
    <ol class="oa-steps" aria-label="{$StatusTitle}">
        <% loop $Steps %>
        <li class="oa-step {$StateClass}">
            <span class="oa-step__dot"><i class="ss-icon ss-icon-{$Glyph}"></i></span>
            <span class="oa-step__title">$Title</span>
            <span class="oa-step__meta"><% if $MetaDate %>$MetaDate<% end_if %><% if $MetaNote %><% if $MetaDate %><br><% end_if %>$MetaNote<% end_if %></span>
        </li>
        <% end_loop %>
    </ol>
</div>
