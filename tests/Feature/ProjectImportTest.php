<?php

use App\Filament\Resources\Projects\Pages\ListProjects;
use App\Models\Project;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

beforeEach(function () {
    $user = User::factory()->create();
    $user->roles()->attach(Role::create(['name' => 'admin']));
    $this->actingAs($user);
});

it('imports CSV files with project descriptions', function (string $description, string $mimeType) {
    $csv = "\xEF\xBB\xBFTitle;Slug;Description\n".
        'Example project;example-project;"'.str_replace('"', '""', $description)."\"\n";
    $file = UploadedFile::fake()->createWithContent('projects.csv', $csv)->mimeType($mimeType);

    expect((new finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath()))->toBe($mimeType);

    Livewire::test(ListProjects::class)
        ->mountAction(TestAction::make('import')->table())
        ->set('mountedActions.0.data.file', $file)
        ->assertHasNoFormErrors()
        ->assertSchemaStateSet([
            'columnMap.title' => 'Title',
            'columnMap.slug' => 'Slug',
            'columnMap.description' => 'Description',
        ])
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(Project::where('slug', 'example-project')->value('description'))->toBe($description);
})->with([
    'HTML' => [str_repeat('<h1>Project description</h1><p>Example</p><a href="https://example.com">Link</a>', 20), 'text/html'],
    'plain text' => ['A plain project description.', 'text/plain'],
]);

it('still rejects non-CSV file extensions', function () {
    $file = UploadedFile::fake()->createWithContent('projects.html', '<p>Not a CSV file</p>');

    Livewire::test(ListProjects::class)
        ->mountAction(TestAction::make('import')->table())
        ->fillForm(['file' => $file])
        ->assertHasFormErrors(['file' => fn ($rules, $messages) => str_contains($messages[0], 'extensions: csv, txt')]);
});

it('rejects binary files renamed to CSV', function () {
    $file = UploadedFile::fake()->createWithContent('projects.csv', "%PDF-1.4\nNot a CSV\n")
        ->mimeType('application/pdf');

    Livewire::test(ListProjects::class)
        ->mountAction(TestAction::make('import')->table())
        ->fillForm(['file' => $file])
        ->assertHasFormErrors(['file' => fn ($rules, $messages) => str_contains($messages[0], 'file of type')]);
});
