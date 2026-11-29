<?php

declare(strict_types=1);

use App\Models\Listing;
use App\Services\Handover\HandoverService;
use App\Services\Lettings\LettingService;
use App\Services\Listings\ListingService;
use App\Services\Verification\BankIdentityService;
use App\Services\Verification\PropertyVerificationService;
use Database\Seeders\StateRulePackSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use WardenKobo\Accounts\PayoutAccountStore;
use WardenKobo\Accounts\PhoneNumber;
use WardenKobo\Auth\WkUser;
use WardenKobo\Invites\CarrierLinks;
use WardenKobo\Invites\Invites;
use WardenKobo\Parties\Grants;
use WardenKobo\Workspace\Workspace;

// Listing photos (POST /media listing_photo, /listings/{id}/photos) and the dispute thread with attachments.

uses(RefreshDatabase::class);

beforeEach(function (): void {
    Storage::fake('local');
    $this->seed(StateRulePackSeeder::class);
    $this->workspace = Workspace::live();
    $this->landlord = ptMember('Landlord');
    $this->tenant = ptMember('Tenant');
    $this->agent = ptMember('Agent');
    $this->resolver = ptMember('Resolver');
    app(PayoutAccountStore::class)->save($this->landlord, 'gtbank', '0123456789');
    app(PayoutAccountStore::class)->save($this->agent, 'uba', '0987654321');
    $inviteId = app(CarrierLinks::class)->invite($this->landlord, PhoneNumber::parse((string) $this->agent->phone));
    app(Invites::class)->acceptCarrier($this->agent, $inviteId);
    app(Grants::class)->grant($this->resolver, 'resolver');
    $this->listing = app(ListingService::class)->create($this->landlord, [
        'title' => '2-bed flat', 'state' => 'KD', 'city' => 'Kaduna', 'neighborhood' => 'Barnawa GRA', 'street_address' => '12 Kachia Road',
        'unit_label' => 'Flat B', 'bedrooms' => 2, 'rent_minor' => 120_000_000, 'agency_fee_minor' => 12_000_000, 'legal_fee_minor' => 12_000_000,
        'caution_minor' => 5_000_000, 'agent_user_id' => (int) $this->agent->id,
    ]);
});

/** Temp files this file made, removed after each test so nothing is left on a nearly full disk. */
function ptTemp(): string
{
    $path = (string) tempnam(sys_get_temp_dir(), 'pt');
    $GLOBALS['pt_tmp'][] = $path;

    return $path;
}

afterEach(function (): void {
    foreach ($GLOBALS['pt_tmp'] ?? [] as $path) {
        @unlink($path);
    }
    $GLOBALS['pt_tmp'] = [];
});

function ptMember(string $name): WkUser
{
    return WkUser::forceCreate([
        'name' => $name, 'email' => strtolower($name).'-'.uniqid().'@maigida.test', 'password' => 'x',
        'kind' => 'member', 'phone' => '+23480'.str_pad((string) random_int(10_000_000, 99_999_999), 8, '0', STR_PAD_LEFT),
        'phone_verified_at' => now(), 'workspace_id' => Workspace::live()->id,
    ]);
}

function ptUpload(string $purpose, UploadedFile $file): TestResponse
{
    return test()->post('/api/v1/media', ['purpose' => $purpose, 'file' => $file], ['Accept' => 'application/json']);
}

/** Uploads a small real JPEG as the signed-in member and returns its key. */
/** A real file on disk: its type comes from its bytes, as in production (a fake upload takes its type from its name). */
function ptRealFile(string $content, string $name): UploadedFile
{
    $path = ptTemp();
    file_put_contents($path, $content);

    return new UploadedFile($path, $name, null, null, true);
}

function ptPhotoKey(int $w = 40, int $h = 30): string
{
    return (string) ptUpload('listing_photo', UploadedFile::fake()->image('p.jpg', $w, $h))->assertCreated()->json('data.key');
}

function ptAttachKey(string $name = 'door.jpg'): string
{
    return (string) ptUpload('dispute_attachment', UploadedFile::fake()->image($name, 30, 20))->assertCreated()->json('data.key');
}

/** A JPEG that carries an EXIF block with a GPS tag name inside it. */
function ptExifJpeg(): UploadedFile
{
    $path = ptTemp();
    $img = imagecreatetruecolor(32, 24);
    imagejpeg($img, $path);
    $jpeg = (string) file_get_contents($path);
    $exif = "Exif\0\0MM\0*\0\0\0\x08GPSLatitude=10.5222 GPSLongitude=7.4383";
    file_put_contents($path, substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2));

    return new UploadedFile($path, 'gps.jpg', 'image/jpeg', null, true);
}

