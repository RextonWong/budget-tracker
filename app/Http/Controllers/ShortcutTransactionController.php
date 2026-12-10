<?php

namespace App\Http\Controllers;

use App\Models\ShortcutTransaction;
use App\Transactions\TngNotificationParser;
use App\Transactions\TngTransferClassifier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class ShortcutTransactionController extends Controller
{
    public function __invoke(Request $request, TngNotificationParser $parser, TngTransferClassifier $classifier): JsonResponse
    {
        $token = config('shortcuts.token');

        if (! is_string($token) || strlen($token) < 32) {
            return response()->json(['message' => 'Shortcut intake is unavailable.'], 503);
        }

        if (! hash_equals($token, $request->bearerToken() ?? '')) {
            return response()->json(['message' => 'Invalid Shortcut token.'], 401);
        }

        if (! $request->isJson()) {
            return response()->json(['message' => 'Send a JSON request body.'], 415);
        }

        $validator = Validator::make($request->json()->all(), [
            'event_id' => ['required', 'uuid'],
            'source' => ['required', 'in:tng,apple_pay'],
            'occurred_at' => ['sometimes', 'required', 'date_format:Y-m-d\TH:i:sP'],
            'title' => ['required_if:source,tng', 'prohibited_unless:source,tng', 'string', 'max:255'],
            'body' => ['required_if:source,tng', 'prohibited_unless:source,tng', 'string', 'max:2000'],
            'amount_sen' => ['required_if:source,apple_pay', 'prohibited_unless:source,apple_pay', 'integer', 'between:1,99999999999'],
            'currency' => ['required_if:source,apple_pay', 'prohibited_unless:source,apple_pay', 'in:MYR'],
            'merchant' => ['required_if:source,apple_pay', 'prohibited_unless:source,apple_pay', 'string', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => 'Invalid transaction.', 'errors' => $validator->errors()], 422);
        }

        $payload = $validator->validated();
        unset($payload['event_id']);
        ksort($payload);
        $payloadHash = hash('sha256', json_encode($payload, JSON_THROW_ON_ERROR));

        if ($payload['source'] === 'tng') {
            $transfer = $parser->parse($payload['title'], $payload['body']);

            if ($transfer === null || mb_strlen($transfer['recipient']) > 255) {
                return response()->json(['message' => 'Unsupported TNG notification.'], 422);
            }

            // Recipient rules will come from the signed-in user's saved preferences.
            $transfer = $classifier->classify($transfer, []);
            $attributes = [
                'type' => $transfer['type'],
                'amount_sen' => $transfer['amount_sen'],
                'currency' => $transfer['currency'],
                'payee' => $transfer['recipient'],
                'counts_as_expense' => $transfer['counts_as_expense'],
                'needs_review' => $transfer['needs_review'],
            ];
        } else {
            $attributes = [
                'type' => 'purchase',
                'amount_sen' => (int) $payload['amount_sen'],
                'currency' => $payload['currency'],
                'payee' => $payload['merchant'],
                'counts_as_expense' => true,
                'needs_review' => false,
            ];
        }

        $transaction = ShortcutTransaction::query()->createOrFirst(
            ['event_id' => strtolower($request->json('event_id'))],
            $attributes + [
                'source' => $payload['source'],
                'payload_hash' => $payloadHash,
                'occurred_at' => isset($payload['occurred_at']) ? Carbon::parse($payload['occurred_at'])->utc() : null,
            ],
        );

        if ($transaction->payload_hash !== $payloadHash) {
            return response()->json(['message' => 'This event ID was already used for a different payload.'], 409);
        }

        return response()->json(['data' => $transaction], $transaction->wasRecentlyCreated ? 201 : 200);
    }
}
