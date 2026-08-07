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

    /**
     * Classement réseau sur PLUSIEURS journées, en une attente réseau.
     *
     * @param string[] $dates 'Y-m-d'
     * @return array<string, array> map date => payload ranking
     */
    public function getNetworkRankingForDates(array $dates): array
    {
        return $this->checklistRepository->getNetworkRankingForDates($dates);
    }

    public function getShopTaskDetails(int $shopId, string $date): array
    {
        return $this->checklistRepository->getShopTaskDetails($shopId, $date);
    }

    public function getChecklistsForShop(int $shopId, string $date): array
    {
        return $this->checklistRepository->getChecklistsForShop($shopId, $date);
    }

    /**
     * Avancement de plusieurs checklists en parallèle.
     *
     * @param int[] $checklistIds
     * @return array<int, array> map id de checklist => avancement
     */
    public function getChecklistProgressMany(int $shopId, array $checklistIds, string $date): array
    {
        return $this->checklistRepository->getChecklistProgressMany($shopId, $checklistIds, $date);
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

    /**
     * Tâches d'une boutique sur plusieurs dates, en une attente réseau.
     * Source de vérité des rapports : même endpoint que l'écran du jour.
     *
     * @param string[] $dates
     * @return array<string, array> map date => liste de tâches
     */
    public function getShopTasksForDates(int $shopId, array $dates): array
    {
        return $this->checklistRepository->getShopTasksForDates($shopId, $dates);
    }

    /**
     * Checklists sur plusieurs dates, en une attente réseau (rapports).
     *
     * @param string[] $dates
     * @return array<string, array> map date => réponse
     */
    public function getChecklistsForDates(int $shopId, array $dates): array
    {
        return $this->checklistRepository->getChecklistsForDates($shopId, $dates);
    }

    /**
     * Avancement de N couples (date, checklist), en une attente réseau.
     *
     * @param array<int, array{date: string, checklist_id: int}> $pairs
     * @return array<string, array> map "date|checklistId" => avancement
     */
    public function getProgressForPairs(int $shopId, array $pairs): array
    {
        return $this->checklistRepository->getProgressForPairs($shopId, $pairs);
    }

    /**
     * Tâches de plusieurs boutiques pour une date, en une attente réseau.
     *
     * @param int[] $shopIds
     * @return array<int, array> map id de boutique => liste de tâches
     */
    public function getTasksForShops(array $shopIds, string $date): array
    {
        return $this->checklistRepository->getTasksForShops($shopIds, $date);
    }

    /**
     * Checklists de plusieurs boutiques pour une date, en une attente réseau.
     *
     * @param int[] $shopIds
     * @return array<int, array> map id de boutique => réponse
     */
    public function getChecklistsForShops(array $shopIds, string $date): array
    {
        return $this->checklistRepository->getChecklistsForShops($shopIds, $date);
    }

    /**
     * Avancement de N couples (boutique, checklist) pour une date.
     *
     * @param array<int, array{shop_id: int, checklist_id: int}> $pairs
     * @return array<string, array> map "shopId|checklistId" => avancement
     */
    public function getProgressForShopChecklists(array $pairs, string $date): array
    {
        return $this->checklistRepository->getProgressForShopChecklists($pairs, $date);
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
