<?php

declare(strict_types=1);

namespace App\Transactions;

final class TngNotificationParser
{
    /**
     * Parse the successful outgoing transfer format observed on the iPhone.
     * Unrecognized notifications return null for review.
     *
     * @return array{type: 'outgoing_transfer', amount_sen: int, currency: 'MYR', recipient: string, counts_as_expense: false}|null
     */
    public function parse(string $title, string $body): ?array
    {
        if (strcasecmp(rtrim(trim($title), '.'), 'Transfer Successful') !== 0) {
            return null;
        }

        $transferPattern = '/\ARM\s*(?<ringgit>[0-9]{1,9}|[0-9]{1,3}(?:,[0-9]{3}){1,2})\.(?<sen>[0-9]{2})\s+has been successfully transferred to\s+(?<recipient>\S.*)\z/isu';

        if (preg_match($transferPattern, trim($body), $matches) !== 1) {
            return null;
        }

        $ringgit = (int) str_replace(',', '', $matches['ringgit']);

        return [
            'type' => 'outgoing_transfer',
            'amount_sen' => $ringgit * 100 + (int) $matches['sen'],
            'currency' => 'MYR',
            'recipient' => trim($matches['recipient']),
            'counts_as_expense' => false,
        ];
    }
}
