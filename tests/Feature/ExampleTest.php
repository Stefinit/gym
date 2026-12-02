<?php

use App\Models\User;

use function Pest\Laravel\actingAs;

it('redirects guests from the root panel to the login page', function () {
    $this->get('/')->assertRedirect('/login');
});

it('lets an authenticated user reach the dashboard at the root path', function () {
    actingAs(User::factory()->create())
        ->get('/')
        ->assertSuccessful();
});
