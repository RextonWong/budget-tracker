<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShortcutTransactionTest extends TestCase
{
    use RefreshDatabase;

    private const ENDPOINT = '/api/shortcuts/transactions';

    private const TOKEN = 'test-only-shortcut-token-at-least-32-characters';

    private const EVENT_ID = '9bdcb0bc-667b-4151-b47f-a2aec81ba354';

    protected function setUp(): void
    {
        parent::setUp();

        config(['shortcuts.token' => self::TOKEN]);
    }

    public function test_unauthenticated_requests_do_not_store_transfers(): void
    {
        $this->postJson(self::ENDPOINT, $this->transfer())->assertUnauthorized();
        $this->assertDatabaseCount('shortcut_transactions', 0);
    }

    public function test_intake_fails_closed_without_a_token(): void
    {
        config(['shortcuts.token' => null]);

        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $this->transfer())->assertServiceUnavailable();
        $this->assertDatabaseCount('shortcut_transactions', 0);
    }

    public function test_transfer_is_stored_once_and_kept_out_of_expenses(): void
    {
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, $this->transfer())
            ->assertCreated()
            ->assertJsonPath('data.amount_sen', 1)
            ->assertJsonPath('data.payee', 'SAMPLE RECIPIENT.')
            ->assertJsonPath('data.type', 'outgoing_transfer')
            ->assertJsonPath('data.counts_as_expense', false)
            ->assertJsonPath('data.needs_review', true)
            ->assertJsonMissingPath('data.payload_hash');

        $this->postJson(self::ENDPOINT, $this->transfer())->assertOk();
        $this->postJson(self::ENDPOINT, array_replace($this->transfer(), [
            'body' => 'RM 0.02 has been successfully transferred to SAMPLE RECIPIENT.',
        ]))->assertConflict();
        $this->assertDatabaseCount('shortcut_transactions', 1);
    }

    public function test_unknown_tng_notification_is_not_saved_as_a_transaction(): void
    {
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, array_replace($this->transfer(), [
            'title' => 'Payment Successful',
            'body' => 'Sample merchant notification without a confirmed format.',
        ]))->assertUnprocessable();

        $this->assertDatabaseCount('shortcut_transactions', 0);
    }

    public function test_incomplete_and_non_myr_wallet_events_are_rejected(): void
    {
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, [
            'event_id' => self::EVENT_ID,
            'source' => 'apple_pay',
            'currency' => 'USD',
        ])->assertUnprocessable()->assertJsonValidationErrors(['amount_sen', 'merchant', 'currency']);

        $this->assertDatabaseCount('shortcut_transactions', 0);
    }

    public function test_wallet_event_stores_an_myr_purchase_and_normalizes_date(): void
    {
        $this->withToken(self::TOKEN)->postJson(self::ENDPOINT, [
            'event_id' => self::EVENT_ID,
            'source' => 'apple_pay',
            'amount_sen' => 650,
            'currency' => 'MYR',
            'merchant' => 'Sample Coffee',
            'occurred_at' => '2026-12-07T18:30:00+08:00',
        ])->assertCreated()
            ->assertJsonPath('data.type', 'purchase')
            ->assertJsonPath('data.payee', 'Sample Coffee')
            ->assertJsonPath('data.counts_as_expense', true)
            ->assertJsonPath('data.occurred_at', '2026-12-07T10:30:00.000000Z');

        $this->assertDatabaseHas('shortcut_transactions', ['amount_sen' => 650]);
    }

    private function transfer(): array
    {
        return [
            'event_id' => self::EVENT_ID,
            'source' => 'tng',
            'title' => 'Transfer Successful.',
            'body' => 'RM 0.01 has been successfully transferred to SAMPLE RECIPIENT.',
        ];
    }
}
