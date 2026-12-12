<?php
declare(strict_types=1);
require_once 'config.php';
require_once 'includes/DSA.php';

$u = require_login();

// Retrieve all approved candidates across elections with real vote counts
$query = "SELECT c.id candidate_id, u.id user_id, u.name, u.bio, c.manifesto, e.id election_id, e.title election_title,
          (SELECT COUNT(*) FROM votes v WHERE v.candidate_id = c.id) vote_count
          FROM candidates c
          JOIN users u ON u.id = c.user_id
          JOIN elections e ON e.id = c.election_id
          WHERE c.approved = 1";
$rawCandidates = db()->query($query)->fetchAll();

// Handle search and sort parameters
$searchQuery = trim($_GET['q'] ?? '');
$searchField = $_GET['search_field'] ?? 'name'; // 'name' or 'candidate_id'
$searchAlgo = $_GET['search_algo'] ?? 'binary';  // 'linear' or 'binary'
$sortBy = $_GET['sort_by'] ?? 'name';            // 'name', 'candidate_id', 'vote_count'
$sortDirection = $_GET['sort_dir'] ?? 'asc';     // 'asc' or 'desc'
$sortAlgo = $_GET['sort_algo'] ?? 'merge';       // 'merge' or 'insertion'

// 1. SORTING ALGORITHMS (CLO2): Insertion Sort vs Merge Sort
$candidates = $rawCandidates;
$sortStats = null;
if ($sortAlgo === 'merge') {
    $sortRes = DSA::mergeSort($candidates, ($sortBy === 'id' ? 'candidate_id' : $sortBy), $sortDirection);
    $candidates = $sortRes['sorted'];
    $sortStats = [
        'algorithm' => 'Merge Sort (Divide-and-Conquer)',
        'complexity' => 'O(N log N)',
        'comparisons' => $sortRes['comparisons'],
        'time_ms' => $sortRes['time_ms']
    ];
} else {
    $sortRes = DSA::insertionSort($candidates, ($sortBy === 'id' ? 'candidate_id' : $sortBy), $sortDirection);
    $candidates = $sortRes['sorted'];
    $sortStats = [
        'algorithm' => 'Insertion Sort (In-Place Shift)',
        'complexity' => 'O(N²)',
        'comparisons' => $sortRes['comparisons'],
        'shifts' => $sortRes['shifts'],
        'time_ms' => $sortRes['time_ms']
    ];
}

// 2. SEARCHING ALGORITHMS (CLO2): Linear Search vs Binary Search
$searchStats = null;
$searchResults = $candidates;

if ($searchQuery !== '') {
    $targetKey = ($searchField === 'candidate_id') ? 'candidate_id' : 'name';

    if ($searchAlgo === 'binary') {
        // Binary search requires records to be sorted by search key
        $sortedForBinary = DSA::mergeSort($candidates, $targetKey, 'asc')['sorted'];
        $searchRes = DSA::binarySearch($sortedForBinary, $targetKey, $searchQuery);
        $searchStats = [
            'algorithm' => 'Binary Search (Logarithmic Divide)',
            'complexity' => 'O(log N)',
            'comparisons' => $searchRes['comparisons'],
            'time_ms' => $searchRes['time_ms'],
            'steps' => $searchRes['steps'],
            'found' => $searchRes['found']
        ];
        $searchResults = $searchRes['found'] && $searchRes['item'] ? [$searchRes['item']] : [];
    } else {
        $searchRes = DSA::linearSearch($candidates, $targetKey, $searchQuery);
        $searchStats = [
            'algorithm' => 'Linear Search (Sequential Scan)',
            'complexity' => 'O(N)',
            'comparisons' => $searchRes['comparisons'],
            'time_ms' => $searchRes['time_ms'],
            'steps' => $searchRes['steps'],
            'found' => $searchRes['found']
        ];
        $searchResults = $searchRes['found'] && $searchRes['item'] ? [$searchRes['item']] : [];
    }
}

