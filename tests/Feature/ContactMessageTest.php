<?php

namespace Tests\Feature;

use App\Models\ContactMessage;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Visitors send messages from the Contact Us page; administrators read and
 * follow them up from the backend inbox.
 */
class ContactMessageTest extends TestCase
{
    use RefreshDatabase;

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Jane Wanjiru',
            'email' => 'jane@example.com',
            'phone' => '+254 712 345 678',
            'organization' => 'Youth Forum',
            'subject' => 'Partnership',
            'message' => 'We would like to partner with you on voter education.',
            'company_website' => '',
            '_load_time' => (string) (now()->getPreciseTimestamp(3) - 10_000),
        ], $overrides);
    }

    private function admin(): User
    {
        return User::factory()->create(['role' => 'admin', 'role_id' => Role::idFor(Role::SUPERADMIN)]);
    }

    private function message(array $attributes = []): ContactMessage
    {
        return ContactMessage::create(array_merge([
            'name' => 'Peter Otieno',
            'email' => 'peter@example.com',
            'phone' => '0700111222',
            'subject' => 'Question',
            'message' => 'How do I register as an aspirant on the site?',
        ], $attributes));
    }

    public function test_contact_page_shows_the_message_form(): void
    {
        $this->get(route('contact.public'))
            ->assertOk()
            ->assertSee('id="contact-form"', false)
            ->assertSee(route('contact.public.store'), false);
    }

    public function test_visitor_can_send_a_message(): void
    {
        $this->post(route('contact.public.store'), $this->payload())
            ->assertRedirect(route('contact.public').'#contact-form')
            ->assertSessionHas('contact_success');

        $message = ContactMessage::sole();
        $this->assertSame('Jane Wanjiru', $message->name);
        $this->assertSame('+254 712 345 678', $message->phone);
        $this->assertSame('new', $message->status);
        $this->assertNull($message->user_id);
    }

    public function test_signed_in_user_is_linked_to_the_message(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('contact.public.store'), $this->payload());

        $this->assertSame($user->id, ContactMessage::sole()->user_id);
    }

    public function test_message_requires_contact_details_and_text(): void
    {
        $this->post(route('contact.public.store'), $this->payload(['name' => '', 'email' => 'nope', 'phone' => 'abc', 'message' => 'short']))
            ->assertSessionHasErrors(['name', 'email', 'phone', 'message']);

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_honeypot_and_instant_submissions_are_rejected(): void
    {
        $this->post(route('contact.public.store'), $this->payload(['company_website' => 'http://spam.test']))
            ->assertSessionHasErrors('message');

        $this->post(route('contact.public.store'), $this->payload(['_load_time' => (string) now()->getPreciseTimestamp(3)]))
            ->assertSessionHasErrors('message');

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_admin_sees_inbox_and_opening_marks_message_read(): void
    {
        $message = $this->message();
        $this->message(['name' => 'Old Archived', 'status' => 'archived']);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('contact-messages.index'))
            ->assertOk()
            ->assertSee('Peter Otieno')
            ->assertDontSee('Old Archived');

        $this->actingAs($admin)->get(route('contact-messages.index', ['status' => 'archived']))
            ->assertOk()
            ->assertSee('Old Archived');

        $this->actingAs($admin)->get(route('contact-messages.show', $message))
            ->assertOk()
            ->assertSee('How do I register as an aspirant on the site?')
            ->assertSee('mailto:peter@example.com', false);

        $this->assertSame('read', $message->fresh()->status);
        $this->assertNotNull($message->fresh()->read_at);
    }

    public function test_admin_can_update_and_delete_a_message(): void
    {
        $message = $this->message();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('contact-messages.update', $message), ['status' => 'archived', 'admin_note' => 'Called back'])
            ->assertRedirect();

        $message->refresh();
        $this->assertSame('archived', $message->status);
        $this->assertSame('Called back', $message->admin_note);
        $this->assertSame($admin->id, $message->handled_by);

        $this->actingAs($admin)->delete(route('contact-messages.destroy', $message))
            ->assertRedirect(route('contact-messages.index'));

        $this->assertSame(0, ContactMessage::count());
    }

    public function test_regular_users_cannot_open_the_inbox(): void
    {
        $message = $this->message();
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('contact-messages.index'))->assertRedirect();
        $this->actingAs($user)->delete(route('contact-messages.destroy', $message));

        $this->assertSame(1, ContactMessage::count());
    }
}
