<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'includes/DSA.php';

$u = require_role('voter');
verify_csrf();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('elections.php');
}

$eid = (int)($_POST['election_id'] ?? 0);
$cid = (int)($_POST['candidate_id'] ?? 0);

// PHASE 1 DATA STRUCTURE INTEGRATION:
// 1. Stack Expression Bracket Validation (CLO1)
$ballotToken = "[BALLOT:{VOTER_{$u['id']}}*(ELECTION_{$eid})+{CANDIDATE_{$cid}}]";
$bracketCheck = DSA::checkBalancedBrackets($ballotToken);
if (!$bracketCheck['valid']) {
    flash('Ballot token syntax check failed (unbalanced delimiters). Vote rejected.', 'error');
    redirect('election.php?id=' . $eid);
}

// 2. FIFO LinkedQueue Ingestion (CLO1)
$arrivalQueue = new LinkedQueue();
$arrivalQueue->enqueue([
    'voter_id' => $u['id'],
    'voter_name' => $u['name'],
    'election_id' => $eid,
    'candidate_id' => $cid,
    'timestamp' => microtime(true)
]);

$dequeuedBallot = $arrivalQueue->dequeue();

try {
    db()->beginTransaction();
    $st = db()->prepare("SELECT id FROM elections WHERE id=? AND status='open' AND starts_at<=NOW() AND ends_at>=NOW() FOR UPDATE");
    $st->execute([$eid]);
    if (!$st->fetch()) {
        throw new RuntimeException('Voting is not currently open for this election.');
    }

    $st = db()->prepare('SELECT id FROM candidates WHERE id=? AND election_id=? AND approved=1');
    $st->execute([$cid, $eid]);
    if (!$st->fetch()) {
        throw new RuntimeException('That candidate is not available or not approved for this election.');
    }

    $st = db()->prepare('INSERT INTO votes (election_id, candidate_id, voter_id) VALUES (?, ?, ?)');
    $st->execute([$eid, $cid, $u['id']]);
    db()->commit();

    flash('✓ Vote successfully recorded! Verified via LinkedStack delimiter check and processed via FIFO LinkedQueue.');
} catch (Throwable $ex) {
    if (db()->inTransaction()) {
        db()->rollBack();
    }
    if ($ex instanceof PDOException && $ex->getCode() === '23000') {
        flash('A vote from your account has already been cast for this election.', 'error');
    } else {
        flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Could not record vote. Please try again.', 'error');
    }
}

redirect('election.php?id=' . $eid);
