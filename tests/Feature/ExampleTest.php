<?php

test('unauthenticated visitors are redirected to login', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
