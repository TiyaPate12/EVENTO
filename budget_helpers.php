<?php

if (!function_exists('normalizeBudgetSummary')) {
    function normalizeBudgetSummary(array $row): array
    {
        $budgetId = isset($row['budget_id']) ? (int)$row['budget_id'] : 0;
        $totalBudget = (float)($row['total_budget'] ?? 0);
        $bookingTotal = (float)($row['booking_total'] ?? 0);
        $expenseTotal = (float)($row['expense_total'] ?? 0);
        $totalSpent = $bookingTotal + $expenseTotal;
        $remaining = $totalBudget - $totalSpent;

        return [
            'budget_id' => $budgetId,
            'total_budget' => $totalBudget,
            'booking_total' => $bookingTotal,
            'expense_total' => $expenseTotal,
            'total_spent' => $totalSpent,
            'remaining' => $remaining,
            'over_budget' => max(0, $totalSpent - $totalBudget),
            'budget_pct' => $totalBudget > 0 ? min(100, round(($totalSpent / $totalBudget) * 100)) : 0,
        ];
    }
}

if (!function_exists('getEventBudgetSummary')) {
    function getEventBudgetSummary(PDO $pdo, int $eventId): array
    {
        if ($eventId <= 0) {
            return normalizeBudgetSummary([]);
        }

        $stmt = $pdo->prepare("
            SELECT
                bg.budget_id,
                COALESCE(bg.total_budget, 0) AS total_budget,
                COALESCE((
                    SELECT SUM(b.amount)
                    FROM bookings b
                    WHERE b.event_id = e.event_id
                      AND b.booking_status != 'Cancelled'
                ), 0) AS booking_total,
                COALESCE((
                    SELECT SUM(ex.amount)
                    FROM expenses ex
                    WHERE ex.budget_id = bg.budget_id
                ), 0) AS expense_total
            FROM events e
            LEFT JOIN budgets bg ON bg.event_id = e.event_id
            WHERE e.event_id = ?
            LIMIT 1
        ");
        $stmt->execute([$eventId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return normalizeBudgetSummary($row);
    }
}

if (!function_exists('getUserBudgetSummary')) {
    function getUserBudgetSummary(PDO $pdo, int $userId): array
    {
        if ($userId <= 0) {
            return normalizeBudgetSummary([]);
        }

        $stmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(bg.total_budget), 0) AS total_budget,
                COALESCE((
                    SELECT SUM(b.amount)
                    FROM bookings b
                    JOIN events e1 ON e1.event_id = b.event_id
                    WHERE e1.user_id = ?
                      AND b.booking_status != 'Cancelled'
                ), 0) AS booking_total,
                COALESCE((
                    SELECT SUM(ex.amount)
                    FROM expenses ex
                    JOIN budgets bg1 ON bg1.budget_id = ex.budget_id
                    JOIN events e2 ON e2.event_id = bg1.event_id
                    WHERE e2.user_id = ?
                ), 0) AS expense_total
            FROM events e
            LEFT JOIN budgets bg ON bg.event_id = e.event_id
            WHERE e.user_id = ?
        ");
        $stmt->execute([$userId, $userId, $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC) ?: [];

        return normalizeBudgetSummary($row);
    }
}

if (!function_exists('getUserEventBudgetSummaries')) {
    function getUserEventBudgetSummaries(PDO $pdo, int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $stmt = $pdo->prepare("
            SELECT
                e.event_id,
                e.event_date,
                e.location,
                ec.category_name,
                bg.budget_id,
                COALESCE(bg.total_budget, 0) AS total_budget,
                COALESCE((
                    SELECT SUM(b.amount)
                    FROM bookings b
                    WHERE b.event_id = e.event_id
                      AND b.booking_status != 'Cancelled'
                ), 0) AS booking_total,
                COALESCE((
                    SELECT SUM(ex.amount)
                    FROM expenses ex
                    WHERE ex.budget_id = bg.budget_id
                ), 0) AS expense_total
            FROM events e
            JOIN event_categories ec ON ec.category_id = e.category_id
            LEFT JOIN budgets bg ON bg.event_id = e.event_id
            WHERE e.user_id = ?
            ORDER BY e.event_date DESC, e.event_id DESC
        ");
        $stmt->execute([$userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

        foreach ($rows as &$row) {
            $row = array_merge($row, normalizeBudgetSummary($row));
        }
        unset($row);

        return $rows;
    }
}
