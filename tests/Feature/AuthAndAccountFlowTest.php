<?php

use App\Models\Product;
use App\Models\User;

test('admin login redirects to /admin and never to customer intended page', function () {
    $this->get('/account/orders')->assertRedirect('/login');

    $this->post('/login', [
        'email' => 'admin@example.com',
        'password' => 'password',
    ])->assertRedirect(route('admin.dashboard', absolute: false));

    // When admin specifically hit a protected /admin/* route, intended URL works
    $this->post('/logout');
    $this->get('/admin/orders')->assertRedirect('/login');

    $this->post('/login', [
        'email' => 'admin@example.com',
        'password' => 'password',
    ])->assertRedirect(route('admin.orders.index'));
});

test('customer login redirects to /account and preserves non-admin intended url', function () {
    $this->post('/login', [
        'email' => 'customer@example.com',
        'password' => 'password',
    ])->assertRedirect(route('account.index', absolute: false));

    $this->get(route('account.index'))
        ->assertOk()
        ->assertSee('Welcome, Rajesh Mobile Care!')
        ->assertSee('Edit Profile')
        ->assertSee('Logout');

    // Customer hitting protected /account/orders returns to /account/orders after login
    $this->post('/logout');
    $this->get('/account/orders')->assertRedirect('/login');
    $this->post('/login', [
        'email' => 'customer@example.com',
        'password' => 'password',
    ])->assertRedirect(route('account.orders.index'));

    // Customer who visited /admin before login is redirected to /account and blocked from /admin
    $this->post('/logout');
    $this->get('/admin')->assertRedirect('/login');
    $this->post('/login', [
        'email' => 'customer@example.com',
        'password' => 'password',
    ])->assertRedirect(route('account.index', absolute: false));

    $this->get('/admin')->assertForbidden();
});

test('dashboard route redirects admin to /admin and customer to /account', function () {
    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    $customer = User::where('email', 'customer@example.com')->firstOrFail();

    $this->actingAs($admin)->get('/dashboard')->assertRedirect(route('admin.dashboard', absolute: false));
    $this->actingAs($customer)->get('/dashboard')->assertRedirect(route('account.index', absolute: false));
});

test('register saves phone, shop_name, optional gst, redirects to /account, and uses storefront layout', function () {
    $this->get('/register')
        ->assertOk()
        ->assertSee('--color-primary:', false)
        ->assertSee('Pehle se account hai? Login');

    $this->get('/login')
        ->assertOk()
        ->assertSee('--color-primary:', false)
        ->assertSee('Naya account banao');

    $this->get('/forgot-password')
        ->assertOk()
        ->assertSee('--color-primary:', false);

    $response = $this->post('/register', [
        'name' => 'Vikram Traders',
        'phone' => '9822334455',
        'shop_name' => 'Vikram Smartphone Spares',
        'gst_number' => '07AAACV1234F1Z2',
        'email' => 'vikram@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $response->assertRedirect(route('account.index', absolute: false));

    $user = User::where('email', 'vikram@example.com')->firstOrFail();
    expect($user->phone)->toBe('9822334455')
        ->and($user->shop_name)->toBe('Vikram Smartphone Spares')
        ->and($user->gst_number)->toBe('07AAACV1234F1Z2')
        ->and($user->is_admin)->toBeFalse();
});

test('storefront and admin headers show correct auth links for guest, customer, and admin', function () {
    $this->get('/')
        ->assertOk()
        ->assertSee(route('login'))
        ->assertSee(route('register'))
        ->assertDontSee('My Account')
        ->assertDontSee('Admin Panel');

    $customer = User::where('email', 'customer@example.com')->firstOrFail();
    $this->actingAs($customer)->get('/')
        ->assertOk()
        ->assertSee('My Account')
        ->assertSee('Logout')
        ->assertDontSee('Admin Panel');

    $admin = User::where('email', 'admin@example.com')->firstOrFail();
    $this->actingAs($admin)->get('/')
        ->assertOk()
        ->assertSee('Admin Panel')
        ->assertSee('Logout')
        ->assertDontSee('My Account');

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('View Site')
        ->assertSee('Logout');
});

test('checkout pre-fills logged-in customer details while keeping guest checkout empty', function () {
    $product = Product::where('has_variants', false)->firstOrFail();

    // Guest checkout
    $this->post(route('cart.items.store'), [
        'product_id' => $product->id,
        'qty' => $product->min_order_qty,
    ]);
    $this->get(route('checkout.show'))
        ->assertOk()
        ->assertDontSee('Rajesh Mobile Care');

    // Customer checkout
    $customer = User::where('email', 'customer@example.com')->firstOrFail();
    $this->actingAs($customer)->post(route('cart.items.store'), [
        'product_id' => $product->id,
        'qty' => $product->min_order_qty,
    ]);
    $this->actingAs($customer)->get(route('checkout.show'))
        ->assertOk()
        ->assertSee($customer->name)
        ->assertSee($customer->phone)
        ->assertSee($customer->shop_name)
        ->assertSee($customer->default_address);
});
