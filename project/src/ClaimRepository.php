<?php
declare(strict_types=1);

final class ClaimRepository
{
    private const SELECT = "
        SELECT cl.id, cl.item_id, cl.claimant_id, cl.ownership_evidence, cl.status, cl.decided_by,
               cl.decision_note, cl.decided_at, cl.created_at,
               i.title AS item_title, i.status AS item_status, i.report_type, i.private_details AS item_private_details,
               i.reporter_id, l.name AS location_name, c.name AS category_name,
               u.full_name AS claimant_name, u.email AS claimant_email
          FROM claims cl
          JOIN items      i ON i.id = cl.item_id
          JOIN locations  l ON l.id = i.location_id
          JOIN categories c ON c.id = i.category_id
          JOIN users      u ON u.id = cl.claimant_id";

    public static function find(int $id): ?array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE cl.id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function mine(int $userId): array
    {
        $stmt = db()->prepare(self::SELECT . ' WHERE cl.claimant_id = ? ORDER BY cl.created_at DESC');
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public static function byStatus(string $status): array
    {
        if ($status === 'all') {
            return db()->query(self::SELECT . ' ORDER BY cl.created_at DESC LIMIT 200')->fetchAll();
        }
        $stmt = db()->prepare(self::SELECT . ' WHERE cl.status = ? ORDER BY cl.created_at ASC LIMIT 200');
        $stmt->execute([$status]);
        return $stmt->fetchAll();
    }

    public static function canView(array $row, ?array $viewer): bool
    {
        return $viewer !== null && ((int)$row['claimant_id'] === (int)$viewer['id'] || is_admin($viewer));
    }

    public static function present(array $row, array $viewer): array
    {
        $out = [
            'id'           => (int)$row['id'],
            'status'       => $row['status'],
            'statusLabel'  => status_label($row['status']),
            'submittedAt'  => $row['created_at'],
            'decidedAt'    => $row['decided_at'],
            'decisionNote' => $row['decision_note'],
            'evidence'     => $row['ownership_evidence'],   // caller already checked canView()
            'item'         => [
                'id' => (int)$row['item_id'], 'reference' => item_ref((int)$row['item_id']),
                'title' => $row['item_title'], 'status' => $row['item_status'],
                'statusLabel' => status_label($row['item_status']),
                'location' => $row['location_name'], 'category' => $row['category_name'],
            ],
        ];
        if (is_admin($viewer)) {
            $out['claimant'] = ['id' => (int)$row['claimant_id'], 'name' => $row['claimant_name'], 'email' => $row['claimant_email']];
            $out['item']['privateDetails'] = $row['item_private_details'];   // to compare against the evidence
        }
        return $out;
    }

    public static function create(int $itemId, array $user, mixed $evidenceInput): int
    {
        [$evidence, $errors] = Validator::evidence($evidenceInput);
        if ($errors) {
            throw AppError::validation($errors);
        }
        if (is_admin($user)) {
            throw new AppError(403, 'forbidden', 'Security desk accounts decide claims and cannot file them.');
        }
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT id, reporter_id, report_type, status FROM items WHERE id = ? FOR UPDATE');
            $stmt->execute([$itemId]);
            $item = $stmt->fetch();
            if (!$item || $item['status'] === 'withdrawn') {
                throw new AppError(404, 'not_found', 'That item does not exist.');
            }
            if ($item['report_type'] !== 'found') {
                throw new AppError(422, 'not_claimable', 'Only found items can be claimed.', ['item_id' => 'This is a lost-item report.']);
            }
            if ($item['status'] === 'resolved') {
                throw new AppError(409, 'already_resolved', 'This item has already been returned to its owner.');
            }
            if ((int)$item['reporter_id'] === (int)$user['id']) {
                throw new AppError(403, 'own_item', 'You reported this item, so you cannot claim it.');
            }
            $dup = $pdo->prepare("SELECT 1 FROM claims WHERE item_id = ? AND claimant_id = ? AND status = 'pending'");
            $dup->execute([$itemId, $user['id']]);
            if ($dup->fetchColumn()) {
                throw new AppError(409, 'duplicate_claim', 'You already have a claim under review for this item.');
            }

            $pdo->prepare('INSERT INTO claims (item_id, claimant_id, ownership_evidence) VALUES (?, ?, ?)')
                ->execute([$itemId, $user['id'], $evidence]);
            $claimId = (int)$pdo->lastInsertId();
            ItemRepository::log($itemId, $claimId, 'claim', null, 'pending', (int)$user['id'], 'Claim submitted');
            if ($item['status'] === 'open') {
                $pdo->prepare("UPDATE items SET status = 'under_review' WHERE id = ?")->execute([$itemId]);
                ItemRepository::log($itemId, null, 'item', 'open', 'under_review', (int)$user['id'], 'Claim received');
            }
            $pdo->commit();
            return $claimId;
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function approve(int $claimId, array $user, string $note, bool $evidenceVerified): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            // 1. Administrator authority, read fresh from the database (not trusted from the session)
            $stmt = $pdo->prepare('SELECT role FROM users WHERE id = ? FOR UPDATE');
            $stmt->execute([$user['id']]);
            if ($stmt->fetchColumn() !== 'admin') {
                throw new AppError(403, 'forbidden', 'Only the security desk can approve claims.');
            }

            // 2. Lock the claim, then its item (same order everywhere to avoid deadlocks)
            $stmt = $pdo->prepare('SELECT * FROM claims WHERE id = ? FOR UPDATE');
            $stmt->execute([$claimId]);
            $claim = $stmt->fetch() ?: throw new AppError(404, 'not_found', 'That claim does not exist.');
            $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? FOR UPDATE');
            $stmt->execute([$claim['item_id']]);
            $item = $stmt->fetch();

            if ($claim['status'] !== 'pending') {
                throw new AppError(409, 'invalid_transition', 'This claim was already ' . $claim['status'] . '.');
            }
            if (!$item || $item['report_type'] !== 'found' || !in_array($item['status'], ['open', 'under_review'], true)) {
                throw new AppError(409, 'item_closed', 'The item is no longer open, so the claim cannot be approved.');
            }

            // 3. Ownership evidence
            $errors = [];
            if (!$evidenceVerified) {
                $errors['verified'] = 'Confirm that the evidence matches the private details before approving.';
            }
            if (mb_strlen(trim((string)$claim['ownership_evidence'])) < 20) {
                $errors['ownership_evidence'] = 'The claim has too little evidence to approve.';
            }
            if (mb_strlen($note) < 5) {
                $errors['note'] = 'Add a short note on how ownership was confirmed (at least 5 characters).';
            }
            if ($errors) {
                throw AppError::validation($errors);
            }

            // 4. Approve, reject competitors, resolve the item
            $upd = $pdo->prepare("UPDATE claims SET status = 'approved', decided_by = ?, decision_note = ?, decided_at = NOW()
                                   WHERE id = ? AND status = 'pending'");
            $upd->execute([$user['id'], $note, $claimId]);
            if ($upd->rowCount() !== 1) {
                throw new RuntimeException('Claim changed during approval.');
            }
            ItemRepository::log((int)$item['id'], $claimId, 'claim', 'pending', 'approved', (int)$user['id'], $note);

            $others = $pdo->prepare("SELECT id FROM claims WHERE item_id = ? AND status = 'pending' AND id <> ? FOR UPDATE");
            $others->execute([$item['id'], $claimId]);
            $autoNote = 'Another claim for this item was approved.';
            foreach ($others->fetchAll(PDO::FETCH_COLUMN) as $otherId) {
                $pdo->prepare("UPDATE claims SET status = 'rejected', decided_by = ?, decision_note = ?, decided_at = NOW() WHERE id = ?")
                    ->execute([$user['id'], $autoNote, $otherId]);
                ItemRepository::log((int)$item['id'], (int)$otherId, 'claim', 'pending', 'rejected', (int)$user['id'], $autoNote);
            }

            $pdo->prepare("UPDATE items SET status = 'resolved', resolved_claim_id = ?, resolved_at = NOW() WHERE id = ?")
                ->execute([$claimId, $item['id']]);
            ItemRepository::log((int)$item['id'], null, 'item', $item['status'], 'resolved', (int)$user['id'], 'Returned to owner');

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function reject(int $claimId, array $user, string $note): void
    {
        if (!is_admin($user)) {
            throw new AppError(403, 'forbidden', 'Only the security desk can reject claims.');
        }
        if (mb_strlen($note) < 5) {
            throw AppError::validation(['note' => 'Tell the claimant why, in at least 5 characters.']);
        }
        self::close($claimId, $user, 'rejected', $note);
    }

    public static function withdraw(int $claimId, array $user): void
    {
        $row = self::find($claimId) ?? throw new AppError(404, 'not_found', 'That claim does not exist.');
        if ((int)$row['claimant_id'] !== (int)$user['id']) {
            throw new AppError(403, 'forbidden', 'You can only withdraw your own claims.');
        }
        self::close($claimId, $user, 'withdrawn', 'Withdrawn by claimant');
    }

    private static function close(int $claimId, array $user, string $to, string $note): void
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM claims WHERE id = ? FOR UPDATE');
            $stmt->execute([$claimId]);
            $claim = $stmt->fetch() ?: throw new AppError(404, 'not_found', 'That claim does not exist.');
            $stmt = $pdo->prepare('SELECT * FROM items WHERE id = ? FOR UPDATE');
            $stmt->execute([$claim['item_id']]);
            $item = $stmt->fetch();
            if ($claim['status'] !== 'pending') {
                throw new AppError(409, 'invalid_transition', 'This claim was already ' . $claim['status'] . '.');
            }
            $decider = $to === 'rejected' ? (int)$user['id'] : null;
            $pdo->prepare('UPDATE claims SET status = ?, decided_by = ?, decision_note = ?, decided_at = IF(? IS NULL, NULL, NOW()) WHERE id = ?')
                ->execute([$to, $decider, $note, $decider, $claimId]);
            ItemRepository::log((int)$item['id'], $claimId, 'claim', 'pending', $to, (int)$user['id'], $note);

            $left = $pdo->prepare("SELECT COUNT(*) FROM claims WHERE item_id = ? AND status = 'pending'");
            $left->execute([$item['id']]);
            if ((int)$left->fetchColumn() === 0 && $item['status'] === 'under_review') {
                $pdo->prepare("UPDATE items SET status = 'open' WHERE id = ?")->execute([$item['id']]);
                ItemRepository::log((int)$item['id'], null, 'item', 'under_review', 'open', (int)$user['id'], 'No claims left under review');
            }
            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}