/** The letting walked to `disputed_pending_resolution` over the API (tenant opens it). */
function ptDisputed(): void
{
    $t = test();
    app(BankIdentityService::class)->verifyAndRecord((int) $t->workspace->id, (int) $t->landlord->id, 'gtbank', '0123456789', '12345678901', 'Aisha Bello');
    app(PropertyVerificationService::class)->verifyMeter((int) $t->workspace->id, (int) $t->landlord->id, 'kaduna-electric', '041122334455');
    $t->letting = app(LettingService::class)->draft($t->landlord, $t->listing, [
        'tenant_id' => (int) $t->tenant->id, 'agent_id' => (int) $t->agent->id, 'tenancy_start_date' => '2027-01-01', 'tenancy_end_date' => '2027-12-31',
    ]);
    app(LettingService::class)->approveDeed($t->landlord, $t->letting);
    app(LettingService::class)->fund($t->tenant, $t->letting);
    app(HandoverService::class)->flatReady($t->landlord, $t->letting);
    app(HandoverService::class)->keysReady($t->agent, $t->letting);
    Sanctum::actingAs($t->tenant);
    $t->postJson("/api/v1/lettings/{$t->letting->ref}/disputes", ['reasons' => ['keys_do_not_open']])->assertOk();
}

function ptThread(): string
{
    return '/api/v1/lettings/'.test()->letting->ref.'/dispute/messages';
}

function ptState(): string
{
    return (string) DB::table('escrow_deals')->where('id', test()->letting->deal_id)->value('state');
}

// ---------------------------------------------------------------------------------------------- listing photos

test('a listing photo is checked by its bytes, not its name, and by size', function (): void {
    Sanctum::actingAs($this->landlord);

    ptUpload('listing_photo', ptRealFile('this is text, not a photo', 'house.jpg'))->assertStatus(422);
    ptUpload('listing_photo', ptRealFile("%PDF-1.4\n%%EOF", 'house.jpg'))->assertStatus(422);
    ptUpload('listing_photo', ptRealFile("\xFF\xD8\xFF\xE0 not really a jpeg", 'house.jpg'))->assertStatus(422);
    ptUpload('listing_photo', UploadedFile::fake()->image('big.jpg', 40, 30)->size(1600))->assertStatus(422);

    // A PNG named .txt is a PNG: the name does not matter.
    $img = imagecreatetruecolor(20, 20);
    ob_start();
    imagepng($img);
    ptUpload('listing_photo', ptRealFile((string) ob_get_clean(), 'notes.txt'))->assertCreated()->assertJsonPath('data.mime', 'image/png');
    $ok = ptUpload('listing_photo', UploadedFile::fake()->image('ok.jpg', 40, 30))->assertCreated();
    expect($ok->json('data.key'))->toMatch('#^media/listing_photo/\d+/[A-Za-z0-9]{40}\.jpg$#')
        ->and($ok->json('data.width'))->toBe(40)->and($ok->json('data.height'))->toBe(30);
});

test('EXIF and GPS are stripped from a listing photo, and without an image library a photo with EXIF is refused', function (): void {
    Sanctum::actingAs($this->landlord);

    $key = (string) ptUpload('listing_photo', ptExifJpeg())->assertCreated()->json('data.key');
    $stored = Storage::disk('local')->get($key);
    expect($stored)->not->toContain('Exif')->not->toContain('GPSLatitude')->and(@getimagesizefromstring($stored))->not->toBeFalse();

    config(['mai-gida.media.listing_photo.image_driver' => 'none']);
    ptUpload('listing_photo', ptExifJpeg())->assertStatus(422)->assertJsonPath('error.fields.file.0', fn ($m) => str_contains((string) $m, 'location data'));
});

