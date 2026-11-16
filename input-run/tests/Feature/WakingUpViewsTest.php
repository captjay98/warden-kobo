<?php

declare(strict_types=1);

uses(Illuminate\Foundation\Testing\DatabaseMigrations::class);

// 10.6d (R18.5): the slow actions say why they are slow while the database wakes.
it('shows the waking-up line on every slow action', function (string $view, string $target) {
    $html = (string) file_get_contents(resource_path("views/livewire/{$view}.blade.php"));

    expect($html)->toContain('<x-wk::waking-up target="'.$target.'"');
})->with([
    ['order-approval', 'approve'], ['mill-dispatch', 'submit'], ['haulage-code', 'submit'], ['arbiter-panel', 'resolve'], ['agent-chat', 'send'],
]);

it('renders the waking-up line on the approval screen', function () {
    $judge = Tests\Support\Judge::make();
    Tests\Support\Judge::enter($judge);
    $draft = Tests\Support\Orders::draft();

    Livewire\Livewire::actingAs($judge)->test(App\Livewire\OrderApproval::class, ['token' => $draft->token])
        ->assertSee('Waking up the database')->assertSeeHtml('wire:loading.delay.longest');
});
