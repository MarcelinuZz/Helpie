<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HelpieWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_directory_excludes_pending_places_until_an_admin_approves_them(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create();
        $place = $owner->place()->create([
            'name' => 'Reading Room Test',
            'category' => 'Learning center',
            'phone' => '081200000000',
            'description' => 'A reading room for students.',
            'needs' => 'Books',
            'province' => '31',
            'city' => '31.73',
            'address' => 'West Jakarta',
            'latitude' => -6.17,
            'longitude' => 106.77,
        ]);

        $this->get(route('home'))->assertOk()->assertDontSeeText($place->name);
        $this->getJson(route('home', ['q' => 'Reading']))->assertOk()->assertJsonPath('total', 0);
        $this->get(route('places.show', $place))->assertNotFound();
        $this->actingAs($owner)->patch(route('requests.approve', $place))->assertForbidden();

        $admin = User::factory()->create();
        $admin->role = 'admin';
        $admin->save();

        $this->actingAs($admin)->patch(route('requests.approve', $place))->assertRedirect(route('requests.index'));
        $this->assertDatabaseHas('places', ['id' => $place->id, 'status' => 'approved', 'reviewed_by' => $admin->id]);
        $this->get(route('home', ['province' => '31', 'city' => '31.73']))->assertOk()->assertSeeText($place->name);
        $this->get(route('home', ['province' => '31', 'city' => '31.71']))->assertOk()->assertDontSeeText($place->name);
        $this->getJson(route('home', ['q' => 'Reading', 'province' => '31', 'city' => '31.73']))
            ->assertOk()->assertJsonPath('total', 1)->assertJsonPath('html', fn ($html) => str_contains($html, $place->name));
        $this->getJson(route('home', ['q' => 'Reading', 'province' => '31', 'city' => '31.71']))
            ->assertOk()->assertJsonPath('total', 0);
    }

    public function test_registration_creates_an_account_only_after_the_right_otp(): void
    {
        $this->withoutVite();
        $registration = [
            'name' => 'Applicant',
            'email' => 'test@helpie.example',
            'password' => Hash::make('example-password'),
            'code' => Hash::make('821134'),
            'expires' => now()->addMinutes(10)->timestamp,
            'attempts' => 0,
        ];

        $this->withSession(['registration' => $registration])
            ->post(route('register.verify'), ['code' => '000000'])->assertSessionHasErrors('code');
        $this->assertDatabaseMissing('users', ['email' => $registration['email']]);

        $this->post(route('register.verify'), ['code' => '821134'])->assertRedirect(route('home'));
        $this->assertAuthenticated();
        $user = User::where('email', $registration['email'])->firstOrFail();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue(Hash::check('example-password', $user->password));
    }

    public function test_live_search_matches_word_starts_and_prioritizes_place_names(): void
    {
        $this->withoutVite();
        $details = [
            'category' => 'Community pantry', 'phone' => '081200000000',
            'description' => 'A food donation program.', 'latitude' => -6.17, 'longitude' => 106.77,
            'province' => '31', 'city' => '31.72', 'area' => 'Cilincing', 'address' => 'Cilincing',
        ];

        foreach ([
            ['name' => 'Harbor Steps Meal Table', 'needs' => 'Rice and vegetables'],
            ['name' => 'Alam Sutera Care Corner', 'needs' => 'Shelf-stable groceries', 'province' => '36', 'city' => '36.74'],
            ['name' => 'Community Kitchen', 'needs' => 'A table and chairs'],
        ] as $listing) {
            $place = User::factory()->create()->place()->create($listing + $details);
            $place->forceFill(['status' => 'approved', 'approved_at' => now()])->save();
        }

        $response = $this->getJson(route('home', ['q' => 'TABle']))->assertOk()->assertJsonPath('total', 2);
        $html = $response->json('html');
        $this->assertStringNotContainsString('Alam Sutera Care Corner', $html);
        $this->assertLessThan(strpos($html, 'Community Kitchen'), strpos($html, 'Harbor Steps Meal Table'));

        $this->getJson(route('home', ['q' => 'harb table', 'province' => '31', 'city' => '31.72']))
            ->assertOk()->assertJsonPath('total', 1);
        $this->getJson(route('home', ['q' => 'table', 'province' => '36']))
            ->assertOk()->assertJsonPath('total', 0);
    }

    public function test_local_registration_shows_the_generated_code_for_the_requesting_session(): void
    {
        $this->withoutVite();
        $this->app->detectEnvironment(fn () => 'local');
        config(['mail.default' => 'log', 'helpie.local_otp_preview' => true]);

        $token = str()->random(40);
        $this->withSession(['_token' => $token])->post('http://localhost/register', [
            '_token' => $token,
            'name' => 'Local Test',
            'email' => 'local@helpie.example',
            'password' => 'local-test-password',
            'password_confirmation' => 'local-test-password',
        ])->assertRedirect('http://localhost/register/code');

        $code = session('local_signup_code');
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        $this->assertTrue(Hash::check($code, session('registration.code')));
        $this->get('http://localhost/register/code')->assertSee($code)->assertSee('Local demo mode');
        $this->post('http://localhost/register/code', ['_token' => $token, 'code' => $code])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_log_transport_does_not_claim_to_send_otp_on_a_hosted_site(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        config(['mail.default' => 'log', 'helpie.local_otp_preview' => true]);

        $token = str()->random(40);
        $this->withSession(['_token' => $token])->post('/register', [
            '_token' => $token,
            'name' => 'Hosted Test',
            'email' => 'hosted@helpie.example',
            'password' => 'hosted-test-password',
            'password_confirmation' => 'hosted-test-password',
        ])->assertSessionHasErrors('code')->assertSessionMissing(['registration', 'local_signup_code']);
    }

    public function test_a_member_can_submit_one_place_and_money_donations_require_a_qr(): void
    {
        Storage::fake('local');
        $member = User::factory()->create();
        $details = [
            'name' => 'Supply Room Test',
            'category' => 'Learning center',
            'phone' => '081200000000',
            'description' => 'We are preparing a weekend class.',
            'needs' => 'Pencils',
            'province' => '31',
            'city' => '31.73',
            'latitude' => -6.17,
            'longitude' => 106.77,
            'photos' => [new UploadedFile(public_path('media/logo.webp'), 'photo.webp', 'image/webp', null, true)],
            'accepts_money' => '1',
        ];

        $this->actingAs($member)->post(route('places.store'), $details)->assertSessionHasErrors('qr');
        $this->assertDatabaseCount('places', 0);

        $details['accepts_money'] = '0';
        $details['photos'] = array_fill(0, 6, $details['photos'][0]);
        $this->post(route('places.store'), $details)->assertSessionHasErrors('photos');
        $this->assertDatabaseCount('places', 0);

        array_pop($details['photos']);
        $this->post(route('places.store'), $details)->assertRedirect(route('places.mine'));
        $place = $member->place()->firstOrFail();
        $this->assertSame('Jakarta Barat', $place->address);
        $this->assertSame('pending', $place->status);
        $this->assertSame(5, $place->photos()->count());
        Storage::disk('local')->assertExists($place->photos()->pluck('path')->all());

        $this->post(route('places.store'), $details)->assertRedirect(route('places.mine'));
        $this->assertDatabaseCount('places', 1);
    }

    public function test_an_uploaded_avatar_is_served_without_a_public_storage_link(): void
    {
        Storage::fake('public');
        $member = User::factory()->create();
        $image = public_path('media/logo.webp');

        $this->actingAs($member)->patch(route('profile.update'), [
            'name' => $member->name,
            'avatar' => new UploadedFile($image, 'avatar.webp', 'image/webp', null, true),
        ])->assertRedirect(route('profile.edit'));

        $member->refresh();
        Storage::disk('public')->assertExists($member->avatar);
        auth()->logout();

        $this->get($member->avatar_url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp')
            ->assertStreamedContent(file_get_contents($image));

        $this->get('/storage/avatars/missing.webp')->assertNotFound();
    }

    public function test_only_chat_participants_can_read_or_send_messages_and_manage_appointments(): void
    {
        $this->withoutVite();
        config(['broadcasting.default' => 'null']);
        $owner = User::factory()->create();
        $donor = User::factory()->create(['password' => 'test-password']);
        $other = User::factory()->create();
        $place = $owner->place()->create([
            'name' => 'Community Pantry Test',
            'category' => 'Community pantry',
            'phone' => '081200000000',
            'description' => 'A donation pickup point.',
            'needs' => 'Rice',
            'province' => '31',
            'city' => '31.73',
            'address' => 'West Jakarta',
            'latitude' => -6.17,
            'longitude' => 106.77,
        ]);
        $place->status = 'approved';
        $place->save();

        $this->get(route('home'))->assertOk()->assertSeeText('What they need')->assertSeeText('Start chatting')
            ->assertSee(route('login', ['chat_place' => $place->id]))->assertDontSee('data-chat-widget')
            ->assertDontSeeText('View details')->assertDontSeeText('1 place found')->assertDontSeeText('Donate money');
        $this->get(route('login', ['chat_place' => $place->id]))->assertOk()
            ->assertSee('name="chat_place" value="'.$place->id.'"', false);
        $this->assertDatabaseCount('conversations', 0);
        $response = $this->post(route('login'), ['email' => $donor->email, 'password' => 'test-password', 'chat_place' => $place->id]);
        $chat = Conversation::firstOrFail();
        $response->assertRedirect(route('chat.show', $chat));
        $this->assertAuthenticatedAs($donor);
        $this->post(route('chat.start', $place))->assertRedirect(route('chat.show', $chat));
        $this->assertDatabaseCount('conversations', 1);
        $this->postJson(route('chat.send', $chat), ['body' => 'Hello'])->assertCreated();

        $this->actingAs($other)->getJson(route('chat.history', $chat))->assertForbidden();
        $this->get(route('chat.show', $chat))->assertForbidden();
        $this->postJson(route('chat.send', $chat), ['body' => 'Hello'])->assertForbidden();
        $this->actingAs($owner)->getJson(route('chat.history', $chat))->assertOk()->assertJsonFragment(['body' => 'Hello']);
        $this->get(route('chat.show', $chat))->assertOk()->assertSeeText('Hello')
            ->assertSee('data-start-call="audio"', false)->assertSee('data-start-call="video"', false);

        $this->post(route('appointments.store', $chat), [
            'title' => 'Rice delivery',
            'location' => 'Pantry',
            'starts_at' => now()->addDay()->format('Y-m-d\TH:i'),
        ])->assertRedirect();
        $appointment = $chat->appointments()->firstOrFail();

        $this->actingAs($other)->patch(route('appointments.complete', $appointment))->assertForbidden();
        $this->actingAs($donor)->patch(route('appointments.complete', $appointment))->assertRedirect();
        $this->assertDatabaseHas('appointments', ['id' => $appointment->id, 'status' => 'done']);
    }

    public function test_signed_in_members_can_answer_calls_outside_chat(): void
    {
        $this->withoutVite();
        $this->get(route('home'))->assertOk()->assertDontSee('data-call-dialog');

        $this->actingAs(User::factory()->create());
        foreach (['home', 'places.mine', 'schedule.index', 'profile.edit', 'chat.index'] as $page) {
            $this->get(route($page))->assertOk()
                ->assertSee('data-call-dialog')->assertSee('data-accept-call');
        }
    }

    public function test_unread_badges_count_only_incoming_messages_and_clear_through_the_read_message(): void
    {
        $this->withoutVite();
        config(['broadcasting.default' => 'null']);
        $owner = User::factory()->create();
        $donor = User::factory()->create();
        $otherDonor = User::factory()->create();
        $place = $owner->place()->create([
            'name' => 'Community Pantry', 'category' => 'Community pantry', 'phone' => '081200000000',
            'description' => 'A food donation program.', 'needs' => 'Rice',
            'province' => '31', 'city' => '31.72', 'address' => 'Cilincing',
            'latitude' => -6.17, 'longitude' => 106.77,
        ]);
        $chat = $place->startConversation($donor);
        $otherChat = $place->startConversation($otherDonor);
        $first = $chat->messages()->create(['user_id' => $donor->id, 'body' => 'First']);
        $second = $chat->messages()->create(['user_id' => $donor->id, 'body' => 'Second']);
        $reply = $chat->messages()->create(['user_id' => $owner->id, 'body' => 'Reply']);
        $otherMessage = $otherChat->messages()->create(['user_id' => $otherDonor->id, 'body' => 'Different chat']);

        $this->actingAs($otherDonor)->patchJson(route('chat.read', $chat), ['through' => $first->id])->assertForbidden();
        $this->getJson(route('chat.unread'))->assertOk()->assertJsonPath('total', 0);

        $this->actingAs($owner)->get(route('chat.index', ['inbox' => 1]))->assertOk()
            ->assertSeeText('3 unread messages')->assertSeeText('2 unread messages');
        $this->getJson(route('chat.unread', ['sidebar' => 1, 'inbox' => 1]))->assertOk()
            ->assertJsonPath('total', 3)->assertJsonPath('chatTotal', 0)->assertJsonPath('placeTotal', 3)
            ->assertJsonPath('threads', fn ($html) => str_contains($html, '2 unread messages'));
        $this->patchJson(route('chat.read', $chat), ['through' => $otherMessage->id])->assertUnprocessable();

        $this->patchJson(route('chat.read', $chat), ['through' => $first->id])->assertNoContent();
        $this->patchJson(route('chat.read', $chat), ['through' => $first->id])->assertNoContent();
        $this->assertNotNull($first->fresh()->read_at);
        $this->assertNull($second->fresh()->read_at);
        $this->getJson(route('chat.unread'))->assertOk()->assertJsonPath('total', 2);

        $this->get(route('chat.show', $chat))->assertOk()->assertSeeText('1 unread message');
        $this->assertNotNull($second->fresh()->read_at);
        $this->assertNull($otherMessage->fresh()->read_at);
        $this->assertNull($reply->fresh()->read_at);
        $this->actingAs($donor)->getJson(route('chat.unread'))->assertOk()->assertJsonPath('total', 1);
    }

    public function test_place_inbox_separates_review_and_incoming_threads_from_outgoing_chats(): void
    {
        $this->withoutVite();
        config(['broadcasting.default' => 'null']);
        $member = User::factory()->create();
        $otherOwner = User::factory()->create();
        $donor = User::factory()->create();
        $admin = User::factory()->create();
        $admin->forceFill(['role' => 'admin'])->save();
        $details = [
            'category' => 'Community pantry', 'phone' => '081200000000',
            'description' => 'A donation pickup point.', 'needs' => 'Rice',
            'province' => '31', 'city' => '31.72', 'address' => 'Cilincing',
            'latitude' => -6.17, 'longitude' => 106.77,
        ];
        $ownPlace = $member->place()->create(['name' => 'My Pantry'] + $details);
        $otherPlace = $otherOwner->place()->create(['name' => 'Other Pantry'] + $details);
        $otherPlace->forceFill(['status' => 'approved'])->save();
        $inboxUrl = route('chat.index', ['inbox' => 1]);

        $this->actingAs($member)->get(route('places.mine'))->assertOk()
            ->assertSeeText('Waiting for approval')->assertSeeText('Chat with Helpie')->assertSee($inboxUrl);
        $reviewResponse = $this->post(route('chat.review', $ownPlace));
        $review = $ownPlace->conversations()->where('kind', 'review')->firstOrFail();
        $reviewUrl = route('chat.show', ['conversation' => $review, 'inbox' => 1]);
        $reviewResponse->assertRedirect($reviewUrl);
        $this->get($reviewUrl)->assertOk()->assertSeeText('Your Place Chat')->assertSeeText('Helpie Team');

        $this->actingAs($admin)->post(route('chat.review', $ownPlace))->assertRedirect(route('chat.show', $review));
        $this->get(route('chat.show', $review))->assertOk()->assertViewHas('inbox', false);
        $this->postJson(route('chat.send', $review), ['body' => 'Approval reply'])->assertCreated();
        $this->patch(route('requests.approve', $ownPlace))->assertRedirect();

        $incoming = $ownPlace->startConversation($donor);
        $outgoing = $otherPlace->startConversation($member);
        $incoming->messages()->create(['user_id' => $donor->id, 'body' => 'Incoming donor']);
        $outgoing->messages()->create(['user_id' => $otherOwner->id, 'body' => 'Other place reply']);
        $threadMarker = fn (Conversation $chat) => 'data-thread-link="'.$chat->id.'"';

        $this->actingAs($member)->get(route('chat.index'))->assertOk()
            ->assertSee($threadMarker($outgoing), false)
            ->assertDontSee($threadMarker($incoming), false)
            ->assertDontSee($threadMarker($review), false);
        $this->get($inboxUrl)->assertOk()
            ->assertSee($threadMarker($incoming), false)
            ->assertSee($threadMarker($review), false)
            ->assertDontSee($threadMarker($outgoing), false);
        $this->getJson(route('chat.unread', ['sidebar' => 1, 'inbox' => 1]))->assertOk()
            ->assertJsonPath('total', 3)->assertJsonPath('chatTotal', 1)->assertJsonPath('placeTotal', 2)
            ->assertJsonPath('threads', fn ($html) => str_contains($html, $threadMarker($incoming))
                && str_contains($html, $threadMarker($review)) && ! str_contains($html, $threadMarker($outgoing)));

        $this->get(route('chat.show', $incoming))->assertOk()->assertViewHas('inbox', true)
            ->assertSee('href="'.route('places.mine').'"  aria-current="page"', false);
        $this->get(route('chat.show', ['conversation' => $outgoing, 'inbox' => 1]))
            ->assertOk()->assertViewHas('inbox', false);
        $this->getJson(route('chat.unread'))->assertOk()->assertJsonPath('chatTotal', 0)->assertJsonPath('placeTotal', 1);
        $this->get(route('places.mine'))->assertOk()->assertSeeText('Your Place Chat (2)');
    }
}
