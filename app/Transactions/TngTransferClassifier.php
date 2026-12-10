<?php

declare(strict_types=1);

namespace App\Transactions;

final class TngTransferClassifier
{
    /**
     * @param  array{type: 'outgoing_transfer', amount_sen: int, currency: 'MYR', recipient: string, counts_as_expense: false}  $transfer
     * @param  array<string, string>  $confirmedCategories  Exact notification recipient names mapped to expense categories for the current user.
     */
    public function classify(array $transfer, array $confirmedCategories): array
    {
        $category = $confirmedCategories[$transfer['recipient']] ?? null;

        if ($category !== null) {
            $transfer['counts_as_expense'] = true;
        }

        $transfer['category'] = $category;
        $transfer['needs_review'] = $category === null;

        return $transfer;
    }
}
