<?php

use App\Filament\Imports\ProjectImporter;
use App\Filament\Imports\RoleImporter;
use App\Filament\Imports\UserImporter;
use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;

it('restricts import actions to users allowed to create records', function () {
    $reader = User::factory()->create();
    $reader->roles()->attach(Role::create(['name' => 'user']));
    $this->actingAs($reader);

    Livewire::test(ListProjects::class)
        ->assertActionHidden(TestAction::make('import')->table());

    $editor = User::factory()->create();
    $editor->roles()->attach(Role::create(['name' => 'editor']));
    $this->actingAs($editor);

    Livewire::test(ListProjects::class)
        ->assertActionVisible(TestAction::make('import')->table());
    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('import')->table());
    Livewire::test(ListRoles::class)
        ->assertActionHidden(TestAction::make('import')->table());
});

it('prevents a read-only user from editing projects through table columns', function () {
    $reader = User::factory()->create();
    $reader->roles()->attach(Role::create(['name' => 'user']));
    $this->actingAs($reader);

    $project = Project::create([
        'title' => 'Test project',
        'slug' => 'test-project',
        'description' => 'Test description',
        'is_featured' => false,
        'order' => 5,
    ]);

    Livewire::test(ListProjects::class)
        ->call('updateTableColumnState', 'is_featured', (string) $project->getKey(), true)
        ->call('updateTableColumnState', 'order', (string) $project->getKey(), '10');

    expect($project->fresh()->is_featured)->toBeFalse()
        ->and($project->fresh()->order)->toBe(5);
});

it('allows an editor to change project table columns', function () {
    $editor = User::factory()->create();
    $editor->roles()->attach(Role::create(['name' => 'editor']));
    $this->actingAs($editor);
    $project = Project::create([
        'title' => 'Test project',
        'slug' => 'test-project',
        'description' => 'Test description',
        'is_featured' => false,
        'order' => 5,
    ]);

    Livewire::test(ListProjects::class)
        ->call('updateTableColumnState', 'is_featured', (string) $project->getKey(), true)
        ->call('updateTableColumnState', 'order', (string) $project->getKey(), '10');

    expect($project->fresh()->is_featured)->toBeTrue()
        ->and($project->fresh()->order)->toBe(10);
});

it('checks update authorization for each imported record', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::create(['name' => 'admin']));
    $this->actingAs($admin);

    $project = Project::create(['title' => 'Test project', 'slug' => 'test-project', 'description' => 'Original']);
    $target = User::factory()->create(['name' => 'Original name']);
    $role = Role::create(['name' => 'test-role', 'display_name' => 'Original']);

    Gate::before(fn (User $user, string $ability, array $arguments) => $ability === 'update' && ($arguments[0] ?? null) instanceof Model ? false : null);

    ProjectImporter::test(['title' => 'title', 'slug' => 'slug', 'description' => 'description'])
        ->import(['title' => 'Updated project', 'slug' => $project->slug, 'description' => 'Changed'])
        ->assertHasRowFailure('You are not authorized to import this record.');
    UserImporter::test(['name' => 'name', 'email' => 'email'])
        ->import(['name' => 'Changed name', 'email' => $target->email])
        ->assertHasRowFailure('You are not authorized to import this record.');
    RoleImporter::test(['name' => 'name', 'display_name' => 'display_name', 'description' => 'description'])
        ->import(['name' => $role->name, 'display_name' => 'Changed', 'description' => 'Test'])
        ->assertHasRowFailure('You are not authorized to import this record.');

    expect($project->fresh()->description)->toBe('Original')
        ->and($target->fresh()->name)->toBe('Original name')
        ->and($role->fresh()->display_name)->toBe('Original');
});

it('checks create authorization for imported records even if the action is bypassed', function () {
    $reader = User::factory()->create();
    $reader->roles()->attach(Role::create(['name' => 'user']));
    $this->actingAs($reader);

    ProjectImporter::test(['title' => 'title', 'slug' => 'slug', 'description' => 'description'])
        ->import(['title' => 'New project', 'slug' => 'new-project', 'description' => 'Test'])
        ->assertHasRowFailure('You are not authorized to import this record.');
    expect(Project::where('slug', 'new-project')->exists())->toBeFalse();

    $editor = User::factory()->create();
    $editor->roles()->attach(Role::create(['name' => 'editor']));
    $this->actingAs($editor);

    UserImporter::test(['name' => 'name', 'email' => 'email'])
        ->import(['name' => 'New user', 'email' => 'new@example.test'])
        ->assertHasRowFailure('You are not authorized to import this record.');
    RoleImporter::test(['name' => 'name', 'display_name' => 'display_name', 'description' => 'description'])
        ->import(['name' => 'new-role', 'display_name' => 'New role', 'description' => 'Test'])
        ->assertHasRowFailure('You are not authorized to import this record.');
    expect(User::where('email', 'new@example.test')->exists())->toBeFalse()
        ->and(Role::where('name', 'new-role')->exists())->toBeFalse();
});

it('does not save modified read-only verification timestamps', function () {
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::create(['name' => 'admin']));
    $target = User::factory()->create(['email_verified_at' => null, 'two_factor_confirmed_at' => null]);
    $this->actingAs($admin);

    Livewire::test(EditUser::class, ['record' => $target->getRouteKey()])
        ->fillForm([
            'name' => 'Updated name',
            'email_verified_at' => '2025-01-01 10:00:00',
            'two_factor_confirmed_at' => '2025-01-01 10:00:00',
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($target->fresh()->name)->toBe('Updated name')
        ->and($target->fresh()->email_verified_at)->toBeNull()
        ->and($target->fresh()->two_factor_confirmed_at)->toBeNull();
});
