<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'includes/DSA.php';

$u = require_role('candidate');
verify_csrf();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $eid = (int)($_POST['election_id'] ?? 0);
    $manifesto = trim($_POST['manifesto'] ?? '');

    // Phase 1 Stack Bracket Syntax Validation
    $bracketCheck = DSA::checkBalancedBrackets("({$u['name']}) -> [{$manifesto}]");
    if (!$bracketCheck['valid']) {
        flash('Manifesto contains mismatched brackets or delimiters. Checked via LinkedStack.', 'error');
        redirect('nominate.php');
    }

    try {
        $st = db()->prepare("SELECT id, title FROM elections WHERE id = ? AND status IN ('draft', 'open') AND ends_at > NOW()");
        $st->execute([$eid]);
        $election = $st->fetch();
        if (!$election) {
            throw new RuntimeException('Please choose an election that is currently active.');
        }

        // Check if candidate is already nominated/registered for this election
        $check = db()->prepare('SELECT id, approved FROM candidates WHERE election_id = ? AND user_id = ?');
        $check->execute([$eid, $u['id']]);
        $existing = $check->fetch();

        if ($existing) {
            // Update existing manifesto instead of triggering duplicate key constraint violation
            $upd = db()->prepare('UPDATE candidates SET manifesto = ? WHERE id = ?');
            $upd->execute([$manifesto, $existing['id']]);
            flash('Your manifesto for "' . $election['title'] . '" has been updated successfully.', 'success');
        } else {
            // New nomination
            $ins = db()->prepare('INSERT INTO candidates (election_id, user_id, manifesto, approved) VALUES (?, ?, ?, 0)');
            $ins->execute([$eid, $u['id'], $manifesto]);
            flash('Nomination for "' . $election['title'] . '" submitted for administrator approval.', 'success');
        }
        redirect('candidate.php');
    } catch (PDOException $ex) {
        if ($ex->getCode() === '23000') {
            flash('You already have an active nomination for this election.', 'info');
        } else {
            flash('Database error: ' . $ex->getMessage(), 'error');
        }
        redirect('candidate.php');
    } catch (Throwable $ex) {
        flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Could not process nomination.', 'error');
        redirect('nominate.php');
    }
}

// Fetch open elections and indicate current nomination status
$els = db()->query("SELECT id, title, ends_at FROM elections WHERE status IN ('draft', 'open') AND ends_at > NOW() ORDER BY starts_at ASC")->fetchAll();

// Get existing nominations for this candidate
$myNomsSt = db()->prepare('SELECT election_id, approved FROM candidates WHERE user_id = ?');
$myNomsSt->execute([$u['id']]);
$myNoms = $myNomsSt->fetchAll(PDO::FETCH_KEY_PAIR);

layout_start('Submit nomination');
?>
<div class="page-head">
  <div>
    <div class="eyebrow">CANDIDATE NOMINATION</div>
    <h1>Stand for election</h1>
    <p class="muted">Submit or update your nomination and campaign manifesto for administrator review.</p>
  </div>
  <span class="role-pill role-candidate">Candidate</span>
</div>

<div class="form-card profile-card">
  <form method="post" class="form-grid">
    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
    
    <label class="full">Choose Election
      <select name="election_id" required>
        <?php foreach ($els as $el): ?>
          <?php $already = isset($myNoms[$el['id']]); ?>
          <option value="<?= (int)$el['id'] ?>">
            <?= e($el['title']) ?> — ends <?= e(date('M j, Y', strtotime($el['ends_at']))) ?>
            <?= $already ? ' [✓ Already Nominated - Edit Manifesto]' : '' ?>
          </option>
        <?php endforeach; ?>
      </select>
    </label>

    <label class="full">Campaign Manifesto / Platform Statement
      <textarea name="manifesto" rows="6" placeholder="What are your goals and policy priorities for this office?"></textarea>
    </label>

    <button class="btn full" <?= empty($els) ? 'disabled' : '' ?>>
      Submit / Update Nomination ↗
    </button>
  </form>

  <?php if (empty($els)): ?>
    <p class="muted">No eligible elections are open for candidate nomination at this time.</p>
  <?php endif; ?>
</div>

<?php layout_end(); ?>
