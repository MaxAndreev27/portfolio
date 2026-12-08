<?php

use App\Filament\Imports\UserImporter;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::create(['name' => 'admin']));
    $this->actingAs($admin);
});

it('creates users with unique unknown passwords that can be reset', function () {
    $importer = UserImporter::test(['name' => 'Name', 'email' => 'Email']);
    $importer->import(['Name' => 'First user', 'Email' => 'first@example.test'])->assertImported();
    $importer->import(['Name' => 'Second user', 'Email' => 'second@example.test'])->assertImported();
    $first = User::where('email', 'first@example.test')->firstOrFail();
    $second = User::where('email', 'second@example.test')->firstOrFail();

    expect(Hash::check('password123', $first->password))->toBeFalse()
        ->and(Hash::check('password123', $second->password))->toBeFalse()
        ->and($first->password)->not->toBe($second->password);

    auth()->logout();
    Notification::fake();
    $this->post(route('password.email'), ['email' => $first->email])->assertSessionHasNoErrors();
    $token = null;
    Notification::assertSentTo($first, ResetPassword::class, function (ResetPassword $notification) use (&$token): bool {
        $token = $notification->token;

        return true;
    });

    $this->post(route('password.update'), [
        'token' => $token,
        'email' => $first->email,
        'password' => 'A-new-strong-password',
        'password_confirmation' => 'A-new-strong-password',
    ])->assertSessionHasNoErrors();

    expect(Hash::check('A-new-strong-password', $first->fresh()->password))->toBeTrue();
});

it('uses the mapped roles column and preserves roles when it is empty', function () {
    $editor = Role::create(['name' => 'editor']);
    $userRole = Role::create(['name' => 'user']);
    $user = User::factory()->create();
    $user->roles()->attach($editor);
    $oldPassword = $user->password;
    $importer = UserImporter::test(['name' => 'Name', 'email' => 'Email', 'roles_list' => 'Custom roles']);

    $importer->import(['Name' => 'Updated user', 'Email' => $user->email, 'Custom roles' => 'user'])->assertImported();
    expect($user->roles()->pluck('name')->all())->toBe(['user'])
        ->and($user->fresh()->password)->toBe($oldPassword);

    $importer->import(['Name' => 'Updated user', 'Email' => $user->email, 'Custom roles' => ''])->assertImported();
    expect($user->roles()->pluck('name')->all())->toBe(['user'])
        ->and($user->roles()->whereKey($userRole->id)->exists())->toBeTrue();
});

it('rejects unknown roles without partially updating the user', function () {
    $editor = Role::create(['name' => 'editor']);
    $user = User::factory()->create(['name' => 'Original name']);
    $user->roles()->attach($editor);

    UserImporter::test(['name' => 'Name', 'email' => 'Email', 'roles_list' => 'Custom roles'])
        ->import(['Name' => 'Changed name', 'Email' => $user->email, 'Custom roles' => 'editor, missing-role'])
        ->assertHasErrors(['roles_list']);

    expect($user->fresh()->name)->toBe('Original name')
        ->and($user->roles()->pluck('name')->all())->toBe(['editor']);
});

it('imports users and their roles through the Filament action', function () {
    Role::create(['name' => 'editor']);
    $file = UploadedFile::fake()->createWithContent('users.csv', "Name;Email;Roles\nImported user;imported@example.test;editor\n");

    Livewire::test(ListUsers::class)
        ->mountAction(TestAction::make('import')->table())
        ->set('mountedActions.0.data.file', $file)
        ->assertSchemaStateSet(['columnMap.roles_list' => 'Roles'])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    $user = User::where('email', 'imported@example.test')->firstOrFail();
    expect($user->roles()->pluck('name')->all())->toBe(['editor']);
});
