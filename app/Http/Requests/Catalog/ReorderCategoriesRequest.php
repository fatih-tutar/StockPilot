<?php

namespace App\Http\Requests\Catalog;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ReorderCategoriesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('reorder', Category::class) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'root_id' => [
                'nullable',
                'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id')->whereNull('deleted_at'),
            ],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'distinct'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'ids.required' => 'Sıralanacak kategoriler gerekli.',
            'ids.min' => 'Sıralanacak kategoriler gerekli.',
            'root_id.exists' => 'Ana kategori bulunamadı.',
        ];
    }

    /**
     * @return list<callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $rootId = $this->filled('root_id') ? $this->integer('root_id') : null;

                if ($rootId !== null && Category::query()->whereKey($rootId)->whereNull('parent_id')->doesntExist()) {
                    $validator->errors()->add('root_id', 'Ana kategori bulunamadı.');

                    return;
                }

                $expected = $this->expectedIds($rootId);
                $given = collect($this->input('ids'))
                    ->map(fn (mixed $id): int => (int) $id)
                    ->sort()
                    ->values();

                if ($expected->sort()->values()->all() !== $given->all()) {
                    $validator->errors()->add('ids', 'Sıralanacak kategoriler eksik veya geçersiz.');
                }
            },
        ];
    }

    /**
     * @return Collection<int, int>
     */
    private function expectedIds(?int $rootId): Collection
    {
        $categories = Category::query()->get(['id', 'parent_id']);

        if ($rootId === null) {
            return $categories
                ->whereNull('parent_id')
                ->pluck('id')
                ->map(fn (mixed $id): int => (int) $id)
                ->values();
        }

        $byParent = $categories->groupBy(fn (Category $category) => $category->parent_id ?? 0);
        $ids = collect();
        $queue = [$rootId];

        while ($queue !== []) {
            $parentId = array_shift($queue);

            foreach ($byParent->get($parentId, collect()) as $child) {
                $ids->push((int) $child->id);
                $queue[] = (int) $child->id;
            }
        }

        return $ids->values();
    }
}
