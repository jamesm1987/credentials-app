<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CategoryResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'name'            => $this->name,
            'has_environment' => $this->has_environment,
            'field_schemas'   => $this->whenLoaded('fieldSchemas', fn() =>
                $this->fieldSchemas
                    ->map(fn($schema) => [
                        'key'         => $schema->field_key,
                        'label'       => $schema->label,
                        'input_type'  => $schema->input_type,
                        'is_required' => $schema->is_required,
                        'is_secret'   => $schema->is_secret,

                    ])
                    ->values()
            ),
        ];
    }
}
