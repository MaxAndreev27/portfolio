<?php

use App\Filament\Pages\ManageHome;
use App\Filament\Resources\Projects\Pages\CreateProject;
use App\Models\HomeSettings;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('stores different project images without filename collisions', function () {
    Storage::fake('public');
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::create(['name' => 'admin']));
    $this->actingAs($admin);

    foreach (['first', 'second'] as $slug) {
        Livewire::test(CreateProject::class)
            ->fillForm([
                'title' => 'Same project title',
                'slug' => $slug,
                'description' => 'Project description',
                'image' => UploadedFile::fake()->image('cover.jpg'),
            ])
            ->call('create')
            ->assertHasNoFormErrors();
    }

    $first = Project::where('slug', 'first')->firstOrFail()->image;
    $second = Project::where('slug', 'second')->firstOrFail()->image;

    expect($first)->not->toBe($second);
    Storage::disk('public')->assertExists([$first, $second]);
});

it('stores a replacement hero image under a different filename', function () {
    Storage::fake('public');
    $admin = User::factory()->create();
    $admin->roles()->attach(Role::create(['name' => 'admin']));
    $this->actingAs($admin);
    HomeSettings::create(['hero_title' => ['en' => 'Title', 'uk' => 'Title']]);

    Livewire::test(ManageHome::class)
        ->set('data.hero_image', [])
        ->set('data.hero_image', UploadedFile::fake()->image('avatar.jpg'))
        ->call('save')
        ->assertHasNoFormErrors();
    $first = HomeSettings::firstOrFail()->hero_image;
    Storage::disk('public')->assertExists($first);

    Livewire::test(ManageHome::class)
        ->set('data.hero_image', [])
        ->set('data.hero_image', UploadedFile::fake()->image('avatar.jpg'))
        ->call('save')
        ->assertHasNoFormErrors();
    $second = HomeSettings::firstOrFail()->hero_image;

    expect($first)->not->toBeNull()->not->toBe($second);
    Storage::disk('public')->assertExists($second);
    Storage::disk('public')->assertMissing($first);
});
