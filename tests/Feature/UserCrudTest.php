<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserCrudTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_index_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->get(route('user.index'));

        $response->assertStatus(200);
        $response->assertSee($user->name);
        $response->assertSee($user->email);
    }

    public function test_user_create_screen_can_be_rendered(): void
    {
        $response = $this->get(route('user.create'));

        $response->assertStatus(200);
        $response->assertSee('name="name"', false);
        $response->assertSee('name="email"', false);
        $response->assertSee('name="password"', false);
        $response->assertSee('name="password_confirmation"', false);
    }

    public function test_user_can_be_stored(): void
    {
        $response = $this->post(route('user.store'), [
            'name' => 'John Doe',
            'email' => 'johndoe@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertRedirect(route('user.index'));
        $this->assertDatabaseHas('users', [
            'name' => 'John Doe',
            'email' => 'johndoe@example.com',
        ]);

        $user = User::where('email', 'johndoe@example.com')->first();
        $this->assertTrue(Hash::check('secret123', $user->password));
    }

    public function test_user_store_validation_fails_on_empty_data(): void
    {
        $response = $this->post(route('user.store'), []);

        $response->assertSessionHasErrors(['name', 'email', 'password']);
    }

    public function test_user_store_validation_fails_on_duplicate_email(): void
    {
        User::factory()->create(['email' => 'existing@example.com']);

        $response = $this->post(route('user.store'), [
            'name' => 'John Doe',
            'email' => 'existing@example.com',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ]);

        $response->assertSessionHasErrors(['email']);
    }

    public function test_user_store_validation_fails_on_unconfirmed_or_short_password(): void
    {
        $response = $this->post(route('user.store'), [
            'name' => 'John Doe',
            'email' => 'john@example.com',
            'password' => 'short',
            'password_confirmation' => 'different',
        ]);

        $response->assertSessionHasErrors(['password']);
    }

    public function test_user_edit_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $response = $this->get(route('user.edit', $user->id));

        $response->assertStatus(200);
        $response->assertSee($user->name);
        $response->assertSee($user->email);
    }

    public function test_user_can_be_updated_without_changing_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword123'),
        ]);

        $response = $this->put(route('user.update', $user->id), [
            'name' => 'Jane Doe',
            'email' => $user->email,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect(route('user.index'));
        $user->refresh();

        $this->assertSame('Jane Doe', $user->name);
        $this->assertTrue(Hash::check('oldpassword123', $user->password));
    }

    public function test_user_can_be_updated_with_new_password(): void
    {
        $user = User::factory()->create([
            'password' => Hash::make('oldpassword'),
        ]);

        $response = $this->put(route('user.update', $user->id), [
            'name' => 'Jane Doe',
            'email' => 'janedoe@example.com',
            'password' => 'newpassword123',
            'password_confirmation' => 'newpassword123',
        ]);

        $response->assertRedirect(route('user.index'));
        $user->refresh();

        $this->assertSame('Jane Doe', $user->name);
        $this->assertSame('janedoe@example.com', $user->email);
        $this->assertTrue(Hash::check('newpassword123', $user->password));
    }

    public function test_user_can_be_deleted(): void
    {
        $user = User::factory()->create();

        $response = $this->delete(route('user.destroy', $user->id));

        $response->assertRedirect(route('user.index'));
        $this->assertDatabaseMissing('users', [
            'id' => $user->id,
        ]);
    }
}
