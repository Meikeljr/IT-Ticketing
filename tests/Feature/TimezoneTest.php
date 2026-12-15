<?php

test('the application stores and schedules times in WITA', function () {
    expect(config('app.timezone'))->toBe('Asia/Makassar')
        ->and(config('database.connections.mysql.timezone'))->toBe('+08:00');
});
