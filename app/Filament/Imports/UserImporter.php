<?php

namespace App\Filament\Imports;

use App\Models\Role;
use App\Models\User;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserImporter extends AuthorizedImporter
{
    protected static ?string $model = User::class;

    /** @var array<int, int>|null */
    private ?array $roleIds = null;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['required']),

            ImportColumn::make('email')
                ->helperText('New users must set their password through password recovery.')
                ->requiredMapping()
                ->rules(['required', 'email']),

            ImportColumn::make('roles_list')
                ->label('Roles')
                ->helperText('Comma-separated existing roles. Leave blank to keep current roles.')
                ->fillRecordUsing(fn () => null),
        ];
    }

    public function resolveRecord(): ?User
    {
        $user = User::firstOrNew([
            'email' => $this->data['email'],
        ]);

        if (! $user->exists) {
            $user->password = Hash::make(Str::random(64));
        }

        return $user;
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Your user import has completed and '.Number::format($import->successful_rows).' '.str('row')->plural($import->successful_rows).' imported.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' '.Number::format($failedRowsCount).' '.str('row')->plural($failedRowsCount).' failed to import.';
        }

        return $body;
    }

    protected function beforeFill(): void
    {
        parent::beforeFill();

        $this->roleIds = null;

        if (blank($this->columnMap['roles_list'] ?? null) || blank($this->data['roles_list'] ?? null)) {
            return;
        }

        $roleNames = collect(explode(',', $this->data['roles_list']))
            ->map(fn (string $name): string => trim($name))
            ->filter()
            ->unique()
            ->values()
            ->all();

        if ($roleNames === []) {
            return;
        }

        $roles = Role::whereIn('name', $roleNames)->pluck('id', 'name');
        $unknownRoles = array_diff($roleNames, $roles->keys()->all());

        if ($unknownRoles !== []) {
            throw ValidationException::withMessages([
                'roles_list' => 'Unknown roles: '.implode(', ', $unknownRoles),
            ]);
        }

        $this->roleIds = $roles->values()->all();
    }

    public function saveRecord(): void
    {
        DB::transaction(function (): void {
            parent::saveRecord();

            if ($this->roleIds !== null) {
                $this->record->roles()->sync($this->roleIds);
            }
        });
    }
}
