<?php

namespace Webkul\Sales\Repositories;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;
use Webkul\Core\Eloquent\Repository;
use Webkul\Sales\Contracts\SequenceCounter;

class SequenceCounterRepository extends Repository
{
    /**
     * Specify the model class name.
     */
    public function model(): string
    {
        return SequenceCounter::class;
    }

    /**
     * Reserve the next number of a sequence, never below the floor, in the single statement the database
     * resolves against the unique code, so no concurrent request can reserve the same number.
     */
    public function reserve(string $code, int $floor): int
    {
        return DB::transaction(function () use ($code, $floor): int {
            $this->getModel()->newQuery()->upsert(
                [['code' => $code, 'last_number' => $floor]],
                ['code'],
                ['last_number' => $this->nextNumber($floor)],
            );

            return (int) $this->getModel()->newQuery()->where('code', $code)->value('last_number');
        });
    }

    /**
     * The stored last number plus one, or the floor when that is higher, qualified by its table because
     * PostgreSQL reads a bare column in an upsert as ambiguous between the stored row and the inserted one.
     */
    protected function nextNumber(int $floor): Expression
    {
        $model = $this->getModel();

        $lastNumber = $model->getConnection()->getQueryGrammar()->wrap($model->qualifyColumn('last_number'));

        return DB::raw("GREATEST({$lastNumber} + 1, {$floor})");
    }
}
