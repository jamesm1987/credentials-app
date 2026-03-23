<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class CredentialRevealResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'     => $this->id,
            'label'  => $this->label,
            'fields' => $this->whenLoaded('fields', fn() =>
                $this->fields->mapWithKeys(fn(CredentialField $field) => [
                    $field->key => [
                        'value' => $field->value_encrypted,
                        'is_secret' => $field->is_secret,
                    ]
                ])
            )
        ];
    }
}
