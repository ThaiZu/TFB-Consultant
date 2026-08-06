<?php
namespace App\Consultant\app\Services\Pnl;

use App\Consultant\app\Repositories\Pnl\MonthlyPnlRepository;

class MonthlyPnlService
{
    public function __construct(private MonthlyPnlRepository $repository) {}

    public function getForCurrentScope(string $from, string $to): array
    {
        if (!$this->isRangeValid($from, $to)) {
            return ['from' => $from, 'to' => $to, 'shops' => [], 'error' => 'Nieprawidłowy zakres miesięcy. Maksymalnie 24 miesiące.'];
        }
        return $this->repository->getForScope($from, $to);
    }

    public function isRangeValid(string $from, string $to): bool
    {
        $start = \DateTimeImmutable::createFromFormat('!Y-m', $from);
        $end = \DateTimeImmutable::createFromFormat('!Y-m', $to);
        if ($start === false || $end === false || $start->format('Y-m') !== $from || $end->format('Y-m') !== $to || $end < $start) return false;
        return ((int)$end->format('Y') - (int)$start->format('Y')) * 12 + (int)$end->format('n') - (int)$start->format('n') <= 23;
    }
}
