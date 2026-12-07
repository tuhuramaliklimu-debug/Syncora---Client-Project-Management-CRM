<?php
// app/helpers/PaginatedList.php — Server-side pagination for model list queries.
// The using class defines PER_PAGE and a PDO $db.

trait PaginatedList {
    /**
     * Runs "SELECT $select $from ORDER BY $order" for one page (1-based); page 0 returns every row
     * (Kanban boards). A page past the end is clamped to the last page.
     * Returns ['rows', 'total', 'page', 'pages', 'per'].
     */
    private function paginate(string $select, string $from, string $order, array $params, int $page): array {
        $limit = '';
        if ($page > 0) {
            $count = $this->db->prepare("SELECT COUNT(*) $from");
            $count->execute($params);
            $total = (int)$count->fetchColumn();
            $page  = min($page, max(1, (int)ceil($total / self::PER_PAGE)));
            $limit = ' LIMIT ' . self::PER_PAGE . ' OFFSET ' . (($page - 1) * self::PER_PAGE);
        }

        $stmt = $this->db->prepare("SELECT $select $from ORDER BY $order$limit");
        $stmt->execute($params);
        $rows  = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $total = $total ?? count($rows);

        return [
            'rows'  => $rows,
            'total' => $total,
            'page'  => max(1, $page),
            'pages' => max(1, (int)ceil($total / self::PER_PAGE)),
            'per'   => self::PER_PAGE,
        ];
    }
}
