<?php

declare(strict_types=1);

use Dennieos\LaravelSignals\Support\Details;
use Dennieos\LaravelSignals\Support\EventBuilder;
use Dennieos\LaravelSignals\Support\LogEntryParser;

// dennie-os#2355: the log record's own context, sent as context.details.

it('keeps scalar values under simple keys', function (): void {
    expect(Details::from([
        'location_id' => 12,
        'connector' => 'HvH_Locaties',
        'status' => 500,
        'ratio' => 0.5,
        'is_retry' => false,
    ]))->toBe([
        'location_id' => 12,
        'connector' => 'HvH_Locaties',
        'status' => 500,
        'ratio' => 0.5,
        'is_retry' => false,
    ]);
});

it('drops keys that are not lower snake case or longer than 40 characters', function (): void {
    expect(Details::from([
        'userId' => 7,
        'Connector' => 'x',
        'with space' => 'x',
        str_repeat('a', 41) => 'x',
        str_repeat('b', 40) => 'kept',
        0 => 'list item',
    ]))->toBe([str_repeat('b', 40) => 'kept']);
});

it('drops values that are not a string, number or boolean', function (): void {
    expect(Details::from([
        'nested' => ['a' => 1],
        'list' => [1, 2],
        'missing' => null,
        'object' => new stdClass(),
        'infinite' => INF,
        'kept' => 'yes',
    ]))->toBe(['kept' => 'yes']);
});

it('keeps at most 10 keys', function (): void {
    $context = [];
    for ($i = 0; $i < 15; $i++) {
        $context["key_{$i}"] = $i;
    }

    expect(array_keys(Details::from($context)))->toHaveCount(10)->toContain('key_0', 'key_9')->not->toContain('key_10');
});

it('cuts strings at 200 characters and scrubs them', function (): void {
    $details = Details::from([
        'long' => str_repeat('x', 300),
        'contact' => 'mail marieke@voorbeeld.nl',
        'password' => 'hunter2',
        'url' => 'https://api.example.nl/connectors?token=abc123',
    ]);

    expect(mb_strlen($details['long']))->toBe(200)
        ->and($details['long'])->toEndWith('…[truncated]')
        ->and($details['contact'])->toBe('mail [personal]')
        ->and($details['password'])->toBe('[redacted]')
        ->and($details['url'])->toBe('https://api.example.nl/connectors?token=[redacted]');
});

it('reads the context of a plain log line', function (): void {
    $parsed = LogEntryParser::parse(
        '[2026-10-23 08:14:03] production.WARNING: AFAS-aanroep mislukt {"location_id":12,"connector":"HvH_Locaties","status":500,"error_number":"E42","profit_log_reference":"abc-123"}',
        'Europe/Amsterdam',
    );

    expect($parsed['message'])->toBe('AFAS-aanroep mislukt')
        ->and($parsed['details'])->toBe([
            'location_id' => 12,
            'connector' => 'HvH_Locaties',
            'status' => 500,
            'error_number' => 'E42',
            'profit_log_reference' => 'abc-123',
        ]);
});

it('reads the context before an empty or a filled extra', function (string $line): void {
    $parsed = LogEntryParser::parse('[2026-10-23 08:14:03] production.WARNING: Slow '.$line, 'UTC');

    expect($parsed['details'])->toBe(['status' => 504]);
})->with([
    'empty extra' => ['{"status":504} []'],
    'filled extra' => ['{"status":504} {"memory":"12 MB"}'],
]);

it('reads no context from a line without one, an exception or broken JSON', function (string $entry): void {
    expect(LogEntryParser::parse($entry, 'UTC')['details'])->toBe([]);
})->with([
    'no context' => ['[2026-10-23 08:14:03] production.WARNING: Slow'],
    'broken JSON' => ['[2026-10-23 08:14:03] production.WARNING: Slow {"status":'],
    'exception' => [logEntry('2026-10-23 08:14:03', 'error', 'Gateway timeout', true)],
]);

it('sends the details in the event context, without empty details', function (): void {
    $builder = new EventBuilder('/var/www/app', 'salt', 'v1');
    $base = ['id' => 'a', 'occurred_at' => '2026-10-23T08:14:03Z', 'level' => 'warning', 'message' => 'm'];

    $with = $builder->build([...$base, 'details' => ['connector' => 'x', 'file' => '/var/www/app/storage/afas.xml']]);
    $without = $builder->build([...$base, 'details' => ['nested' => ['a' => 1]]]);

    expect($with->context['details'])->toBe(['connector' => 'x', 'file' => 'storage/afas.xml'])
        ->and($with->context['release'])->toBe('v1')
        ->and($without->context)->not->toHaveKey('details');
});
