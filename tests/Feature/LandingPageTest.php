<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia;

uses(RefreshDatabase::class);

it('renders the public Calo Mỗi Ngày landing page', function (): void {
    $this->withoutVite()->get('/')
        ->assertSee('Calo Mỗi Ngày')
        ->assertSee('https://calomoingay.com/')
        ->assertSee('<main id="noi-dung">', false)
        ->assertSee('<a href="/phan-tich-bua-an"', false)
        ->assertSee('<form action="/mon-an"', false)
        ->assertSee('name="description"', false)
        ->assertInertia(fn (AssertableInertia $page) => $page->component('Home')->where('authenticated', false));
    $this->get('/tinh-calo')->assertStatus(301)->assertRedirect('/cong-cu-nang-luong');
    $this->get('/bang-calo')->assertStatus(301)->assertRedirect('/mon-an');
});
