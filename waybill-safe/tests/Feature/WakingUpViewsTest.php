<?php

declare(strict_types=1);

uses(Illuminate\Foundation\Testing\DatabaseMigrations::class);

// 10.6d (R18.5): the slow actions say why they are slow while the database wakes.
it('shows the waking-up line on every slow action', function (string $view, string $target) {
    $html = (string) file_get_contents(resource_path("views/livewire/{$view}.blade.php"));

    expect($html)->toContain('<x-wk::waking-up target="'.$target.'"');
})->with([
    ['deal-approval', 'approve'], ['dispatch-proof', 'submit'], ['code-entry-panel', 'submit'], ['resolver-panel', 'resolve'],
]);

it('renders the waking-up line on the approval screen', function () {
    $judge = Tests\Support\Judge::make();
    Tests\Support\Judge::enter($judge);
    $draft = app(App\Deals\DealDrafting::class)->draft(['item' => 'HP EliteBook 840 G8', 'price_naira' => '150000', 'carrier_fee_naira' => '5000', 'origin' => 'jibowu', 'destination' => 'kawo'], WardenKobo\Mcp\Context\DraftOrigin::App, null);

    Livewire\Livewire::actingAs($judge)->test(App\Livewire\DealApproval::class, ['token' => $draft->token])
        ->assertSee('Waking up the database')->assertSeeHtml('wire:loading.delay.longest');
});
