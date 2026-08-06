<?php
namespace App\Consultant\app\Services\Checklist;

use App\Consultant\app\Repositories\Checklist\ChecklistRepository;

class ChecklistService
{
    public function __construct(private ChecklistRepository $checklistRepository) {}

    public function getNetworkTasksRanking(string $date): array
    {
        return $this->checklistRepository->getNetworkTasksRanking($date);
    }

    public function getShopTaskDetails(int $shopId, string $date): array
    {
        return $this->checklistRepository->getShopTaskDetails($shopId, $date);
    }

    public function getChecklistsForShop(int $shopId, string $date): array
    {
        return $this->checklistRepository->getChecklistsForShop($shopId, $date);
    }

    public function getChecklistProgress(int $shopId, int $checklistId, string $date): array
    {
        return $this->checklistRepository->getChecklistProgress($shopId, $checklistId, $date);
    }

    public function getChecklistProgressRange(int $shopId, string $from, string $to): array
    {
        if (!$this->isRangeValid($from, $to)) {
            return ['shop_id' => $shopId, 'days' => [], 'error' => 'Nieprawidłowy zakres dat.'];
        }

        return $this->checklistRepository->getChecklistProgressRange($shopId, $from, $to);
    }

    public function isDateValid(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return false;
        return $date <= date('Y-m-d');
    }

    public function isRangeValid(string $from, string $to): bool
    {
        if (!$this->isDateValid($from) || !$this->isDateValid($to) || $from > $to) {
            return false;
        }

        return (strtotime($to) - strtotime($from)) <= 31 * 86400;
    }

    public function submitTaskReview(int $shopId, array $data): array
    {
        if (empty($data['checklist_id']) || empty($data['task_id']) || empty($data['review_date'])) {
            return ['success' => false, 'error' => 'Missing required fields'];
        }
        return $this->checklistRepository->submitTaskReview($shopId, $data);
    }

    public function validateTaskReview(int $shopId, int $reviewId, bool $validated): array
    {
        return $this->checklistRepository->validateTaskReview($shopId, $reviewId, $validated);
    }
}
