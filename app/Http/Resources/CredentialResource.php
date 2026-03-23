<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

use App\Http\Resources\CategoryResource;
use App\Http\Resources\EnvironmentResource;
use App\Http\Resources\UserResource;
use App\Models\CredentialField;

class CredentialResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'               => $this->id,
            'label'            => $this->label,
            'notes'            => $this->notes,
            'last_accessed_at' => $this->last_accessed_at?->toISOString(),
            'created_at'       => $this->created_at,

            'category'         => new CategoryResource($this->whenLoaded('category')),
            'environment'      => new EnvironmentResource($this->whenLoaded('environment')),
            'created_by'       => new UserResource($this->whenLoaded('createdBy')),
            
            'fields'           => $this->whenLoaded('fields', fn() => 
                                    $this->fields->mapWithKeys(fn(CredentialField $field) => [
                                        $field->key => [
                                            'value' => $field->is_secret ? null : $field->value_encrypted,
                                            'is_secret' => $field->is_secret,
                                        ]
                                    ])  
                               ),
        ];
    }
}