test('only the owner attaches photos, the first is the cover, and a listing holds eight', function (): void {
    Sanctum::actingAs($this->landlord);
    $keys = [];
    foreach (range(1, 9) as $i) {
        $keys[] = ptPhotoKey(40 + $i, 30);
    }
    $id = $this->listing->id;

    // Another member cannot attach the owner's uploads, and a non-owner gets 404 on someone else's listing.
    Sanctum::actingAs($this->tenant);
    $this->postJson("/api/v1/listings/{$id}/photos", ['photos' => [['key' => $keys[0]]]])->assertNotFound();

    Sanctum::actingAs($this->landlord);
    $res = $this->postJson("/api/v1/listings/{$id}/photos", ['photos' => array_map(fn ($k) => ['key' => $k], array_slice($keys, 0, 8))])->assertCreated();
    expect($res->json('data.photo_count'))->toBe(8)->and($res->json('data.photos.0.w'))->toBe(41);
    $this->postJson("/api/v1/listings/{$id}/photos", ['photos' => [['key' => $keys[8]]]])->assertStatus(422);
    // The same key cannot be attached twice.
    $this->postJson("/api/v1/listings/{$id}/photos", ['photos' => [['key' => $keys[0]]]])->assertStatus(422);

    // Reorder: the last becomes the cover. A partial list is refused.
    $ids = collect($res->json('data.photos'))->pluck('id')->all();
    $this->putJson("/api/v1/listings/{$id}/photos/order", ['order' => array_slice($ids, 0, 3)])->assertStatus(422);
    $order = array_reverse($ids);
    $reordered = $this->putJson("/api/v1/listings/{$id}/photos/order", ['order' => $order])->assertOk();
    expect(collect($reordered->json('data.photos'))->pluck('id')->all())->toBe($order);

    // Remove one: the file goes, the next is the cover, and a stranger cannot remove it.
    Sanctum::actingAs($this->tenant);
    $this->deleteJson("/api/v1/listings/{$id}/photos/{$order[0]}")->assertNotFound();
    Sanctum::actingAs($this->landlord);
    $left = $this->deleteJson("/api/v1/listings/{$id}/photos/{$order[0]}")->assertOk();
    expect($left->json('data.photo_count'))->toBe(7)->and($left->json('data.photos.0.id'))->toBe($order[1]);
    expect(DB::table('media_uploads')->where('id', $order[0])->exists())->toBeFalse();
});

test('photos reach everyone who sees the listing through a signed link that expires and names no path', function (): void {
    Sanctum::actingAs($this->landlord);
    $this->postJson("/api/v1/listings/{$this->listing->id}/photos", ['photos' => [['key' => ptPhotoKey()]]])->assertCreated();

    // Public read: no sign-in.
    $this->app['auth']->forgetGuards();
    $card = $this->getJson("/api/v1/listings/{$this->listing->id}")->assertOk()->assertJsonPath('data.photo_count', 1);
    $feed = collect($this->getJson('/api/v1/listings')->json('data.listings'))->firstWhere('id', $this->listing->id);
    expect($feed['photo_count'])->toBe(1)->and($feed['photos'][0])->toHaveKeys(['id', 'url', 'w', 'h']);
    $url = (string) $card->json('data.photos.0.url');
    expect($url)->toContain('signature=')->not->toContain('listing_photo')->not->toContain('storage');

    $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get(preg_replace('/signature=[a-f0-9]+/', 'signature=deadbeef', $url))->assertForbidden();
    $this->travel(11)->minutes();
    $this->get($url)->assertForbidden();
});

test('a member cannot hold more photo bytes than the quota', function (): void {
    Sanctum::actingAs($this->landlord);
    $first = ptUpload('listing_photo', UploadedFile::fake()->image('a.jpg', 200, 200))->assertCreated();
    config(['mai-gida.media.listing_photo.quota_bytes' => (int) ($first->json('data.size_bytes') * 1.5)]);

    ptUpload('listing_photo', UploadedFile::fake()->image('b.jpg', 200, 200))->assertStatus(422)
        ->assertJsonPath('error.fields.file.0', fn ($m) => str_contains((string) $m, 'storage is full'));
    // A different member has their own quota.
    Sanctum::actingAs($this->tenant);
    ptUpload('listing_photo', UploadedFile::fake()->image('c.jpg', 200, 200))->assertCreated();
});

// ----------------------------------------------------------------------------------------------- dispute thread

