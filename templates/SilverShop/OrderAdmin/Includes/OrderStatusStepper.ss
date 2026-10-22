<%-- Order status stepper (left rail) — STATIC (Phase 1): reproduces the v4 read-only status stepper
     (default "Paid, awaiting processing" state). Phase 2 drives it from Order.Placed/Paid/Dispatched +
     the status log. --%>
<div class="ss-panel__head">
    <div class="ss-panel__heading">
        <i class="ss-icon ss-icon-flag ss-panel__icon"></i>
        <h2 class="ss-panel__title">Order status</h2>
        <span class="ss-panel__count">2 of 5 &middot; next: Processing</span>
    </div>
</div>
<div class="ss-panel__body oa-steps-body">
    <ol class="oa-steps" aria-label="Order status progress">
        <li class="oa-step oa-step--done">
            <span class="oa-step__dot"><i class="ss-icon ss-icon-check"></i></span>
            <span class="oa-step__title">Placed</span>
            <span class="oa-step__meta">11 Oct, 14:32</span>
        </li>
        <li class="oa-step oa-step--done oa-step--current">
            <span class="oa-step__dot"><i class="ss-icon ss-icon-check"></i></span>
            <span class="oa-step__title">Paid</span>
            <span class="oa-step__meta">11 Oct, 14:33 &middot; iDEAL<br>current status</span>
        </li>
        <li class="oa-step oa-step--next">
            <span class="oa-step__dot"><i class="ss-icon ss-icon-cog"></i></span>
            <span class="oa-step__title">Processing</span>
            <span class="oa-step__meta">next step<br><i class="ss-icon ss-icon-mail"></i> emails customer</span>
        </li>
        <li class="oa-step oa-step--todo">
            <span class="oa-step__dot"><i class="ss-icon ss-icon-truck"></i></span>
            <span class="oa-step__title">Sent</span>
            <span class="oa-step__meta"><i class="ss-icon ss-icon-mail"></i> emails customer</span>
        </li>
        <li class="oa-step oa-step--todo">
            <span class="oa-step__dot"><i class="ss-icon ss-icon-package-check"></i></span>
            <span class="oa-step__title">Complete</span>
            <span class="oa-step__meta">no email</span>
        </li>
    </ol>
</div>
