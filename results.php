<?php
require_once 'config.php';
require_once 'includes/DSA.php';
$u = current_user();

$els = db()->query("SELECT e.*, (SELECT COUNT(*) FROM votes v WHERE v.election_id=e.id) total_votes FROM elections e WHERE e.results_published=1 ORDER BY e.ends_at DESC")->fetchAll();
layout_start('Published results & BST Ranking');
?>
<div class="page-head">
  <div>
    <div class="eyebrow">TRANSPARENT OUTCOMES · PHASE 2 IN ACTION</div>
    <h1>Published results</h1>
    <p class="muted">Only results released by an administrator are displayed here.</p>
  </div>
</div>

<?php foreach ($els as $el): 
  $st = db()->prepare("SELECT c.id candidate_id, u.name, COUNT(v.id) vote_count 
                       FROM candidates c 
                       JOIN users u ON u.id=c.user_id 
                       LEFT JOIN votes v ON v.candidate_id=c.id AND v.election_id=c.election_id 
                       WHERE c.election_id=? AND c.approved=1 
                       GROUP BY c.id, u.name");
  $st->execute([$el['id']]);
  $unSortedRows = $st->fetchAll();
  
  // Phase 3 Sorting: Sort candidates using Merge Sort (O(N log N))
  $mergeSortRes = DSA::mergeSort($unSortedRows, 'vote_count', 'desc');
  $rows = $mergeSortRes['sorted'];

  $max = 0;
  foreach ($rows as $r) {
    $max = max($max, (int)$r['vote_count']);
  }

  // Phase 2 BST Construction: Index candidates by Candidate ID
  $bst = new BinarySearchTree();
  foreach ($rows as $r) {
    $bst->insertRecord((int)$r['candidate_id'], $r['name'], (int)$r['vote_count']);
  }
  $inorder = $bst->inorderRecords();
  $preorder = $bst->preorderRecords();
  $postorder = $bst->postorderRecords();

  // Test search on first candidate ID if exists
  $sampleSearchId = !empty($rows) ? (int)$rows[0]['candidate_id'] : 1;
  $bstSearch = $bst->searchCandidateId($sampleSearchId);
?>
<section class="results-panel">
  <div class="results-head">
    <div>
      <span class="status status-closed">Published</span>
      <h2><?= e($el['title']) ?></h2>
      <p class="muted"><?= (int)$el['total_votes'] ?> total votes recorded · Sorted via Merge Sort (O(N log N))</p>
    </div>
    <div class="result-icon">✓</div>
  </div>

  <?php if (!$rows): ?>
    <p>No approved candidates were listed for this election.</p>
  <?php endif; ?>

  <?php foreach ($rows as $i => $r): 
    $pct = $el['total_votes'] ? round(((int)$r['vote_count'] / (int)$el['total_votes']) * 100) : 0;
  ?>
  <div class="result-row">
    <div class="result-label">
      <span><?= $i === 0 && $max > 0 ? '✦ ' : '' ?><?= e($r['name']) ?> <small class="muted">(ID #<?= (int)$r['candidate_id'] ?>)</small></span>
      <b><?= (int)$r['vote_count'] ?> <small>votes</small></b>
    </div>
    <div class="progress">
      <span style="width:<?= $pct ?>%"></span>
    </div>
    <div class="result-percent"><?= $pct ?>%</div>
  </div>
  <?php endforeach; ?>

  <!-- Phase 2 & 3 Working Process: BST Ranking & Traversals -->
  <div class="code-output" style="margin-top:24px">
    <div class="wp-heading">
      <span>Phase 2: Binary Search Tree (BST) ID Hierarchy &amp; Traversals</span>
      <span class="wp-badge wp-badge-info">O(h) Search · O(N) Traversal</span>
    </div>
    <table class="wp-table">
      <thead>
        <tr>
          <th>BST Traversal Mode</th>
          <th>Algorithmic Operation</th>
          <th>Computed Node Path</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="color:#51e1a5;font-weight:700">Inorder (L-Root-R)</td>
          <td>Sorted Candidate ID Sequence</td>
          <td><code><?= e(implode(' ➔ ', $inorder)) ?></code></td>
        </tr>
        <tr>
          <td style="color:#b7afff;font-weight:700">Preorder (Root-L-R)</td>
          <td>Tree Hierarchy Export State</td>
          <td><code><?= e(implode(' ➔ ', $preorder)) ?></code></td>
        </tr>
        <tr>
          <td style="color:#ffb259;font-weight:700">Postorder (L-R-Root)</td>
          <td>Bottom-up Vote Aggregation Path</td>
          <td><code><?= e(implode(' ➔ ', $postorder)) ?></code></td>
        </tr>
      </tbody>
    </table>

    <div class="wp-section">
      <div class="wp-heading">
        <span>BST Candidate ID Search Trace (Target ID #<?= $sampleSearchId ?>)</span>
        <span class="wp-badge wp-badge-success">O(log N) Match Located</span>
      </div>
      <div style="font-size:0.75rem;color:#c0c6d7;padding:6px 0">
        <?php foreach ($bstSearch['steps'] as $s): ?>
          <div>▶ At <strong><?= e($s['current_node']) ?></strong> ➔ <?= e($s['comparison']) ?></div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
</section>
<?php endforeach; ?>

<?php if (!$els): ?>
  <div class="empty-state">
    <div class="empty-icon">◷</div>
    <h3>No results published yet</h3>
    <p>Results will appear after an administrator publishes an election's outcome.</p>
  </div>
<?php endif; ?>

<?php layout_end(); ?>
