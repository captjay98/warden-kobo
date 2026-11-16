<?php

declare(strict_types=1);

namespace App\Livewire;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use WardenKobo\Escrow\Deal;
use WardenKobo\Escrow\EscrowEvent;
use WardenKobo\Escrow\IllegalTransitionException;
use WardenKobo\Queries\DealStatusQuery;
use WardenKobo\Workspace\Engine;

/**
 * V3: the vendor hands the parcel to a driver and records the dispatch proof (R14.3): the ticket photo (JPEG or PNG,
 * up to 5 MB, private disk, shown only through a signed route), the sealed-parcel confirmation and the driver's phone.
 */
#[Layout('layouts.app')]
final class DispatchProof extends Component
{
    use WithFileUploads;

    public const LABEL = 'Dispatch proof: shows the parcel entered transit, not what is inside';

    #[Locked]
    public string $ref;

    /** @var UploadedFile|null */
    public $photo = null;

    public bool $sealed = false;

    public string $carrier_phone = '';

    public bool $sent = false;

    public ?string $error = null;

    public function mount(string $ref, Engine $engine): void
    {
        abort_if($engine->warden()->draftByRef($ref) === null, 404);
        $this->ref = $ref;
    }

    public function submit(Engine $engine): void
    {
        $this->validate([
            'photo' => ['required', 'file', 'mimes:jpg,jpeg,png', 'mimetypes:image/jpeg,image/png', 'max:5120'],
            'sealed' => ['accepted'],
            'carrier_phone' => ['required', 'regex:/^(\+?234|0)[789][01]\d{8}$/'],
        ], [
            'sealed.accepted' => 'Confirm the parcel is sealed before you hand it over.',
            'carrier_phone.regex' => 'Enter the driver\'s Nigerian phone number, for example 08012345678.',
        ]);

        $dealId = $this->dealId($engine);
        $ws = $engine->workspaceId();
        $path = $this->photo->storeAs("proofs/ws{$ws}", Str::random(40).'.'.$this->photo->extension(), 'local');
        try {
            $engine->proofs()->record($dealId, 'dispatch', ['photo_path' => $path, 'sealed' => true, 'carrier_phone' => $this->carrier_phone]);
            $engine->escrow()->apply($dealId, EscrowEvent::Dispatch, 'seller', "dispatch:{$dealId}");
            $this->sent = true;
        } catch (IllegalTransitionException) {
            $this->error = 'This deal cannot be dispatched now.';
        }
    }

    public function render(Engine $engine): View
    {
        return view('livewire.dispatch-proof', [
            'status' => DealStatusQuery::forRef($engine->workspaceId(), $this->ref, 'seller'),
            'label' => self::LABEL,
        ])->title('Dispatch WS-'.$this->ref);
    }

    private function dealId(Engine $engine): int
    {
        $draft = $engine->warden()->draftByRef($this->ref);
        abort_if($draft === null, 404);
        $deal = Deal::findByDraft($engine->workspaceId(), $draft->id);
        abort_if($deal === null, 404);

        return $deal->id;
    }
}
