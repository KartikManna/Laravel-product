<?php

test('renders the Tailwind Blade products dashboard on home and dashboard routes', function (string $routeName): void {
    $response = $this->get(route($routeName));

    $response
        ->assertOk()
        ->assertSee('Product & Category Management')
        ->assertSee('/api/products');
})->with(['home', 'products.dashboard']);
