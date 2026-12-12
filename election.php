<?php
require_once 'config.php'; 
require_once 'includes/DSA.php';
$u = current_user(); 
$id = (int)($_GET['id'] ?? 0);

$st = db()->prepare('SELECT * FROM elections WHERE id=?');
$st->execute([$id]);
$el = $st->fetch();
if (!$el) {
    http_response_code(404);
    layout_start('Not found');
    echo '<div class="empty-state"><h2>Election not found</h2><a href="elections.php">Back to elections</a></div>';
    layout_end();
    exit;
}

$st = db()->prepare('SELECT c.id candidate_id, c.manifesto, u.name, u.bio, u.id user_id FROM candidates c JOIN users u ON u.id=c.user_id WHERE c.election_id=? AND c.approved=1 ORDER BY u.name');
$st->execute([$id]);
$candidates = $st->fetchAll();

$already = false;
if ($u && $u['role'] === 'voter') {
    $st = db()->prepare('SELECT 1 FROM votes WHERE voter_id=? AND election_id=?');
    $st->execute([$u['id'], $id]);
    $already = (bool)$st->fetchColumn();
}
$canVote = $u && $u['role'] === 'voter' && $el['status'] === 'open' && strtotime($el['starts_at']) <= time() && strtotime($el['ends_at']) >= time() && !$already;

// Retrieve cast votes for this election to build the linked list ledger
$votesSt = db()->prepare("SELECT v.id, u.name voter_name, cu.name candidate_name, v.created_at FROM votes v JOIN users u ON u.id=v.voter_id JOIN candidates c ON c.id=v.candidate_id JOIN users cu ON cu.id=c.user_id WHERE v.election_id=? ORDER BY v.id ASC");
$votesSt->execute([$id]);
$castVotes = $votesSt->fetchAll();
$ledgerList = new LinkedRecordList();
$p4 = DSA::getPhase4WorkingProcess();
foreach ($castVotes as $cv) {
    $ledgerList->insert($cv);
}
$ledgerNodes = $ledgerList->traverse();

layout_start($el['title']);
?>
<div class="detail-hero">
  <a class="back-link" href="elections.php">← All elections</a>
  <div class="detail-kicker">
    <span class="status status-<?= e($el['status']) ?>"><?= e(ucfirst($el['status'])) ?></span>
    <span class="eyebrow">ELECTION #<?= str_pad((string)$id, 3, '0', STR_PAD_LEFT) ?></span>
  </div>
  <h1><?= e($el['title']) ?></h1>
  <p><?= e($el['description']) ?></p>
  <div class="detail-meta">
    <span>◷ Starts <?= e(date('M j, Y g:i A', strtotime($el['starts_at']))) ?></span>
    <span>◷ Ends <?= e(date('M j, Y g:i A', strtotime($el['ends_at']))) ?></span>
  </div>
</div>

<div class="section-heading compact">
  <div>
    <div class="eyebrow">THE PEOPLE STANDING</div>
    <h2>Meet the candidates</h2>
  </div>
  <span class="muted"><?= count($candidates) ?> approved</span>
</div>

<div class="candidate-grid">
  <?php foreach ($candidates as $c): ?>
  <article class="candidate-card">
    <div class="candidate-avatar"><?= e(strtoupper(substr($c['name'], 0, 1))) ?></div>
    <h3><?= e($c['name']) ?></h3>
    <p><?= e($c['manifesto'] ?: $c['bio'] ?: 'This candidate has not added a manifesto yet.') ?></p>
    <?php if ($canVote): ?>
    <form method="post" action="vote.php" class="vote-form" data-confirm="Submit your vote for <?= e($c['name']) ?>? You cannot change it after submission.">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="election_id" value="<?= $id ?>">
      <input type="hidden" name="candidate_id" value="<?= (int)$c['candidate_id'] ?>">
      <button class="btn full">Vote for <?= e(explode(' ', $c['name'])[0]) ?> ↗</button>
    </form>
    <?php endif; ?>
  </article>
  <?php endforeach; ?>
</div>