layout_start('Search & Sort Candidates (Phase 3)');
?>
<div class="page-head">
  <div>
    <div class="eyebrow">PHASE 3 IN ACTION · SEARCHING &amp; SORTING ENGINE</div>
    <h1>Search &amp; Sort Candidates</h1>
    <p class="muted">Live execution of Linear Search, Binary Search, Insertion Sort, and Merge Sort operating on candidate records.</p>
  </div>
  <span class="role-pill">CLO2 APPLIED</span>
</div>

<!-- Search & Sort Controls Form -->
<div class="panel" style="padding:22px;margin-bottom:28px">
  <form method="get" style="display:grid;grid-template-columns:2fr 1fr 1fr 1fr 1fr auto;gap:12px;align-items:end">
    <div>
      <label style="display:block;font-size:0.75rem;font-weight:700;margin-bottom:6px">Search Query</label>
      <input type="text" name="q" value="<?= e($searchQuery) ?>" placeholder="e.g. Priya Nair or ID #1" style="width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.85rem">
    </div>

    <div>
      <label style="display:block;font-size:0.75rem;font-weight:700;margin-bottom:6px">Search By</label>
      <select name="search_field" style="width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.85rem">
        <option value="name" <?= $searchField==='name'?'selected':'' ?>>Name</option>
        <option value="candidate_id" <?= $searchField==='candidate_id'?'selected':'' ?>>Candidate ID</option>
      </select>
    </div>

    <div>
      <label style="display:block;font-size:0.75rem;font-weight:700;margin-bottom:6px">Search Algorithm</label>
      <select name="search_algo" style="width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.85rem">
        <option value="binary" <?= $searchAlgo==='binary'?'selected':'' ?>>Binary Search (O(log N))</option>
        <option value="linear" <?= $searchAlgo==='linear'?'selected':'' ?>>Linear Search (O(N))</option>
      </select>
    </div>

    <div>
      <label style="display:block;font-size:0.75rem;font-weight:700;margin-bottom:6px">Sort By</label>
      <select name="sort_by" style="width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.85rem">
        <option value="name" <?= $sortBy==='name'?'selected':'' ?>>Candidate Name</option>
        <option value="candidate_id" <?= $sortBy==='candidate_id'?'selected':'' ?>>Candidate ID</option>
        <option value="vote_count" <?= $sortBy==='vote_count'?'selected':'' ?>>Vote Count</option>
      </select>
    </div>

    <div>
      <label style="display:block;font-size:0.75rem;font-weight:700;margin-bottom:6px">Sorting Algorithm</label>
      <select name="sort_algo" style="width:100%;padding:9px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.85rem">
        <option value="merge" <?= $sortAlgo==='merge'?'selected':'' ?>>Merge Sort (O(N log N))</option>
        <option value="insertion" <?= $sortAlgo==='insertion'?'selected':'' ?>>Insertion Sort (O(N²))</option>
      </select>
    </div>

    <div>
      <button class="btn" style="height:40px;padding:0 20px">Execute ⚡</button>
    </div>
  </form>
</div>

