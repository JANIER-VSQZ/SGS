<?php

use App\Models\User;

test('the home page sends guests to sign in', function () {
    $response = $this->get(route('home'));

    $response->assertRedirect(route('login'));
});

test('the home page sends signed-in users to the dashboard', function () {
    $this->actingAs(User::factory()->create())->get(route('home'))
        ->assertRedirect(route('dashboard'));
});
