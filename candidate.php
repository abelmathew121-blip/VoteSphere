<?php
require_once 'config.php';
require_once 'includes/DSA.php';
$u = require_role('candidate');

// Handle candidate event actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_event') {
        $title = trim($_POST['title'] ?? '');
        $startVal = (float)($_POST['start_val'] ?? 0);
        $finishVal = (float)($_POST['finish_val'] ?? 0);
        if (strlen($title) < 3 || $startVal >= $finishVal || $startVal < 8.0 || $finishVal > 20.0) {
            flash('Please enter a speech title and ensure finish time is after start time.', 'error');
        } else {
            if (DSA::addElectionEvent($u['name'], $title, $startVal, $finishVal)) {
                flash('Campaign speech requested! The Greedy Scheduler re-evaluated all time slots.', 'success');
            } else {
                flash('Could not save event to database.', 'error');
            }
        }
        redirect('candidate.php#campaign-scheduler');
    } elseif ($action === 'delete_event') {
        $eventId = (int)($_POST['event_id'] ?? 0);
        if ($eventId > 0 && DSA::deleteElectionEvent($eventId)) {
            flash('Event slot removed. Timetable recomputed.', 'success');
        }
        redirect('candidate.php#campaign-scheduler');
    }
}

$st = db()->prepare('SELECT c.id, c.approved, c.manifesto, e.id election_id, e.title, e.status, e.starts_at, e.ends_at 
                     FROM candidates c 
                     JOIN elections e ON e.id=c.election_id 
                     WHERE c.user_id=? 
                     ORDER BY c.created_at DESC');
$st->execute([$u['id']]);
$rows = $st->fetchAll();

$p4 = DSA::getPhase4WorkingProcess();

layout_start('Candidate workspace');
?>
<div class="page-head">
  <div>
    <div class="eyebrow">CANDIDATE WORKSPACE</div>
    <h1>Your campaign, clearly.</h1>
    <p class="muted">Manage your nominations, approval status, and interactive campaign speech timetable.</p>
  </div>
  <div style="display:flex;gap:10px;flex-wrap:wrap">
    <a class="btn btn-ghost" href="profile.php">Edit profile</a>
    <a class="btn" href="nominate.php">Submit nomination ↗</a>
  </div>
</div>

<div class="notice-panel">
  Candidate nominations are linked to an election and require administrator approval. Ask the admin to add your account to the appropriate election.
</div>

<div class="section-heading compact">
  <div>
    <div class="eyebrow">YOUR NOMINATIONS</div>
    <h2>Active Ballots</h2>
  </div>
</div>

<div class="election-grid">
  <?php foreach ($rows as $r): ?>
  <article class="election-card">
    <div class="election-card-top">
      <span class="status <?= $r['approved'] ? 'status-open' : 'status-draft' ?>">
        <?= $r['approved'] ? 'Approved' : 'Pending approval' ?>
      </span>
      <span class="status status-<?= e($r['status']) ?>"><?= e(ucfirst($r['status'])) ?></span>
    </div>
    <h3><?= e($r['title']) ?></h3>
    <p><?= e($r['manifesto'] ?: 'No manifesto added for this nomination yet.') ?></p>
    <div class="card-meta">Ends <?= e(date('M j, Y', strtotime($r['ends_at']))) ?></div>
    <a class="text-link" href="election.php?id=<?= (int)$r['election_id'] ?>">View election ↗</a>
  </article>
  <?php endforeach; ?>
</div>

<?php if (!$rows): ?>
  <div class="empty-state">
    <h3>No nominations yet</h3>
    <p>Submit a nomination to an available election. The admin will review it before it appears to voters.</p>
  </div>
<?php endif; ?>

<!-- ======================================================================= -->
<!-- PHASE 4 DYNAMIC & INTERACTIVE WORKING PROCESS ENGINE -->
<!-- ======================================================================= -->
<div class="panel" style="margin-top:40px" id="campaign-scheduler">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">PHASE 4 DYNAMIC ENGINE · GREEDY ACTIVITY SELECTION</div>
      <h2>Campaign Auditorium Speech &amp; Debate Timetable</h2>
      <p class="muted">Dynamically recomputed from database events using the Earliest Finish Time Greedy Algorithm ($O(N \log N)$).</p>
    </div>
    <span class="wp-badge wp-badge-success" style="padding:6px 12px;font-size:0.75rem"><?= $p4['optimal_count'] ?> Speeches Scheduled</span>
  </div>

  <div class="code-output">
    <div class="wp-heading">
      <span>1. Greedy Algorithmic Conflict Evaluation</span>
      <span class="wp-badge wp-badge-info">O(N log N) Sorting + O(N) Selection</span>
    </div>
    
    <table class="wp-table">
      <thead>
        <tr>
          <th>Candidate / Host</th>
          <th>Event Title</th>
          <th>Requested Time</th>
          <th>Greedy Decision</th>
          <th>Algorithmic Trace Reason</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($p4['steps'] as $ev): ?>
        <tr>
          <td style="color:#b7afff;font-weight:700"><?= e($ev['candidate']) ?></td>
          <td><?= e($ev['event']) ?></td>
          <td><code><?= e($ev['interval']) ?></code></td>
          <td>
            <?php if (str_contains($ev['status'], 'SELECTED')): ?>
              <span class="wp-badge wp-badge-success">APPROVED</span>
            <?php else: ?>
              <span class="wp-badge wp-badge-danger">CLASH REJECTED</span>
            <?php endif; ?>
          </td>
          <td style="font-size:0.69rem"><?= e($ev['reason']) ?></td>
          <td>
            <form method="post" style="margin:0;display:inline" data-confirm="Delete this campaign event request?">
              <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
              <input type="hidden" name="action" value="delete_event">
              <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
              <button class="btn btn-small btn-ghost" style="padding:2px 8px;font-size:0.68rem;color:#ff8595;border-color:#b3314366">Delete</button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>

    <div class="wp-section">
      <div class="wp-heading">
        <span>2. Resulting Certified Timetable</span>
        <span class="wp-badge wp-badge-success">0 Collisions Guaranteed</span>
      </div>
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

  <!-- Interactive Form to add new speech and test algorithm dynamically -->
  <div style="background:#f9faff;border:1px solid #e1e4ed;border-radius:16px;padding:24px;margin-top:24px">
    <div style="margin-bottom:14px;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px">
      <div>
        <h3 style="margin:0 0 6px;font-size:1.15rem">🎤 Request / Add a Campaign Speech Slot</h3>
        <p class="muted" style="margin:0;font-size:0.85rem">Submit your requested speaking slot. The greedy algorithm will immediately calculate whether your slot fits into the auditorium schedule or clashes with an earlier event.</p>
      </div>
      <span id="candidate-clash-indicator" class="wp-badge wp-badge-info" style="font-size:0.75rem">Live Validator Active</span>
    </div>

    <form method="post" style="display:grid;grid-template-columns:2fr 1fr 1fr auto;gap:12px;align-items:end">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_event">
      
      <div>
        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:6px">Speech Title</label>
        <input type="text" name="title" required placeholder="e.g. <?= e($u['name']) ?>'s Policy Address" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.88rem">
      </div>

      <div>
        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:6px">Start Time</label>
        <select name="start_val" id="cand-p4-start" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.88rem">
          <option value="9.0">09:00 AM</option>
          <option value="9.5">09:30 AM</option>
          <option value="10.0">10:00 AM</option>
          <option value="10.5">10:30 AM</option>
          <option value="11.0">11:00 AM</option>
          <option value="11.5">11:30 AM</option>
          <option value="12.0">12:00 PM</option>
          <option value="12.5">12:30 PM</option>
          <option value="13.0">01:00 PM</option>
          <option value="13.5">01:30 PM</option>
          <option value="14.0">02:00 PM</option>
          <option value="14.5">02:30 PM</option>
          <option value="15.0">03:00 PM</option>
          <option value="15.5">03:30 PM</option>
          <option value="16.0">04:00 PM</option>
        </select>
      </div>

      <div>
        <label style="display:block;font-size:0.8rem;font-weight:700;margin-bottom:6px">Finish Time</label>
        <select name="finish_val" id="cand-p4-finish" style="width:100%;padding:10px 12px;border:1px solid #d1d5db;border-radius:10px;font-size:0.88rem">
          <option value="10.0">10:00 AM</option>
          <option value="10.5" selected>10:30 AM</option>
          <option value="11.0">11:00 AM</option>
          <option value="11.5">11:30 AM</option>
          <option value="12.0">12:00 PM</option>
          <option value="12.5">12:30 PM</option>
          <option value="13.0">01:00 PM</option>
          <option value="13.75">01:45 PM</option>
          <option value="14.5">02:30 PM</option>
          <option value="15.0">03:00 PM</option>
          <option value="16.0">04:00 PM</option>
          <option value="17.0">05:00 PM</option>
        </select>
      </div>

      <div>
        <button type="submit" class="btn" style="height:42px;padding:0 20px">Submit Request ↗</button>
      </div>
    </form>
    
    <script>
      (function(){
        const startSel = document.getElementById('cand-p4-start');
        const finishSel = document.getElementById('cand-p4-finish');
        const indicator = document.getElementById('candidate-clash-indicator');
        const approved = <?= json_encode(array_map(fn($e)=>['start'=>(float)$e['s'],'finish'=>(float)$e['f'],'title'=>$e['title']], $p4['selected'])) ?>;

        function checkOverlap() {
          const s = parseFloat(startSel.value);
          const f = parseFloat(finishSel.value);
          if (s >= f) {
            indicator.className = 'wp-badge wp-badge-danger';
            indicator.textContent = 'Invalid: Finish must be after Start';
            return;
          }
          let clash = null;
          for (const ev of approved) {
            if (s < ev.finish && f > ev.start) {
              clash = ev.title;
              break;
            }
          }
          if (clash) {
            indicator.className = 'wp-badge wp-badge-danger';
            indicator.textContent = 'Clashes with: ' + clash;
          } else {
            indicator.className = 'wp-badge wp-badge-success';
            indicator.textContent = '✓ Available: No Conflict';
          }
        }
        startSel.addEventListener('change', checkOverlap);
        finishSel.addEventListener('change', checkOverlap);
        checkOverlap();
      })();
    </script>
  </div>
</div>

<!-- ======================================================================= -->
<!-- PHASE 4 DYNAMIC PROGRAMMING (0/1 KNAPSACK): CAMPAIGN BUDGET OPTIMIZER -->
<!-- ======================================================================= -->
<?php
$campaignBudget = (int)($_GET['budget'] ?? 1000);
if ($campaignBudget < 100) $campaignBudget = 100;
if ($campaignBudget > 5000) $campaignBudget = 5000;

$initiatives = [
    ['id' => 1, 'name' => 'Campus Banner & Strategic Posters', 'cost' => 150, 'reach' => 450, 'category' => 'Print'],
    ['id' => 2, 'name' => 'Social Media Video Ad Blitz', 'cost' => 200, 'reach' => 650, 'category' => 'Digital'],
    ['id' => 3, 'name' => 'Auditorium Town Hall Stage & Audio', 'cost' => 400, 'reach' => 1200, 'category' => 'Live Event'],
    ['id' => 4, 'name' => 'Department Handout Manifestos', 'cost' => 100, 'reach' => 300, 'category' => 'Print'],
    ['id' => 5, 'name' => 'Student Club Tech Demonstration', 'cost' => 250, 'reach' => 750, 'category' => 'Interactive'],
    ['id' => 6, 'name' => 'Campus Radio & Podcast Interview', 'cost' => 300, 'reach' => 850, 'category' => 'Media'],
    ['id' => 7, 'name' => 'Peer Dorm Volunteer Mobilization', 'cost' => 350, 'reach' => 950, 'category' => 'Grassroots']
];

$dpResult = DSA::solve01Knapsack($campaignBudget, $initiatives);
$selectedIds = array_column($dpResult['selected_items'], 'id');
?>
<div class="panel" style="margin-top:40px" id="knapsack-optimizer">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">PHASE 4 DYNAMIC PROGRAMMING · 0/1 KNAPSACK OPTIMIZATION</div>
      <h2>Campaign Budget &amp; Voter Outreach Optimizer</h2>
      <p class="muted">Mathematically maximizes total voter turnout reach subject to a strict campaign budget constraint using 2D bottom-up tabulation.</p>
    </div>
    <span class="wp-badge wp-badge-success" style="padding:6px 12px;font-size:0.75rem"><?= number_format($dpResult['max_voter_reach']) ?> Voters Reached (Optimal)</span>
  </div>

  <!-- Budget Selector Form -->
  <div style="background:#f9faff;border:1px solid #e1e4ed;border-radius:14px;padding:18px 24px;margin-bottom:20px">
    <form method="get" action="#knapsack-optimizer" style="display:flex;gap:14px;align-items:end;flex-wrap:wrap">
      <div>
        <label style="display:block;font-size:0.78rem;font-weight:700;margin-bottom:4px">Campaign Budget Capacity ($W)</label>
        <div style="display:flex;align-items:center;gap:6px">
          <span style="font-weight:700;color:#6b7280">$</span>
          <input type="number" name="budget" value="<?= $campaignBudget ?>" min="100" max="5000" step="50" style="padding:8px 12px;border:1px solid #d1d5db;border-radius:8px;width:140px;font-size:0.9rem;font-weight:700">
        </div>
      </div>
      <button class="btn" style="height:38px;padding:0 18px">Solve 0/1 Knapsack ⚡</button>
      <div style="display:flex;gap:6px;align-items:center;margin-left:auto">
        <span style="font-size:0.78rem;color:#6b7280">Quick Presets:</span>
        <a href="?budget=500#knapsack-optimizer" class="btn btn-small btn-ghost" style="font-size:0.72rem">$500</a>
        <a href="?budget=800#knapsack-optimizer" class="btn btn-small btn-ghost" style="font-size:0.72rem">$800</a>
        <a href="?budget=1000#knapsack-optimizer" class="btn btn-small btn-ghost" style="font-size:0.72rem">$1,000</a>
        <a href="?budget=1500#knapsack-optimizer" class="btn btn-small btn-ghost" style="font-size:0.72rem">$1,500</a>
      </div>
    </form>
  </div>

  <!-- Stat Cards -->
  <div class="stats-grid" style="margin-bottom:22px">
    <div class="stat-card">
      <span class="stat-label">Maximized Voter Reach</span>
      <strong style="color:var(--brand)"><?= number_format($dpResult['max_voter_reach']) ?></strong>
      <span class="stat-foot">Optimal target voters</span>
    </div>
    <div class="stat-card">
      <span class="stat-label">Budget Allocated</span>
      <strong>$<?= number_format($dpResult['total_cost']) ?></strong>
      <span class="stat-foot">of $<?= number_format($campaignBudget) ?> capacity</span>
    </div>
    <div class="stat-card">
      <span class="stat-label">Budget Remaining</span>
      <strong style="color:#10b981">$<?= number_format($dpResult['budget_remaining']) ?></strong>
      <span class="stat-foot">Surplus unspent</span>
    </div>
    <div class="stat-card">
      <span class="stat-label">Initiatives Selected</span>
      <strong><?= count($dpResult['selected_items']) ?> of <?= count($initiatives) ?></strong>
      <span class="stat-foot">Knapsack subset</span>
    </div>
  </div>

  <!-- Initiatives Table showing DP selection outcome -->
  <div class="code-output">
    <div class="wp-heading">
      <span>1. 0/1 Knapsack Item Selection State</span>
      <span class="wp-badge wp-badge-info"><?= e($dpResult['complexity']) ?></span>
    </div>
    <table class="wp-table">
      <thead>
        <tr>
          <th>Campaign Initiative</th>
          <th>Category</th>
          <th>Cost (Weight wᵢ)</th>
          <th>Expected Reach (Value vᵢ)</th>
          <th>Voters / $ Ratio</th>
          <th>DP Decision</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($initiatives as $item): ?>
        <?php $isSelected = in_array($item['id'], $selectedIds, true); ?>
        <tr style="<?= $isSelected ? 'background:rgba(81, 225, 165, 0.08)' : '' ?>">
          <td style="font-weight:700;color:<?= $isSelected ? '#51e1a5' : '#8d95a8' ?>">
            <?= $isSelected ? '✓ ' : '✕ ' ?><?= e($item['name']) ?>
          </td>
          <td><span class="role-pill" style="font-size:0.65rem;padding:2px 8px"><?= e($item['category']) ?></span></td>
          <td><code>$<?= $item['cost'] ?></code></td>
          <td style="font-weight:700"><?= number_format($item['reach']) ?> voters</td>
          <td><code><?= round($item['reach'] / $item['cost'], 2) ?></code></td>
          <td>
            <?php if ($isSelected): ?>
              <span class="wp-badge wp-badge-success">CHOSEN IN OPTIMAL KNAPSACK</span>
            <?php else: ?>
              <span class="wp-badge" style="background:#2a2e3d;color:#8d95a8">OMITTED (BUDGET BOUND)</span>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

<?php layout_end(); ?>
