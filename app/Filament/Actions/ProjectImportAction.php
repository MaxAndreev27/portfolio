<?php

namespace App\Filament\Actions;

use Filament\Actions\ImportAction;
use Filament\Forms\Components\FileUpload;

class ProjectImportAction extends ImportAction
{
    protected function setUp(): void
    {
        parent::setUp();

        $schema = $this->schema;

        $this->schema(function () use ($schema): array {
            $components = $this->evaluate($schema);

            foreach ($components as $component) {
                if ($component instanceof FileUpload && $component->getName() === 'file') {
                    // CSV exports containing HTML descriptions may be detected as text/html.
                    $component->acceptedFileTypes([
                        ...$component->getAcceptedFileTypes(),
                        'text/html',
                    ]);
                }
            }

            return $components;
        });
    }
}
