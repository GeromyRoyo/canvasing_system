<?php

use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('redirects guests from the home page to the login screen', function () {
    $this->get('/')->assertRedirect(route('login'));
});
