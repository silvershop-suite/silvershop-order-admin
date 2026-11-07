<?php

declare(strict_types=1);

namespace SilverShop\OrderAdmin\Form\GridField;

use Psr\Log\LoggerInterface;
use SilverStripe\Control\Controller;
use SilverStripe\Core\Injector\Injectable;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\GridField\GridField;
use SilverStripe\Forms\GridField\GridField_ActionProvider;
use SilverStripe\Forms\GridField\GridField_ColumnProvider;
use SilverStripe\Forms\GridField\GridField_FormAction;
use SilverStripe\Model\ModelData;
use SilverStripe\Omnipay\Model\Payment;
use SilverStripe\Omnipay\Service\ServiceFactory;
use SilverStripe\ORM\FieldType\DBMoney;
use Throwable;

/**
 * Per-row Refund / Capture / Void actions for the order's Payments management grid (the "Payments" tab).
 *
 * Each button is only rendered when the omnipay {@link Payment} permits that transition for the current
 * member — {@link Payment::canRefund()} / canCapture() / canVoid() already combine BOTH the payment's status
 * gate (e.g. only a Captured payment can be refunded) AND the matching permission (REFUND_PAYMENTS /
 * CAPTURE_PAYMENTS / VOID_PAYMENTS). The handler re-checks the same `can*()` before touching money, so a
 * forged request can't bypass the gate.
 *
 * The action is processed through the real omnipay {@link ServiceFactory} (INTENT_REFUND / CAPTURE / VOID),
 * exactly as the gateway flow would, so everything downstream reacts for free: flipping a payment to Refunded
 * lets silvershop-suite/invoicing issue the credit memo and silvershop-suite/ledger post the entry. This class
 * never writes a status by hand. A full-amount action only in v1; partial refunds (an amount field) are a v2
 * follow-up.
 */
class OrderPaymentActions implements GridField_ColumnProvider, GridField_ActionProvider
{
    use Injectable;

    private const COLUMN = 'OrderPaymentActions';

    /**
     * action key => [omnipay intent, btn modifier, the payment Status that means "done" and the interim
     * "awaiting the gateway" one]. The status + permission guard is {@link allows()}; the resulting status is
     * the source of truth for the outcome (see {@link handleAction()}).
     */
    private const ACTIONS = [
        'refund'  => ['intent' => ServiceFactory::INTENT_REFUND,  'btn' => 'btn-outline-primary', 'final' => 'Refunded', 'pending' => 'PendingRefund'],
        'capture' => ['intent' => ServiceFactory::INTENT_CAPTURE, 'btn' => 'btn-outline-success', 'final' => 'Captured', 'pending' => 'PendingCapture'],
        'void'    => ['intent' => ServiceFactory::INTENT_VOID,    'btn' => 'btn-outline-danger',  'final' => 'Void',     'pending' => 'PendingVoid'],
    ];

    public function augmentColumns($gridField, &$columns): void
    {
        if (!in_array(self::COLUMN, $columns, true)) {
            $columns[] = self::COLUMN;
        }
    }

    /**
     * @return array<int,string>
     */
    public function getColumnsHandled($gridField): array
    {
        return [self::COLUMN];
    }

    /**
     * @param ModelData $record
     * @return array<string,string>
     */
    public function getColumnAttributes($gridField, $record, $columnName): array
    {
        return ['class' => 'oa-pay-actions'];
    }

    /**
     * @return array<string,string>
     */
    public function getColumnMetadata($gridField, $columnName): array
    {
        return ['title' => ''];
    }

    /**
     * @param ModelData $record
     * @return string Raw HTML for the cell (GridField does not escape column content).
     */
    public function getColumnContent($gridField, $record, $columnName): string
    {
        if (!$record instanceof Payment) {
            return '';
        }

        $buttons = '';
        foreach (self::ACTIONS as $key => $cfg) {
            if (!$this->allows($record, $key)) {
                continue;
            }

            $label = _t(self::class . '.' . strtoupper($key), ucfirst($key));
            $confirm = _t(
                self::class . '.CONFIRM_' . strtoupper($key),
                'Process this payment action ({amount}) now? This cannot be undone.',
                ['amount' => $this->amount($record)]
            );

            $button = GridField_FormAction::create(
                $gridField,
                $key . 'payment' . $record->ID,
                $label,
                $key . 'payment',
                ['RecordID' => $record->ID]
            );
            $button->addExtraClass('btn btn-sm oa-pay-action ' . $cfg['btn']);
            $button->setAttribute('data-oa-confirm', $confirm);
            $buttons .= (string) $button->Field();
        }

        return $buttons;
    }

    /**
     * @return array<int,string>
     */
    public function getActions($gridField): array
    {
        return array_map(static fn (string $key): string => $key . 'payment', array_keys(self::ACTIONS));
    }

