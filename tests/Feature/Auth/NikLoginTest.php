<?php

use App\Models\Factory;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('login screen can be rendered', function () {
    $response = $this->get('/login');

    $response->assertStatus(200);
    $response->assertSee('NIK');
    $response->assertSee('Dashboard Inspection Cutting V2');
});

test('users can authenticate using NIK and password', function () {
    $factory = Factory::create([
        'code' => '1',
        'name' => 'PT PRIMA SEJATI SEJAHTERA 1',
        'report_prefix' => 'P1',
        'is_active' => true,
    ]);

    $user = User::create([
        'nik' => '061901247',
        'name' => 'ADI TRI WICAKSONO',
        'role' => 'operator',
        'factory_id' => $factory->id,
        'password' => Hash::make('password'),
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'nik' => '061901247',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($user);
    $response->assertRedirect(route('dashboard.v2'));
});

test('admin is redirected to home page after login', function () {
    $admin = User::create([
        'nik' => '060000001',
        'name' => 'ADMIN SISTEM',
        'role' => 'admin',
        'factory_id' => null,
        'password' => Hash::make('password'),
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'nik' => '060000001',
        'password' => 'password',
    ]);

    $this->assertAuthenticatedAs($admin);
    $response->assertRedirect(route('dashboard.v2'));
});

test('users can not authenticate with invalid password', function () {
    $factory = Factory::create([
        'code' => '1',
        'name' => 'Factory 1',
        'report_prefix' => 'P1',
    ]);

    User::create([
        'nik' => '061901247',
        'name' => 'ADI TRI WICAKSONO',
        'role' => 'operator',
        'factory_id' => $factory->id,
        'password' => Hash::make('password'),
        'is_active' => true,
    ]);

    $response = $this->post('/login', [
        'nik' => '061901247',
        'password' => 'wrong-password',
    ]);

    $this->assertGuest();
});

test('inactive users can not authenticate', function () {
    $factory = Factory::create([
        'code' => '1',
        'name' => 'Factory 1',
        'report_prefix' => 'P1',
    ]);

    User::create([
        'nik' => '061901247',
        'name' => 'ADI TRI WICAKSONO',
        'role' => 'operator',
        'factory_id' => $factory->id,
        'password' => Hash::make('password'),
        'is_active' => false,
    ]);

    $response = $this->post('/login', [
        'nik' => '061901247',
        'password' => 'password',
    ]);

    $this->assertGuest();
});

test('users can logout', function () {
    $factory = Factory::create([
        'code' => '1',
        'name' => 'Factory 1',
        'report_prefix' => 'P1',
    ]);

    $user = User::create([
        'nik' => '061901247',
        'name' => 'ADI TRI WICAKSONO',
        'role' => 'operator',
        'factory_id' => $factory->id,
        'password' => Hash::make('password'),
        'is_active' => true,
    ]);

    $response = $this->actingAs($user)->post('/logout');

    $this->assertGuest();
    $response->assertRedirect('/login');
});