test('only the parties and the granted resolver read and write the thread, and a stranger gets 404', function (): void {
    ptDisputed();
    $before = ptState();

    foreach ([[$this->tenant, 'tenant'], [$this->landlord, 'landlord'], [$this->agent, 'agent'], [$this->resolver, 'resolver']] as [$who, $role]) {
        Sanctum::actingAs($who);
        $this->postJson(ptThread(), ['body' => "hello from {$role}"])->assertCreated()
            ->assertJsonPath('data.message.author_role', $role)->assertJsonPath('data.message.mine', true);
    }

    Sanctum::actingAs($this->tenant);
    $list = $this->getJson(ptThread())->assertOk();
    expect(collect($list->json('data.messages'))->pluck('author_role')->all())->toBe(['tenant', 'landlord', 'agent', 'resolver'])
        ->and($list->json('data.messages.3.author_name'))->toBe('MaiGida Dispute Resolver')
        ->and($list->json('meta.notice'))->toContain('Never share');
    $paged = $this->getJson(ptThread().'?per_page=2&page=2')->assertOk();
    expect($paged->json('data.page'))->toBe(['page' => 2, 'per_page' => 2, 'has_more' => false, 'total' => 4])
        ->and(collect($paged->json('data.messages'))->pluck('author_role')->all())->toBe(['agent', 'resolver']);

    Sanctum::actingAs(ptMember('Stranger'));
    $this->getJson(ptThread())->assertNotFound();
    $this->postJson(ptThread(), ['body' => 'let me in'])->assertNotFound();

    // Posting is words only: the deal and the ledger do not move.
    expect(ptState())->toBe($before);
});

test('a message is accepted only while the letting is disputed', function (): void {
    ptDisputed();
    DB::table('escrow_deals')->where('id', $this->letting->deal_id)->update(['state' => 'arrived']);

    Sanctum::actingAs($this->tenant);
    $this->postJson(ptThread(), ['body' => 'too late'])->assertStatus(422)->assertJsonPath('error.fields.reason', 'not_disputed');
    // A resolver is nothing on a letting that is not in dispute.
    Sanctum::actingAs($this->resolver);
    $this->postJson(ptThread(), ['body' => 'x'])->assertNotFound();
    // The parties can still read what was said.
    Sanctum::actingAs($this->tenant);
    $this->getJson(ptThread())->assertOk();
});

test('the thread is rate limited per member, and body text is plain and bounded', function (): void {
    ptDisputed();
    Sanctum::actingAs($this->tenant);

    $first = $this->postJson(ptThread(), ['body' => '<b>Hello</b> <script>alert(1)</script> see http://example.com/x'])->assertCreated();
    expect($first->json('data.message.body'))->not->toContain('<')->toContain('http://example.com/x');
    $this->postJson(ptThread(), ['body' => str_repeat('a', 2001)])->assertStatus(422);
    $this->postJson(ptThread(), ['body' => '   '])->assertStatus(422);
    foreach (range(1, 17) as $i) {
        $this->postJson(ptThread(), ['body' => "m{$i}"])->assertCreated();
    }
    // 1 + 17 sent so far, plus two refused (those do not reach the limiter's count only if they fail validation before: they count).
    $codes = [];
    foreach (range(1, 4) as $i) {
        $codes[] = $this->postJson(ptThread(), ['body' => "late{$i}"])->status();
    }
    expect($codes)->toContain(429);
    // Another member is not affected.
    Sanctum::actingAs($this->landlord);
    $this->postJson(ptThread(), ['body' => 'still fine'])->assertCreated();
});

test('an attachment must be your own unused dispute_attachment upload, ten at most per letting', function (): void {
    ptDisputed();
    Sanctum::actingAs($this->tenant);
    $mine = ptAttachKey();
    $evidence = mediaKeyFor($this->tenant); // wrong purpose
    Sanctum::actingAs($this->landlord);
    $theirs = ptAttachKey('landlord.jpg');

    Sanctum::actingAs($this->tenant);
    $this->postJson(ptThread(), ['body' => 'x', 'attachments' => [$theirs]])->assertStatus(422)->assertJsonPath('error.fields', fn ($f) => isset($f['attachments.0']));
    $this->postJson(ptThread(), ['body' => 'x', 'attachments' => [$evidence]])->assertStatus(422);
    $this->postJson(ptThread(), ['body' => 'x', 'attachments' => ['media/dispute_attachment/1/nope.jpg']])->assertStatus(422);
    $ok = $this->postJson(ptThread(), ['body' => 'photo', 'attachments' => [$mine]])->assertCreated();
    expect($ok->json('data.message.attachments.0'))->toMatchArray(['kind' => 'photo', 'name' => 'door.jpg'])->toHaveKeys(['id', 'url', 'size_bytes'])
        ->and(json_encode($ok->json()))->not->toContain('media/dispute_attachment');
    // Used once only.
    $this->postJson(ptThread(), ['body' => 'again', 'attachments' => [$mine]])->assertStatus(422);

    // Cap: nine more fill the ten; the eleventh is refused.
    foreach (range(1, 9) as $i) {
        $this->postJson(ptThread(), ['attachments' => [ptAttachKey("p{$i}.jpg")]])->assertCreated();
        if ($i % 3 === 0) {
            $this->travel($i)->minutes(); // keep clear of the per-minute limiter
        }
    }
    $this->postJson(ptThread(), ['attachments' => [ptAttachKey('eleven.jpg')]])->assertStatus(422)->assertJsonPath('error.fields', fn ($f) => isset($f['attachments']));
});

