<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContactsPageTest extends TestCase
{
    public function test_guest_can_view_contacts(): void
    {
        $this->get(route('contacts'))
            ->assertOk()
            ->assertViewIs('pages.contacts')
            ->assertSee('support@yabe.example')
            ->assertSee('href="'.route('contacts').'"', false);
    }
}
