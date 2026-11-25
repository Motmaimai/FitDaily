<?php

declare(strict_types=1);

use App\Models\Food;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('imports foods as non-public drafts and preserves blank nutrients', function (): void {
    $filename = tempnam(sys_get_temp_dir(), 'fitdaily-food-');
    try {
        file_put_contents($filename, "name,slug,kind,basis,source_label,source_url,energy,protein\nCà phê,ca-phe,dish,ml,Fixture,https://example.test/food,5,\n");
        $this->artisan('fitdaily:import-foods', ['file' => $filename, '--preview' => true])->assertSuccessful();
        $this->assertDatabaseEmpty('foods');
        $this->artisan('fitdaily:import-foods', ['file' => $filename])->assertSuccessful();
        $food = Food::query()->sole();
        expect($food->status)->toBe('draft')->and($food->protein)->toBeNull();
        $this->get('/mon-an/ca-phe')->assertNotFound();
    } finally {
        unlink($filename);
    }
});