<!-- Performance Benchmark & Tracing Panel -->
<div class="panel" style="margin-bottom:28px">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">ALGORITHMIC BENCHMARK &amp; COMPARISON</div>
      <h2>Sorting &amp; Searching Performance Metrics</h2>
      <p class="muted">Live execution metrics comparing sorting and searching complexity on actual candidate data.</p>
    </div>
    <div style="display:flex;gap:8px">
      <span class="wp-badge wp-badge-info">Sort: <?= e($sortStats['algorithm']) ?></span>
      <?php if ($searchStats): ?>
        <span class="wp-badge wp-badge-success">Search: <?= e($searchStats['algorithm']) ?></span>
      <?php endif; ?>
    </div>
  </div>

  <div class="code-output">
    <!-- Comparison Table -->
    <div class="wp-heading">
      <span>1. Complexity &amp; Operations Comparison</span>
      <span class="wp-badge wp-badge-info"><?= count($rawCandidates) ?> Candidates Processed</span>
    </div>
    <table class="wp-table">
      <thead>
        <tr>
          <th>Operation</th>
          <th>Chosen Algorithm</th>
          <th>Time Complexity</th>
          <th>Comparisons</th>
          <th>Shifts / Recursive Merges</th>
          <th>Execution Time</th>
        </tr>
      </thead>
      <tbody>
        <tr>
          <td style="font-weight:700;color:#b7afff">Candidate Sorting</td>
          <td><?= e($sortStats['algorithm']) ?></td>
          <td><code><?= e($sortStats['complexity']) ?></code></td>
          <td><?= (int)$sortStats['comparisons'] ?> checks</td>
          <td><?= (int)($sortStats['shifts'] ?? 'N/A') ?></td>
          <td><code><?= $sortStats['time_ms'] ?> ms</code></td>
        </tr>
        <?php if ($searchStats): ?>
        <tr>
          <td style="font-weight:700;color:#51e1a5">Candidate Query ("<?= e($searchQuery) ?>")</td>
          <td><?= e($searchStats['algorithm']) ?></td>
          <td><code><?= e($searchStats['complexity']) ?></code></td>
          <td><?= (int)$searchStats['comparisons'] ?> checks</td>
          <td>0 (Direct Key Probe)</td>
          <td><code><?= $searchStats['time_ms'] ?> ms</code></td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>

    <!-- Step Trace for Search if available -->
    <?php if ($searchStats && !empty($searchStats['steps'])): ?>
    <div class="wp-section">
      <div class="wp-heading">
        <span>2. Search Pointer &amp; Partition Trace</span>
        <span class="wp-badge <?= $searchStats['found'] ? 'wp-badge-success' : 'wp-badge-danger' ?>">
          <?= $searchStats['found'] ? '✓ Record Located' : '✕ Record Not Found' ?>
        </span>
      </div>
      <table class="wp-table">
        <thead>
          <tr>
            <th>Step</th>
            <th>Search Window [Low, High]</th>
            <th>Mid Index &amp; Value</th>
            <th>Algorithmic Decision</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($searchStats['steps'] as $st): ?>
          <tr>
            <td>#<?= $st['step'] ?? ($st['index'] ?? 1) ?></td>
            <td><code>[<?= $st['low'] ?? $st['index'] ?>, <?= $st['high'] ?? $st['index'] ?>]</code></td>
            <td style="color:#b7afff;font-weight:700"><?= e((string)($st['mid_val'] ?? $st['checked_value'] ?? '')) ?></td>
            <td style="font-size:0.75rem"><?= e($st['decision'] ?? $st['status'] ?? '') ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </div>
</div>

<!-- Candidate Cards Rendered in Sorted Order -->
<div class="section-heading compact">
  <div>
    <div class="eyebrow">ORDERED CANDIDATE ROSTER</div>
    <h2>Candidate Records (Sorted via <?= e($sortStats['algorithm']) ?>)</h2>
  </div>
  <span class="muted" style="font-size:0.85rem"><?= count($searchResults) ?> candidates displayed</span>
</div>

<div class="candidate-grid">
  <?php foreach ($searchResults as $r): ?>
  <article class="candidate-card">
    <div class="candidate-avatar"><?= e(strtoupper(substr($r['name'], 0, 1))) ?></div>
    <div style="display:flex;justify-content:space-between;align-items:flex-start">
      <h3><?= e($r['name']) ?></h3>
      <span class="wp-badge wp-badge-info" style="font-size:0.7rem">ID #<?= (int)$r['candidate_id'] ?></span>
    </div>
    <p><?= e($r['manifesto'] ?: ($r['bio'] ?: 'Candidate for campus office.')) ?></p>
    <div style="display:flex;justify-content:space-between;align-items:center;margin-top:12px;border-top:1px solid #eef0f5;padding-top:8px">
      <small class="muted"><?= e($r['election_title']) ?></small>
      <strong style="color:var(--brand);font-size:0.85rem">🗳️ <?= (int)$r['vote_count'] ?> votes</strong>
    </div>
  </article>
  <?php endforeach; ?>
</div>

<?php if (empty($searchResults)): ?>
  <div class="empty-state">
    <h3>No matching candidate found</h3>
    <p>Search query "<?= e($searchQuery) ?>" yielded 0 matches using <?= e($searchAlgo==='binary'?'Binary Search':'Linear Search') ?>.</p>
  </div>
<?php endif; ?>

<?php layout_end(); ?>