    /**
     * @param array<string,mixed> $arguments
     * @param array<string,mixed> $data
     */
    public function handleAction(GridField $gridField, $actionName, $arguments, $data): void
    {
        $key = str_replace('payment', '', (string) $actionName);
        if (!isset(self::ACTIONS[$key])) {
            return;
        }
        $cfg = self::ACTIONS[$key];

        $payment = Payment::get()->byID((int) ($arguments['RecordID'] ?? 0));
        if (!$payment || !$payment->exists()) {
            $this->flash(_t(self::class . '.NOT_FOUND', 'That payment no longer exists.'));
            return;
        }

        // Re-check the status + permission gate on the server before moving any money.
        if (!$this->allows($payment, $key)) {
            $this->flash(_t(
                self::class . '.DENIED',
                'The payment\'s status or your permissions no longer allow that action.'
            ));
            return;
        }

        $caught = null;
        $response = null;
        try {
            $service = ServiceFactory::create()->getService($payment, $cfg['intent']);
            $response = $service->initiate();
        } catch (Throwable $e) {
            // Don't conclude "failed" yet. The gateway write may have committed the new status BEFORE a
            // post-write side effect threw — e.g. a status-notification email on an order with no address.
            // The payment's own status (re-read below) is the source of truth for whether the money moved.
            $caught = $e;
        }

        $payment = Payment::get()->byID($payment->ID) ?: $payment;
        $status = (string) $payment->Status;

        if ($status === $cfg['final']) {
            // The money moved. A follow-up step (customer notification, etc.) may still have failed; that must
            // never masquerade as a failed action or roll it back — log it and report the action as done.
            if ($caught) {
                $this->logFollowUpFailure($payment, $key, $caught);
            }
            $this->flash(_t(self::class . '.SUCCESS_' . strtoupper($key), 'Payment updated.'), true);
            return;
        }

        if (
            $status === $cfg['pending']
            || ($response && ($response->isRedirect() || $response->isAwaitingNotification()))
        ) {
            // Online gateways that need their own flow / an async notification can't complete inline here.
            $this->flash(_t(self::class . '.PENDING', 'The action was started and is awaiting the gateway.'), true);
            return;
        }

        // The status never advanced → a genuine failure (bad config, gateway refusal, invalid amount, …).
        $omnipay = $response ? $response->getOmnipayResponse() : null;
        $this->flash(_t(
            self::class . '.FAILED',
            'The payment action could not be processed: {error}',
            ['error' => $caught ? $caught->getMessage() : ($omnipay ? (string) $omnipay->getMessage() : '')]
        ));
    }

    /**
     * Record that a money action committed but a post-write side effect (notification email, etc.) failed, so
     * the swallowed error is traceable without surfacing it to the admin as a failed action.
     */
    private function logFollowUpFailure(Payment $payment, string $key, Throwable $e): void
    {
        /** @var LoggerInterface $logger */
        $logger = Injector::inst()->get(LoggerInterface::class);
        $logger->warning(
            sprintf(
                'OrderPaymentActions: %s on payment #%d committed, but a follow-up step failed: %s',
                $key,
                (int) $payment->ID,
                $e->getMessage()
            ),
            ['exception' => $e]
        );
    }

    /**
     * Whether the member may run this action on the payment right now. {@link Payment::canRefund()} etc.
     * already fold together the status gate (e.g. only Captured can be refunded) AND the matching
     * REFUND/CAPTURE/VOID_PAYMENTS permission, so this is the single source of truth for both the button
     * and the handler.
     */
    private function allows(Payment $payment, string $key): bool
    {
        return match ($key) {
            'refund' => $payment->canRefund(),
            'capture' => $payment->canCapture(),
            'void' => $payment->canVoid(),
            default => false,
        };
    }

    /**
     * The payment amount, formatted, for the confirm prompt.
     */
    private function amount(Payment $payment): string
    {
        $money = $payment->dbObject('Money');
        return $money instanceof DBMoney ? (string) $money->Nice() : '';
    }

    /**
     * Flash a one-line result as a CMS toast (the admin surfaces the X-Status header). When the action moved
     * money ($reload), also tag the response with X-Reload so the whole edit form reloads — not just this grid —
     * and the Ledger / Documents tabs + summary reflect the new posting + credit memo. The admin's own handler
     * ignores X-Reload on a GridField action (GridField.js just re-renders the grid), so order-admin.js reads
     * this header off the action response and calls the panel's entwine reloadCurrentPanel().
     */
    private function flash(string $message, bool $reload = false): void
    {
        $controller = Controller::curr();
        if (!$controller) {
            return;
        }

        $response = $controller->getResponse();
        $response->addHeader('X-Status', rawurlencode($message));

        if ($reload) {
            $response->addHeader('X-Reload', 'true');
        }
    }
}
