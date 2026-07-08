<?php

namespace App\Domain\Faq\Services;

use App\Domain\Faq\Models\Faq;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;

class FaqCatalogService
{
    public function list(array $filters, int $perPage): LengthAwarePaginator
    {
        $query = Faq::query()
            ->orderBy('sort_order')
            ->orderBy('created_at', 'desc');

        $this->applyFilters($query, $filters);

        return $query->paginate($perPage)->withQueryString();
    }

    public function find(Faq $faq): Faq
    {
        return $faq;
    }

    public function create(array $data): Faq
    {
        return $this->find(Faq::create($this->payload($data)));
    }

    public function update(Faq $faq, array $data): Faq
    {
        $faq->update($this->payload($data));

        return $this->find($faq->refresh());
    }

    public function delete(Faq $faq): void
    {
        $faq->delete();
    }

    private function applyFilters(Builder $query, array $filters): void
    {
        if (!empty($filters['category'])) {
            $query->where('category', $filters['category']);
        }

        if (array_key_exists('active', $filters)) {
            $query->where('active', filter_var($filters['active'], FILTER_VALIDATE_BOOLEAN));
        }

        $search = trim((string) ($filters['search'] ?? $filters['q'] ?? ''));

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search): void {
                $query->where('question', 'like', "%{$search}%")
                    ->orWhere('answer', 'like', "%{$search}%");
            });
        }
    }

    private function payload(array $data): array
    {
        return collect($data)
            ->only([
                'question',
                'answer',
                'category',
                'sort_order',
                'active',
            ])
            ->all();
    }
}