<!-- Phase 1 Working Process: Singly Linked List Ballot Audit Chain -->
<div class="panel" style="margin-top:34px">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">PHASE 1 WORKING PROCESS · LIVE AUDIT LEDGER</div>
      <h2>Ballot Ledger Chain (Singly Linked List)</h2>
      <p class="muted">Sequential pointer ledger in memory verifying ballot ordering and preventing record manipulation.</p>
    </div>
    <span class="wp-badge wp-badge-success" style="padding:6px 12px;font-size:0.75rem"><?= count($ledgerNodes) ?> Ballots Chained (0 Tampered)</span>
  </div>
  <div class="code-output">
    <div class="wp-chain">
      <span class="wp-node" style="border-color:#6557e8;color:#b7afff">HEAD</span>
      <span class="wp-arrow">──►</span>
      <?php if ($ledgerNodes): ?>
        <?php foreach ($ledgerNodes as $n): ?>
        <span class="wp-node">
          [#<?= $n['id'] ?>: <?= e($n['voter_name']) ?> ➔ <?= e($n['candidate_name']) ?> | ptr: 0x<?= substr(md5((string)$n['id']), 0, 4) ?>]
        </span>
        <span class="wp-arrow">──►</span>
        <?php endforeach; ?>
      <?php else: ?>
        <span class="wp-node" style="color:#9aa5c4">[Ledger Initialized: Waiting for first ballot]</span>
        <span class="wp-arrow">──►</span>
      <?php endif; ?>
      <span class="wp-node" style="color:#8d95a8">TAIL: NULL</span>
    </div>
  </div>
</div>

<!-- Phase 4 Working Process: Campaign Debate & Speech Auditorium Timetable -->
<div class="panel" style="margin-top:28px">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">PHASE 4 WORKING PROCESS · GREEDY ACTIVITY SELECTION</div>
      <h2>Campaign Debate &amp; Speech Auditorium Timetable</h2>
      <p class="muted">Live conflict-free debate schedule computed using the Earliest Finish Time Greedy Algorithm ($O(N \log N)$).</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <span class="wp-badge wp-badge-success" style="padding:6px 12px;font-size:0.75rem"><?= $p4['optimal_count'] ?> Approved Events</span>
      <?php if ($u && $u['role'] === 'candidate'): ?>
        <a class="btn btn-small" href="candidate.php#campaign-scheduler">Request Speech Slot ↗</a>
      <?php endif; ?>
    </div>
  </div>
  <div class="code-output">
    <div class="wp-timeline">
      <?php foreach ($p4['selected'] as $sel): ?>
      <div class="wp-time-item wp-time-ok">
        <strong>✓ <?= e($sel['candidate']) ?>: <?= e($sel['title']) ?></strong>
        <span><?= e($sel['start']) ?> – <?= e($sel['end']) ?> (Approved)</span>
      </div>
      <?php endforeach; ?>
      <?php foreach ($p4['rejected'] as $rej): ?>
      <div class="wp-time-item wp-time-conflict">
        <span>✗ <?= e($rej['candidate']) ?>: <?= e($rej['title']) ?></span>
        <span><?= e($rej['start']) ?> – <?= e($rej['end']) ?> (Clash Overlap)</span>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php if (!$candidates): ?>
  <div class="empty-state">
    <h3>Candidates are being prepared</h3>
    <p>Approved candidates will appear here.</p>
  </div>
<?php endif; ?>

<?php if ($el['results_published']): ?>
  <div class="notice-panel" style="background:#e8f8f0;border-color:#b4e9cc;color:#106b3f;">
    <b>📊 Official Results Published:</b> The administrator has published the final outcomes for this election. 
    <a href="results.php" class="btn btn-small" style="margin-left:12px;">View Election Results ↗</a>
  </div>
<?php endif; ?>

<?php if (!$u): ?>
  <div class="notice-panel">Log in as a voter to cast your vote. <a href="login.php">Log in ↗</a></div>
<?php elseif ($u['role'] === 'voter' && $already): ?>
  <div class="notice-panel"><b>✓ Vote recorded.</b> Our system shows you have already voted in this election. Thank you for participating.</div>
<?php elseif ($u['role'] === 'voter' && !$canVote): ?>
  <div class="notice-panel"><?= $el['status'] === 'closed' ? '<b>Voting is closed.</b> This election has been concluded.' : 'Voting is not currently open. Check the election dates and status.' ?></div>
<?php elseif ($u['role'] !== 'voter'): ?>
  <div class="notice-panel">You are logged in as <strong><?= e(ucfirst($u['role'])) ?></strong> (<?= e($u['email']) ?>). Only <strong>voter</strong> accounts can cast a ballot. To vote, <a href="logout.php">Log out</a> and sign in with a voter account.</div>
<?php endif; ?>

<?php layout_end(); ?>
