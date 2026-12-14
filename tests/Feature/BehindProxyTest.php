<?php

use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;

/*
| On Laravel Cloud every request reaches the app through Cloud's proxy, which
| passes the visitor's address along in X-Forwarded-For. Laravel trusts that
| header on Cloud by itself, so the photo limit still counts each visitor.
*/

beforeEach(function () {
    Storage::fake();
    // Only the limit matters here, not the reading.
    Queue::fake();
});

afterEach(function () {
    unset($_SERVER['LARAVEL_CLOUD']);
});

/**
 * Send the next requests the way Cloud's proxy at 10.0.0.1 would.
 */
function fromVisitorBehindProxy(string $visitor): void
{
    test()->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])
        ->withHeader('X-Forwarded-For', $visitor);
}

it('limits each visitor on their own on Laravel Cloud', function () {
    $_SERVER['LARAVEL_CLOUD'] = '1';

    fromVisitorBehindProxy('203.0.113.7');
    foreach (range(1, 5) as $upload) {
        uploadReceiptPhoto()->assertSessionHasNoErrors();
    }
    uploadReceiptPhoto()->assertSessionHasErrors('photo');

    fromVisitorBehindProxy('198.51.100.20');
    uploadReceiptPhoto()->assertSessionHasNoErrors();
});

it('ignores a made-up forwarded address outside Laravel Cloud', function () {
    // Otherwise anyone could dodge the limit by sending a new address each time.
    foreach (range(1, 5) as $upload) {
        fromVisitorBehindProxy('203.0.113.'.$upload);
        uploadReceiptPhoto()->assertSessionHasNoErrors();
    }

    fromVisitorBehindProxy('203.0.113.99');
    uploadReceiptPhoto()->assertSessionHasErrors('photo');
});
