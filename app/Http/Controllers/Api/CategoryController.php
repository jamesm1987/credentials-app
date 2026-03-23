<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\SoftDeletes;
use App\Http\Requests\StoreCategoryRequest;
use App\Http\Requests\UpdateCategoryRequest;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

use App\Http\Resources\CategoryResource;
use App\Models\CredentialCategory;
use Illuminate\Support\Facades\DB;


class CategoryController extends Controller
{

    use SoftDeletes;
    /**
     * Display a listing of the resource.
     */
    public function index(): AnonymousResourceCollection
    {
        return CategoryResource::collection(
            CredentialCategory::with('fieldSchemas')
                ->orderBy('name')
                ->get()
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreCategoryRequest $request): CategoryResource
    {
        $category = DB::transaction(function () use ($request) {
            $category = CredentialCategory::create($request->validated());

            foreach ($request->field_schemas as $schema) {
                $category->fieldSchemas()->create($schema);
            }

            return $category;
        });

        return new CategoryResource($category->load('fieldSchemas'));
    }

    /**
     * Display the specified resource.
     */
    public function show(CredentialCategory $category): CategoryResource
    {
        return new CategoryResource(
            $category->load('fieldSchemas')
        );
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateCategoryRequest $request, $category): CategoryResource
    {
        DB::transaction(function () use ($request, $category) {
            $category->update($request->safe()->except('field_schemas'));

            if ( $request->has('field_schemas') ) {
                $this->syncFieldSchemas($category, $request->field_schemas);
            }
        });

        return new CategoryResource($category->fresh('fieldSchemas'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(CredentialCategory $category): Response
    {
        abort_if(
            $category->credentials()->exists(),
            422,
            'Cannot delete a category that has credentials attached to it.'
        );

        $category->fieldSchemas()->delete();
        $category->delete();

        return response()->noContent();
    }

    private function syncFieldSchemas(CredentialCategory $category, array $schemas): void
    {
        $incoming = collect($schemas)->keyBy('field_key');

        $category->fieldSchemas()
            ->whereNotIn('field_key', $incoming->keys())
            ->delete();

        foreach ($incoming as $key => $schema) {
            $category->fieldSchemas()->updateOrCreate(
                ['field_key' => $key],
                $schema
            );
        }
    }
}
