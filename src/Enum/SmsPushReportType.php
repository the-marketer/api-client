<?php

declare(strict_types=1);

namespace TheMarketer\ApiClient\Enum;

enum SmsPushReportType: string
{
    case Sent = 'sent';
    case ClickRate = 'click-rate';
    case UniqueClickRate = 'unique-click-rate';
    case Clicks = 'clicks';
    case UniqueClicks = 'unique-clicks';
    case Transactions = 'transactions';
    case Revenue = 'revenue';
    case ConversionRate = 'conversion-rate';
    case AverageOrderValue = 'average-order-value';
    case Unsubscribed = 'unsubscribed';
    case UnsubscribeRate = 'unsubscribe-rate';
    /**
     * @deprecated The API has no `unsubscribed-rate` metric; use UnsubscribeRate. Kept for 0.1 callers and sent
     *             as `unsubscribe-rate`.
     */
    case UnsubscribedRate = 'unsubscribed-rate';

    /**
     * The `type` value the API accepts.
     */
    public function apiValue(): string
    {
        return $this === self::UnsubscribedRate ? self::UnsubscribeRate->value : $this->value;
    }
}
