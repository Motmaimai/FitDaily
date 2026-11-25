<?php

declare(strict_types=1);

use Inertia\Testing\AssertableInertia;

it('renders the public Calo Mỗi Ngày landing page', function (): void {
    $this->withoutVite()->get('/')
        ->assertSee('Calo Mỗi Ngày')
        ->assertSee('https://calomoingay.com/')
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Home')->where('authenticated', false));
    $this->get('/tinh-calo')->assertStatus(301)->assertRedirect('/cong-cu-nang-luong');
    $this->get('/bang-calo')->assertStatus(301)->assertRedirect('/mon-an');
});
