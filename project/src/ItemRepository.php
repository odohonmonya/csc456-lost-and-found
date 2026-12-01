<?php
declare(strict_types=1);

final class ItemRepository
{
    private const SELECT = "
        SELECT i.id, i.reporter_id, i.report_type, i.title, i.public_description, i.private_details,
               i.category_id, c.name AS category_name, c.slug AS category_slug,
               i.location_id, l.name AS location_name, l.slug AS location_slug,
               z.id AS zone_id, z.name AS zone_name, z.slug AS zone_slug,
               i.event_date, i.status, i.resolved_claim_id, i.resolved_at, i.created_at, i.updated_at,
               u.full_name AS reporter_name, u.email AS reporter_email
          FROM items i
          JOIN categories   c ON c.id = i.category_id
          JOIN locations    l ON l.id = i.location_id
          JOIN campus_zones z ON z.id = l.zone_id
          JOIN users        u ON u.id = i.reporter_id";

    public static function search(array $f, int $perPage = 24): array
    {
        $where = [];
        $params = [];

        $scope = ($f['scope'] ?? 'active') === 'resolved' ? 'resolved' : 'active';
        $where[] = $scope === 'resolved' ? "i.status = 'resolved'" : "i.status IN ('open','under_review')";

        if (in_array($f['type'] ?? '', ['lost', 'found'], true)) {
            $where[] = 'i.report_type = ?';
            $params[] = $f['type'];
        }
        foreach (['category' => 'c', 'zone' => 'z', 'location' => 'l'] as $key => $alias) {
            $v = trim((string)($f[$key] ?? ''));
            if ($v === '') {
                continue;
            }
            if (ctype_digit($v)) {
                $where[] = "$alias.id = ?";
                $params[] = (int)$v;
            } else {
                $where[] = "$alias.slug = ?";
                $params[] = $v;
            }
        }
        $q = Validator::text($f['q'] ?? '');
        if ($q !== '') {
            $like = '%' . addcslashes(mb_substr($q, 0, 80), '%_\\') . '%';
            $where[] = '(i.title LIKE ? OR i.public_description LIKE ? OR c.name LIKE ? OR l.name LIKE ?)';
            array_push($params, $like, $like, $like, $like);
        }

        $sqlWhere = ' WHERE ' . implode(' AND ', $where);
        $count = db()->prepare('SELECT COUNT(*) FROM items i
              JOIN categories c ON c.id = i.category_id JOIN locations l ON l.id = i.location_id
              JOIN campus_zones z ON z.id = l.zone_id' . $sqlWhere);
        $count->execute($params);
        $total = (int)$count->fetchColumn();

        $page = max(1, (int)($f['page'] ?? 1));
        $order = $scope === 'resolved' ? 'i.resolved_at DESC' : 'i.event_date DESC, i.id DESC';
        $stmt = db()->prepare(self::SELECT . $sqlWhere . " ORDER BY $order LIMIT ? OFFSET ?");
        $stmt->execute([...$params, $perPage, ($page - 1) * $perPage]);

        return ['items' => $stmt->fetchAll(), 'total' => $total, 'page' => $page, 'perPage' => $perPage];
    }

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE i.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function byReporter(int $userId): array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE i.reporter_id = ? ORDER BY i.created_at DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function canView(array $row, ?array $viewer): bool
    {
        return $row['status'] !== 'withdrawn' || self::isReporterOrAdmin($row, $viewer);
    }

    public static function isReporterOrAdmin(array $row, ?array $viewer): bool
    {
        return $viewer !== null && ((int)$row['reporter_id'] === (int)$viewer['id'] || is_admin($viewer));
    }

    public static function present(array $row, ?array $viewer): array
    {
        $out = [
            'id'          => (int)$row['id'],
            'reference'   => item_ref((int)$row['id']),
            'type'        => $row['report_type'],
            'title'       => $row['title'],
            'description' => $row['public_description'],
            'category'    => ['id' => (int)$row['category_id'], 'name' => $row['category_name'], 'slug' => $row['category_slug']],
            'location'    => ['id' => (int)$row['location_id'], 'name' => $row['location_name'], 'slug' => $row['location_slug']],
            'zone'        => ['id' => (int)$row['zone_id'], 'name' => $row['zone_name'], 'slug' => $row['zone_slug']],
            'eventDate'   => $row['event_date'],
            'status'      => $row['status'],
            'statusLabel' => status_label($row['status']),
            'reportedAt'  => $row['created_at'],
            'resolvedAt'  => $row['resolved_at'],
            'claimable'   => $row['report_type'] === 'found' && in_array($row['status'], ['open', 'under_review'], true),
        ];
        if ($viewer !== null) {
            $out['isMine'] = (int)$row['reporter_id'] === (int)$viewer['id'];
        }
        if (self::isReporterOrAdmin($row, $viewer)) {
            $out['privateDetails'] = $row['private_details'];
        }
        if (is_admin($viewer)) {
            $out['reporter'] = ['id' => (int)$row['reporter_id'], 'name' => $row['reporter_name'], 'email' => $row['reporter_email']];
        }
        return $out;
    }

    public static function create(array $data, int $reporterId): int
    {
        self::assertLookups($data);
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('INSERT INTO items (reporter_id, report_type, title, public_description, private_details,
                                   category_id, location_id, event_date) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$reporterId, $data['report_type'], $data['title'], $data['public_description'],
                $data['private_details'], $data['category_id'], $data['location_id'], $data['event_date']]);
            $id = (int)$pdo->lastInsertId();
            self::log($id, null, 'item', null, 'open', $reporterId, ucfirst($data['report_type']) . ' item reported');
            $pdo->commit();
            return $id;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function update(int $id, array $data, array $user): void
    {
        $row = self::find($id) ?? throw new AppError(404, 'not_found', 'That report does not exist.');
        if (!self::isReporterOrAdmin($row, $user)) {
            throw new AppError(403, 'forbidden', 'You can only edit reports you filed.');
        }
        if ($row['status'] !== 'open' && !is_admin($user)) {
            throw new AppError(409, 'not_editable', 'This report can no longer be edited because a claim is under review or it is closed.');
        }
        if (in_array($row['status'], ['resolved', 'withdrawn'], true)) {
            throw new AppError(409, 'not_editable', 'Closed reports cannot be edited.');
        }
        self::assertLookups($data);
        $stmt = db()->prepare('UPDATE items SET report_type = ?, title = ?, public_description = ?, private_details = ?,
                               category_id = ?, location_id = ?, event_date = ? WHERE id = ?');
        $stmt->execute([$data['report_type'], $data['title'], $data['public_description'], $data['private_details'],
            $data['category_id'], $data['location_id'], $data['event_date'], $id]);
    }

    public static function withdraw(int $id, array $user): void
    {
        self::transition($id, $user, function (array $row) use ($user) {
            if (!self::isReporterOrAdmin($row, $user)) {
                throw new AppError(403, 'forbidden', 'You can only withdraw reports you filed.');
            }
            if ($row['status'] !== 'open') {
                throw new AppError(409, 'invalid_transition', 'Only open reports without pending claims can be withdrawn.');
            }
            return ['withdrawn', 'Withdrawn by ' . (is_admin($user) ? 'security desk' : 'reporter')];
        });
    }

    public static function close(int $id, array $user, string $note): void
    {
        self::transition($id, $user, function (array $row) use ($user, $note) {
            if (!is_admin($user)) {
                throw new AppError(403, 'forbidden', 'Only the security desk can close an item.');
            }
            if ($row['status'] !== 'open') {
                throw new AppError(409, 'invalid_transition', 'Only open items with no pending claims can be closed here. Decide pending claims first.');
            }
            return ['resolved', $note !== '' ? $note : 'Closed by security desk'];
        });
    }

    public static function delete(int $id, array $user): void
    {
        $row = self::find($id) ?? throw new AppError(404, 'not_found', 'That report does not exist.');
        if (!self::isReporterOrAdmin($row, $user)) {
            throw new AppError(403, 'forbidden', 'You can only delete reports you filed.');
        }
        $stmt = db()->prepare('SELECT COUNT(*) FROM claims WHERE item_id = ?');
        $stmt->execute([$id]);
        if ((int)$stmt->fetchColumn() > 0) {
            throw new AppError(409, 'has_claims', 'This report has claims, so it is kept for the record. Withdraw it instead.');
        }
        db()->prepare('DELETE FROM items WHERE id = ?')->execute([$id]);
    }

    public static function history(int $id, ?array $viewer, array $itemRow): array
    {
        $full = self::isReporterOrAdmin($itemRow, $viewer);
        $sql = 'SELECT h.entity, h.claim_id, h.from_status, h.to_status, h.note, h.changed_at, u.role AS actor_role
                  FROM status_history h LEFT JOIN users u ON u.id = h.changed_by
                 WHERE h.item_id = ?' . ($full ? '' : " AND h.entity = 'item'") . ' ORDER BY h.changed_at, h.id';
        $stmt = db()->prepare($sql);
        $stmt->execute([$id]);
        $rows = $stmt->fetchAll();
        if (!is_admin($viewer)) {
            foreach ($rows as &$r) {
                if ($r['entity'] === 'claim') {
                    $r['note'] = null;   // decision notes may echo evidence
                }
            }
        }
        return $rows;
    }

    public static function log(int $itemId, ?int $claimId, string $entity, ?string $from, string $to, ?int $by, ?string $note): void
    {
        db()->prepare('INSERT INTO status_history (item_id, claim_id, entity, from_status, to_status, changed_by, note)
                       VALUES (?, ?, ?, ?, ?, ?, ?)')
            ->execute([$itemId, $claimId, $entity, $from, $to, $by, $note]);
    }

    private static function transition(int $id, array $user, callable $decide): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? FOR UPDATE');
            $stmt->execute([$id]);
            $row = $stmt->fetch() ?: throw new AppError(404, 'not_found', 'That report does not exist.');
            [$to, $note] = $decide($row);
            $pdo->prepare('UPDATE items SET status = ?, resolved_at = IF(? = \'resolved\', NOW(), NULL) WHERE id = ?')
                ->execute([$to, $to, $id]);
            self::log($id, null, 'item', $row['status'], $to, (int)$user['id'], $note);
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    private static function assertLookups(array $data): void
    {
        $errors = [];
        $stmt = db()->prepare('SELECT 1 FROM categories WHERE id = ?');
        $stmt->execute([$data['category_id']]);
        if (!$stmt->fetchColumn()) {
            $errors['category_id'] = 'Choose a category from the list.';
        }
        $stmt = db()->prepare('SELECT 1 FROM locations WHERE id = ?');
        $stmt->execute([$data['location_id']]);
        if (!$stmt->fetchColumn()) {
            $errors['location_id'] = 'Choose a location from the list.';
        }
        if ($errors) {
            throw AppError::validation($errors);
        }
    }
}
