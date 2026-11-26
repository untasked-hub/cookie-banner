<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('user can register, log out, and log back in', function () {
    $register = $this->post('/auth/register', [
        'name' => 'Ada Lovelace',
        'email' => 'ada@example.com',
        'password' => 'secretpass123',
    ]);

    $register->assertRedirect('/');
    $this->assertAuthenticated();
    $this->assertDatabaseHas('users', ['email' => 'ada@example.com']);

    $this->post('/auth/logout')->assertRedirect('/');
    $this->assertGuest();

    $this->post('/auth/login', [
        'email' => 'ada@example.com',
        'password' => 'secretpass123',
    ])->assertRedirect('/');

    $this->assertAuthenticated();
});

test('login fails with invalid credentials', function () {
    User::factory()->create([
        'email' => 'grace@example.com',
        'password' => 'correcthorse1',
    ]);

    $this->post('/auth/login', [
        'email' => 'grace@example.com',
        'password' => 'wrongpassword',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});
