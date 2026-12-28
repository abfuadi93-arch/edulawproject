<?php

test('pages carry security headers', function () {
    $this->get('/kontak')->assertOk()
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
        ->assertHeaderMissing('Strict-Transport-Security');
});

test('hsts is only sent over https in production', function () {
    app()->detectEnvironment(fn (): string => 'production');

    $this->get('https://edulawproject.id/kontak')->assertHeader('Strict-Transport-Security', 'max-age=15552000');
});
