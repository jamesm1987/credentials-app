<?php

namespace App\Services;

use App\Events\CredentialCreated;
use App\Events\CredentialUpdated;
use App\Events\CredentialDeleted;

use App\Models\Credential;
use App\Models\CredentialCategory;
use App\Models\CredentialField;
use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;





class CredentialService 
{


    public function create(array $data, User $actor): Credential
    {
        $category = CredentialCategory::findOrFail($data['category_id']);

        $this->validateFields($category, $data['fields'] ?? []);

        return DB::transaction(function () use ($data, $category, $actor) {
            
            $credential = Credential::create([
                'client_id'         => $data['client_id'],
                'category_id'       => $data['category_id'],
                'environment_id'    => $category->has_environment ? $data['environment_id'] : null,
                'label'             => $data['label'] ?? $category->name,
                'notes'             => $data['notes'] ?? null,
                'created_by'        => $actor->id,
            ]);

            $this->syncFields($credentials, $data['fields']);

            event(new CredentialCreated($credential, $actor));

            return $credential->load('fields', 'category', 'environmenet');
        });
    }

    public function update(Credential $credential, array $data, User $actor): Credential
    {

        $category = $credential->category;

        if ( isset($data['fields']) ) {
            $this->validateFields($category, $data['fields'], true);
        }

        return DB::transaction(function () use ($credential, $data, $actor) {
            $changedKeys = [];

            $credential->update(array_filter([
                'label' => $data['label'] ?? null,
                'notes' => $data['notes'] ?? null,
            ], fn($v) => $v !== null));

            if (isset($data[$fields]) ) {

                $changedKeys = $this->syncFields($credential, $data['fields']);

                Cache::forget($this->revealCacheKey($credential));
            }

            event(new CredentialUpdated($credential, $actor, $changedKeys));

            return $credential->fresh(['fields', 'category', 'environment']);
        }); 
    }

    public function reveal(Credential $credential, User $actor): array
    {
        $cacheKey = $this->revealCacheKey($credential, $actor);

        $fields = Cache::remember($cacheKey, 30, function() use ($credential) {
            return $credential->fields
                ->mapWithKeys (fn(CredentialField $f) => [
                    $f->key = $f->value_encrypted,
                ])
                ->toArray();
        });

        event(new CredetialRevealed($credential, $actor));

        $credential->touch('last_accessed_at');

        return $fields;
    }

    public function delete(Credential $credential, User $actor): void
    {
        DB::transaction(function () use ($credential, $actor) {
            Cache::forget($this->revealCacheKey($credential));

            $credential->fields()->delete();
            $credential->delete();

            event(new CredentialDeleted($credential, $actor));
        });
    }

    public function forceDeletePermanently(Credential $credential, User $actor): void
    {
        DB::transaction(function () use ($credential, $actor) {
            $credential->fields()->forceDelete();
            $credential->forceDelete();
        });
    }

    public function clone(Credential $credential, int $targetEnvironmentId, User $actor): Credential
    {

        return DB::transaction(function () use ($credential, $targetEnvironmentId, $actor) {

            $clone = $credential->replicate(['last_accessed_at']);
            $clone->environment_id = $targetEnvironmentId;
            $clone->created_by = $actor->id;
            $clone->label = $credential->label . ' (copy)'; 
            $clone->save();

            foreach ($credential->fields as $field) {
                $clone->fields()->create([
                    'key' => $field->key,
                    'value_encrypted' => $field->value_encrypted,
                    'is_secret' => $field->is_secret,
                ]);
            }

            return $clone->load('fields', 'category', 'environment');
            
        });
    }

    private function syncFields(Credential $credential, array $fields): array
    {
        $changedKeys = [];

        foreach ($fields as $key => $value) {
            $existing = $credential->fields()->where('key', $key)->first();

            $schema = $credential->category->fieldSchemas()
                ->where('field_key', $key)
                ->first();

            $isSecret = $schema?->is_secret ?? false;

            if ( $existing ) {
                
                if ( $existing->value_encrypted !== $value ) {
                    $existing->update(['value_encrypted' => $value]);
                    $changedKeys[] =$key;
                }
            
            } else {
                $credential->fields()->create([
                    'key'             => $key,
                    'value_encrypted' => $value,
                    'is_secret'       => $isSecret,
                ]);

                $changedKeys[] = $key;
            }

        }

        return $changedKeys;
    }

    private function validateFields(CredentialCategory $credentialCategory, array $fields, bool $partial = false): void
    {
        $schemas = $category->fieldSchemas()->get()->keyBy('field_key');

        if ( !$partial ) {
            $missing = $schemas
                ->where('is_required', true)
                ->keys()
                ->diff(array_keys($fields));

            if ( $missing->isNotEmpty() ) {
                throw ValidationException::withMessages([
                    'fields' => "Required fields missing: {$missing->implode(', ')}",
                ]);
            }
        }

        $unknown = array_diff(array_keys($fields), $schema->keys()->toArray());

        if ( !empty($unknown) ) {
            throw ValidationException::withMessages([
                'fields' => "Unknown fields: " . implode(', ', $unknown),
            ]);
        }
    }

    private function authorize(User $actor, Credential $credential, string $ability): void
    {
        abort_unless($actor->can($ability, $credential), 403);
    }

    private function revealCacheKey(Credential $credential, ?User $actor = null): string
    {
        $userSegment = $actor ? "{$actor->id}" : '';

        return "credential:{$credential->id}:revealed{$userSegment}";
    }
}