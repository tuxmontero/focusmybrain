<?php

namespace App\Focus;

final readonly class Progress
{
    public function __construct(
        public int $done,
        public int $total,
    ) {
        //
    }

    public function percent(): int
    {
        if ($this->total === 0) {
            return 0;
        }

        return (int) round($this->done / $this->total * 100);
    }

    public function isComplete(): bool
    {
        return $this->total > 0 && $this->done === $this->total;
    }

    public function label(): string
    {
        return "{$this->done} de {$this->total}";
    }
}