test('attachment kinds and sizes are checked by bytes: photo, video, pdf', function (): void {
    ptDisputed();
    Sanctum::actingAs($this->tenant);

    ptUpload('dispute_attachment', ptRealFile('plain text', 'a.jpg'))->assertStatus(422);
    ptUpload('dispute_attachment', UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'))->assertStatus(422);
    ptUpload('dispute_attachment', UploadedFile::fake()->create('huge.mp4', 21_000, 'video/mp4'))->assertStatus(422);
    $pdf = ptRealFile("%PDF-1.4\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF", '../../etc/lease<script>.pdf');
    $res = ptUpload('dispute_attachment', $pdf)->assertCreated();
    expect($res->json('data.kind'))->toBe('document')->and($res->json('data.name'))->toBe('lease.pdf');
});

test('attachment links are signed for the reader, expire, and every read is audited without secrets', function (): void {
    ptDisputed();
    Sanctum::actingAs($this->tenant);
    $this->postJson(ptThread(), ['body' => 'photo', 'attachments' => [ptAttachKey()]])->assertCreated();

    Sanctum::actingAs($this->resolver);
    $url = (string) $this->getJson(ptThread())->assertOk()->json('data.messages.0.attachments.0.url');
    expect($url)->toContain('signature=')->toContain('for='.$this->resolver->id);
    $this->get($url)->assertOk();
    $this->travel(11)->minutes();
    $this->get($url)->assertForbidden();

    $audit = DB::table('dispute_thread_audit')->orderBy('id')->get();
    expect($audit->pluck('action')->all())->toBe(['message_posted', 'thread_read', 'attachment_read'])
        ->and($audit[2]->user_id)->toBe((int) $this->resolver->id);
    expect(json_encode($audit))->not->toContain('media/')->not->toContain('photo"')->not->toContain('signature');
});

test('a post sends the others a notice with the place and no text, and never the author', function (): void {
    ptDisputed();
    $secret = 'my-private-complaint-text';
    Sanctum::actingAs($this->tenant);
    $this->postJson(ptThread(), ['body' => $secret])->assertCreated();

    $notice = fn (WkUser $u) => DB::table('sms_messages')->where('to_user_id', $u->id)->where('kind', 'dispute')->where('body', 'like', '%new message on the dispute%')->get();
    expect($notice($this->landlord))->toHaveCount(1)->and($notice($this->agent))->toHaveCount(1)->and($notice($this->resolver))->toHaveCount(1)
        ->and($notice($this->tenant))->toHaveCount(0);
    expect($notice($this->landlord)[0]->body)->toContain('Barnawa GRA')->not->toContain($secret);

    Sanctum::actingAs($this->landlord);
    $inbox = $this->getJson('/api/v1/inbox')->assertOk();
    expect(collect($inbox->json('data.messages'))->firstWhere('kind', 'dispute')['title'])->toBe('Dispute update');
});

test('no response of the thread holds a code, a token or a storage key', function (): void {
    ptDisputed();
    Sanctum::actingAs($this->tenant);
    $post = $this->postJson(ptThread(), ['body' => 'with file', 'attachments' => [ptAttachKey()]])->assertCreated();
    $list = $this->getJson(ptThread())->assertOk();
    $show = $this->getJson("/api/v1/lettings/{$this->letting->ref}")->assertOk();

    foreach ([$post, $list] as $res) {
        $text = (string) json_encode($res->json());
        expect($text)->not->toContain('media/')->not->toContain('release_code')->not->toContain('reject_code')->not->toContain('"token"');
    }
    $timeline = collect($show->json('data.timeline'))->where('event_key', 'dispute_message')->values();
    expect($timeline)->toHaveCount(1)->and($timeline[0]['actor_role'])->toBe('tenant')
        ->and($timeline[0]['label'])->toBe('Message posted in the dispute, with 1 file')->and(json_encode($timeline))->not->toContain('with file');
});
