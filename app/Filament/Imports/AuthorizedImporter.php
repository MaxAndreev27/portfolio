<?php

namespace App\Filament\Imports;

use Filament\Actions\Imports\Exceptions\RowImportFailedException;
use Filament\Actions\Imports\Importer;
use Illuminate\Support\Facades\Gate;
use LogicException;

abstract class AuthorizedImporter extends Importer
{
    protected function beforeFill(): void
    {
        $record = $this->record;

        if (! $record) {
            throw new LogicException('An import record must be resolved before authorization.');
        }

        $ability = $record->exists ? 'update' : 'create';
        $target = $record->exists ? $record : $record::class;

        if (Gate::denies($ability, $target)) {
            throw new RowImportFailedException('You are not authorized to import this record.');
        }
    }
}
