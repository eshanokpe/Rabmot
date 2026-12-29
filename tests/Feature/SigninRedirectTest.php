<?php

namespace Tests\Feature;

use Tests\TestCase;

class SigninRedirectTest extends TestCase
{
    public function test_signin_leads_to_the_customer_login_form()
    {
        $this->get('/signin')->assertRedirect('/login');

        $this->followingRedirects()->get('/signin')->assertOk()
            ->assertSee('action="'.route('login').'"', false)
            ->assertSee('type="password"', false);
    }
}
