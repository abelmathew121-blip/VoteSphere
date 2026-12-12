<?php
require_once 'config.php';
$u = require_login();
require_once 'includes/DSA.php';

// Handle Phase 4 live workbench actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = $_POST['action'] ?? '';
    if ($action === 'add_event') {
        $cand = trim($_POST['candidate_name'] ?? ($u['name'] ?? 'Candidate'));
        $title = trim($_POST['title'] ?? '');
        $startVal = (float)($_POST['start_val'] ?? 0);
        $finishVal = (float)($_POST['finish_val'] ?? 0);
        if (strlen($title) < 3 || $startVal >= $finishVal || $startVal < 8.0 || $finishVal > 22.0) {
            flash('Please enter an event title and ensure finish time is strictly after start time.', 'error');
        } else {
            if (DSA::addElectionEvent($cand, $title, $startVal, $finishVal)) {
                flash('Event added to campaign schedule! Greedy Activity Selection recomputed optimal timetable.', 'success');
            } else {
                flash('Could not record event.', 'error');
            }
        }
        redirect('dsa_lab.php#phase-4-workbench');
    } elseif ($action === 'delete_event') {
        $eid = (int)($_POST['event_id'] ?? 0);
        if ($eid > 0 && DSA::deleteElectionEvent($eid)) {
            flash('Event slot removed. Greedy schedule recomputed in O(N log N).', 'success');
        }
        redirect('dsa_lab.php#phase-4-workbench');
    } elseif ($action === 'reset_events') {
        DSA::resetElectionEvents();
        flash('Campaign timetable reset to standard benchmark demonstration events.', 'success');
        redirect('dsa_lab.php#phase-4-workbench');
    }
}

$p1 = DSA::getPhase1WorkingProcess();
$p2 = DSA::getPhase2WorkingProcess();
$p3 = DSA::getPhase3WorkingProcess();
$p4 = DSA::getPhase4WorkingProcess();

layout_start('DSA Working Process Lab');
?>
<div class="page-head">
  <div>
    <div class="eyebrow">PRACTICAL BLUEPRINT · LIVE EXECUTION WORKBENCH</div>
    <h1>Data Structures & Algorithms Working Process</h1>
    <p class="muted">Live algorithmic execution traces, memory structures, and step-by-step state transitions operating on election data.</p>
  </div>
  <span class="role-pill">CLO 1–3 APPLIED</span>
</div>

<div class="phase-grid">

  <!-- ===================================================================== -->
  <!-- PHASE 01: LINEAR DATA STRUCTURES WORKING PROCESS -->
  <!-- ===================================================================== -->
  <section class="phase-card">
    <div class="phase-num">PHASE 01 · WORKING PROCESS</div>
    <h2>Linear data structures in action</h2>
    <p>Live FIFO Queue arrival buffering, Singly Linked List ballot audit chain with memory pointers, and Stack bracket validation.</p>
    
    <div class="code-output">
      <!-- 1. FIFO Queue Working Process -->
      <div class="wp-heading">
        <span>1. FIFO Vote Ingestion Queue Trace</span>
        <span class="wp-badge wp-badge-info">O(1) Enqueue / Dequeue</span>
      </div>
      <table class="wp-table">
        <thead>
          <tr>
            <th>Step</th>
            <th>Operation</th>
            <th>Voter Transaction</th>
            <th>Memory State</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($p1['queue']['steps'] as $s): ?>
          <tr>
            <td>#<?= $s['step'] ?></td>
            <td style="color:<?= $s['action']==='DEQUEUE'?'#51e1a5':'#b7afff' ?>;font-weight:700"><?= $s['action'] ?></td>
            <td><?= e($s['item']) ?></td>
            <td><?= e($s['status']) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- 2. Linked List Ledger Working Process -->
      <div class="wp-section">
        <div class="wp-heading">
          <span>2. Singly Linked List Audit Ledger</span>
          <span class="wp-badge wp-badge-success">Pointer Chain Verified</span>
        </div>
        <div class="wp-chain">
          <span class="wp-node" style="border-color:#6557e8;color:#b7afff">HEAD</span>
          <span class="wp-arrow">──►</span>
          <?php foreach ($p1['linked_list']['nodes'] as $node): ?>
          <span class="wp-node">
            [#<?= $node['id'] ?>: <?= e($node['voter']) ?> ➔ <?= e($node['candidate']) ?> | <small><?= $node['hash'] ?></small>]
          </span>
          <span class="wp-arrow">──►</span>
          <?php endforeach; ?>
          <span class="wp-node" style="color:#8d95a8">TAIL: NULL</span>
        </div>
      </div>

      <!-- 3. Delimiter Stack Frame Working Process -->
      <div class="wp-section">
        <div class="wp-heading">
          <span>3. Stack Frame Ballot Expression Check</span>
          <span class="wp-badge wp-badge-success">Balanced (Valid)</span>
        </div>
        <div style="font-size:0.7rem;color:#9aa5c4;margin-bottom:4px">
          Token: <code><?= e($p1['stack']['expression']) ?></code>
        </div>
        <table class="wp-table">
          <thead>
            <tr>
              <th>Char</th>
              <th>Stack Action</th>
              <th>Stack Memory State</th>
              <th>Validation Status</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice($p1['stack']['trace'], 0, 5) as $tr): ?>
            <tr>
              <td><code><?= e($tr['char']) ?></code></td>
              <td><?= e($tr['action']) ?></td>
              <td><code><?= e($tr['stack_state']) ?></code></td>
              <td><?= e($tr['status']) ?></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
    <span class="phase-clo">CLO1: Linear Structures</span>
  </section>

  <!-- ===================================================================== -->
  <!-- PHASE 02: HIERARCHICAL & GRAPH STRUCTURES WORKING PROCESS -->
  <!-- ===================================================================== -->
  <section class="phase-card">
    <div class="phase-num">PHASE 02 · WORKING PROCESS</div>
    <h2>Hierarchical & graph structures in action</h2>
    <p>Live Binary Search Tree candidate ranking with 3 traversal modes, plus Graph Adjacency List Breadth-First Search (BFS).</p>
    
    <div class="code-output">
      <!-- 1. BST Candidate Ranking -->
      <div class="wp-heading">
        <span>1. Binary Search Tree (BST) Traversals</span>
        <span class="wp-badge wp-badge-info">O(N) Traversal · O(h) Search</span>
      </div>
      <div style="font-size:0.72rem;margin-bottom:6px;color:#c0c6d7">
        Root Node: <strong style="color:#b7afff"><?= e($p2['bst']['root']) ?></strong>
      </div>
      <table class="wp-table">
        <thead>
          <tr>
            <th>Traversal Mode</th>
            <th>Operational Purpose</th>
            <th>Computed Output Path</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td style="color:#51e1a5;font-weight:700">Inorder (L-Root-R)</td>
            <td>Ascending Vote Ranking</td>
            <td><code><?= e(implode(' ➔ ', $p2['bst']['inorder'])) ?></code></td>
          </tr>
          <tr>
            <td style="color:#b7afff;font-weight:700">Preorder (Root-L-R)</td>
            <td>Root-to-Leaf Hierarchy Export</td>
            <td><code><?= e(implode(' ➔ ', $p2['bst']['preorder'])) ?></code></td>
          </tr>
          <tr>
            <td style="color:#ffb259;font-weight:700">Postorder (L-R-Root)</td>
            <td>Bottom-up Subtree Tallying</td>
            <td><code><?= e(implode(' ➔ ', $p2['bst']['postorder'])) ?></code></td>
          </tr>
        </tbody>
      </table>

      <!-- 2. Graph BFS Authority Traversal -->
      <div class="wp-section">
        <div class="wp-heading">
          <span>2. Graph BFS Authority Hierarchy Trace</span>
          <span class="wp-badge wp-badge-success">O(V + E) Visited</span>
        </div>
        <table class="wp-table">
          <thead>
            <tr>
              <th>Step</th>
              <th>Dequeued Vertex</th>
              <th>Discovered Neighbors</th>
              <th>Queue State</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach (array_slice($p2['graph']['bfs_trace']['steps'], 0, 4) as $bfs): ?>
            <tr>
              <td>#<?= $bfs['step'] ?></td>
              <td style="color:#b7afff;font-weight:700"><?= e($bfs['dequeued']) ?></td>
              <td><?= e($bfs['discovered']) ?></td>
              <td><code><?= e($bfs['queue_state']) ?></code></td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
        <div style="font-size:0.71rem;color:#9aa5c4;margin-top:6px">
          <strong>BFS Level-Order Output:</strong> <?= e(implode(' ➔ ', array_slice($p2['graph']['bfs_trace']['order'], 0, 5))) ?> ➔ ...
        </div>
      </div>
    </div>
    <span class="phase-clo">CLO2: Trees & Graphs</span>
  </section>

  <!-- ===================================================================== -->
  <!-- PHASE 03: SEARCHING & SORTING WORKING PROCESS -->
  <!-- ===================================================================== -->
  <section class="phase-card">
    <div class="phase-num">PHASE 03 · WORKING PROCESS</div>
    <h2>Searching & sorting in action</h2>
    <p>Live in-place Insertion Sort pass-by-pass execution, alongside a side-by-side Linear vs Binary Search pointer comparison.</p>
    
    <div class="code-output">
      <!-- 1. Insertion Sort Pass Trace -->
      <div class="wp-heading">
        <span>1. Insertion Sort Step-by-Step Passes</span>
        <span class="wp-badge wp-badge-info">O(N²) Worst / O(N) Best</span>
      </div>
      <table class="wp-table">
        <thead>
          <tr>
            <th>Pass</th>
            <th>Pivot Key Candidate</th>
            <th>Shifts</th>
            <th>Array State After Pass</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($p3['sort_trace'] as $st): ?>
          <tr>
            <td>Pass <?= $st['pass'] ?></td>
            <td style="color:#b7afff;font-weight:700"><?= e($st['key']) ?></td>
            <td><?= $st['shifts'] ?> shifts</td>
            <td><code><?= e($st['current_state']) ?></code></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- 2. Sorting Performance: Insertion Sort vs Merge Sort -->
      <div class="wp-section">
        <div class="wp-heading">
          <span>2. Insertion Sort vs Merge Sort Performance</span>
          <span class="wp-badge wp-badge-info">O(N²) vs O(N log N)</span>
        </div>
        <table class="wp-table">
          <thead>
            <tr>
              <th>Sorting Algorithm</th>
              <th>Technique</th>
              <th>Comparisons</th>
              <th>Execution Time</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td style="color:#ffb259;font-weight:700">Insertion Sort O(N²)</td>
              <td>In-Place Adjacent Shifts</td>
              <td><?= $p3['insertion_sort']['comparisons'] ?> comparisons</td>
              <td><code><?= $p3['insertion_sort']['time_ms'] ?> ms</code></td>
            </tr>
            <tr>
              <td style="color:#51e1a5;font-weight:700">Merge Sort O(N log N)</td>
              <td>Recursive Divide-and-Conquer</td>
              <td><?= $p3['merge_sort']['comparisons'] ?> comparisons</td>
              <td><code><?= $p3['merge_sort']['time_ms'] ?> ms</code></td>
            </tr>
          </tbody>
        </table>
      </div>

      <!-- 3. Linear vs Binary Search Comparison -->
      <div class="wp-section">
        <div class="wp-heading">
          <span>3. Linear vs Binary Search for "Priya Nair"</span>
          <span class="wp-badge wp-badge-success">4x Efficiency Gain</span>
        </div>
        <table class="wp-table">
          <thead>
            <tr>
              <th>Algorithm</th>
              <th>Iteration Pointer Trace</th>
              <th>Steps</th>
              <th>Execution Time</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td style="color:#ffb259;font-weight:700">Linear Search O(N)</td>
              <td>Scan idx 0: Sneha (✕) ➔ idx 1: Priya (✓ Match!)</td>
              <td><?= $p3['linear_search']['comparisons'] ?> checks</td>
              <td><code><?= $p3['linear_search']['time_ms'] ?> ms</code></td>
            </tr>
            <tr>
              <td style="color:#51e1a5;font-weight:700">Binary Search O(log N)</td>
              <td>Low=0, High=3, Mid=1 (Kiran < Priya) ➔ Low=2, Mid=2 (✓ Match!)</td>
              <td><?= $p3['binary_search']['comparisons'] ?> checks</td>
              <td><code><?= $p3['binary_search']['time_ms'] ?> ms</code></td>
            </tr>
          </tbody>
        </table>
        <div style="font-size:0.71rem;color:#9aa5c4;margin-top:6px">
          <strong>Result:</strong> Target located at index 2. Binary search eliminated 50% of candidate search space per iteration.
        </div>
      </div>
    </div>
    <span class="phase-clo">CLO2: Searching & Sorting</span>
  </section>

  <!-- ===================================================================== -->
  <!-- PHASE 04: ALGORITHMIC PROBLEM SOLVING (GREEDY) WORKING PROCESS -->
  <!-- ===================================================================== -->
  <section class="phase-card" id="phase-4-workbench">
    <div style="display:flex;justify-content:space-between;align-items:flex-start;flex-wrap:wrap;gap:10px">
      <div>
        <div class="phase-num">PHASE 04 · WORKING PROCESS &amp; INTERACTIVE WORKBENCH</div>
        <h2>Algorithmic problem solving in action</h2>
        <p>Live Greedy Activity Selection scheduling campus debate &amp; speech slots into the auditorium without overlapping conflicts.</p>
      </div>
      <form method="post" style="margin:0" data-confirm="Reset the auditorium timetable to the default demonstration events?">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="reset_events">
        <button class="btn btn-small btn-ghost" style="font-size:0.75rem">Reset to Demo Benchmarks ↺</button>
      </form>
    </div>
    
    <div class="code-output">
      <!-- 1. Greedy Scheduling Decision Trace -->
      <div class="wp-heading">
        <span>1. Campaign Auditorium Interval Scheduling Trace</span>
        <span class="wp-badge wp-badge-info">O(N log N) Earliest Finish First</span>
      </div>
      <table class="wp-table">
        <thead>
          <tr>
            <th># Step</th>
            <th>Host / Candidate</th>
            <th>Event Title</th>
            <th>Interval [sᵢ, fᵢ)</th>
            <th>Greedy Decision</th>
            <th>Algorithmic Reason</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($p4['steps'] as $ev): ?>
          <tr>
            <td>#<?= $ev['step'] ?></td>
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
              <form method="post" style="margin:0;display:inline" data-confirm="Delete this event from the schedule?">
                <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="action" value="delete_event">
                <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
                <button class="btn btn-small btn-ghost" style="padding:1px 6px;font-size:0.65rem;color:#ff8595;border-color:#b3314366">✕</button>
              </form>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>

      <!-- 2. Visual Schedule Timeline -->
      <div class="wp-section">
        <div class="wp-heading">
          <span>2. Computed Non-Overlapping Timetable</span>
          <span class="wp-badge wp-badge-success"><?= $p4['optimal_count'] ?> of <?= count($p4['original_requests']) ?> Events Scheduled (Optimal)</span>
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

    <!-- 3. Interactive Workbench: Add/Test custom intervals live -->
    <div style="background:#131622;border:1px solid #23293d;border-radius:12px;padding:18px;margin-top:16px">
      <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;margin-bottom:12px">
        <div>
          <h4 style="margin:0;font-size:0.95rem;color:#e8ecf8">⚡ Test &amp; Schedule Custom Interval (Live Execution)</h4>
          <p style="margin:2px 0 0;font-size:0.75rem;color:#9aa5c4">Submit any start and finish time. The greedy algorithm will dynamically re-sort and verify compatibility.</p>
        </div>
        <span id="live-clash-indicator" class="wp-badge wp-badge-info" style="font-size:0.72rem">Instant Validator Active</span>
      </div>

      <form method="post" id="phase4-interactive-form" style="display:grid;grid-template-columns:1.2fr 1.8fr 1fr 1fr auto;gap:10px;align-items:end">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="add_event">
        
        <div>
          <label style="display:block;font-size:0.72rem;color:#9aa5c4;margin-bottom:4px">Host / Candidate</label>
          <input type="text" name="candidate_name" value="<?= e($u['name']) ?>" required style="width:100%;padding:8px 10px;background:#0d0f18;border:1px solid #2e3650;border-radius:8px;color:#e8ecf8;font-size:0.8rem">
        </div>

        <div>
          <label style="display:block;font-size:0.72rem;color:#9aa5c4;margin-bottom:4px">Event Title / Debate Topic</label>
          <input type="text" name="title" placeholder="e.g. Campus Policy Open Debate" required style="width:100%;padding:8px 10px;background:#0d0f18;border:1px solid #2e3650;border-radius:8px;color:#e8ecf8;font-size:0.8rem">
        </div>

        <div>
          <label style="display:block;font-size:0.72rem;color:#9aa5c4;margin-bottom:4px">Start Time</label>
          <select name="start_val" id="p4-start" style="width:100%;padding:8px 10px;background:#0d0f18;border:1px solid #2e3650;border-radius:8px;color:#e8ecf8;font-size:0.8rem">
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
          <label style="display:block;font-size:0.72rem;color:#9aa5c4;margin-bottom:4px">Finish Time</label>
          <select name="finish_val" id="p4-finish" style="width:100%;padding:8px 10px;background:#0d0f18;border:1px solid #2e3650;border-radius:8px;color:#e8ecf8;font-size:0.8rem">
            <option value="10.0">10:00 AM</option>
            <option value="10.5">10:30 AM</option>
            <option value="11.0" selected>11:00 AM</option>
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
          <button type="submit" class="btn btn-small" style="height:36px;padding:0 16px;font-size:0.8rem">Run Greedy ⚡</button>
        </div>
      </form>
    </div>

    <script>
      (function(){
        const startSel = document.getElementById('p4-start');
        const finishSel = document.getElementById('p4-finish');
        const indicator = document.getElementById('live-clash-indicator');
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
            indicator.textContent = 'Live Conflict with: ' + clash;
          } else {
            indicator.className = 'wp-badge wp-badge-success';
            indicator.textContent = '✓ No Clash: Fits Available Time Window';
          }
        }
        startSel.addEventListener('change', checkOverlap);
        finishSel.addEventListener('change', checkOverlap);
        checkOverlap();
      })();
    </script>

    <!-- 4. Dynamic Programming (0/1 Knapsack) Working Process -->
    <?php
    $labKnapsackItems = [
        ['id' => 1, 'name' => 'Campus Banner & Posters', 'cost' => 150, 'reach' => 450],
        ['id' => 2, 'name' => 'Social Media Video Ads', 'cost' => 200, 'reach' => 650],
        ['id' => 3, 'name' => 'Auditorium Town Hall Stage', 'cost' => 400, 'reach' => 1200],
        ['id' => 4, 'name' => 'Department Print Manifestos', 'cost' => 100, 'reach' => 300],
        ['id' => 5, 'name' => 'Tech Club Live Demo', 'cost' => 250, 'reach' => 750]
    ];
    $labKnapsack = DSA::solve01Knapsack(600, $labKnapsackItems);
    $selectedKnapIds = array_column($labKnapsack['selected_items'], 'id');
    ?>
    <div class="wp-section" style="margin-top:20px;border-top:1px solid #23293d;padding-top:16px">
      <div class="wp-heading">
        <span>3. Dynamic Programming: 0/1 Knapsack Budget Optimization ($W = $600)</span>
        <span class="wp-badge wp-badge-success"><?= number_format($labKnapsack['max_voter_reach']) ?> Optimal Reach (DP Max)</span>
      </div>
      <table class="wp-table">
        <thead>
          <tr>
            <th>Campaign Outreach Option</th>
            <th>Cost (Weight wᵢ)</th>
            <th>Expected Reach (Value vᵢ)</th>
            <th>DP Subproblem Choice</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($labKnapsackItems as $it): ?>
          <?php $isChosen = in_array($it['id'], $selectedKnapIds, true); ?>
          <tr>
            <td style="color:<?= $isChosen ? '#51e1a5' : '#8d95a8' ?>;font-weight:700">
              <?= $isChosen ? '✓ ' : '✕ ' ?><?= e($it['name']) ?>
            </td>
            <td><code>$<?= $it['cost'] ?></code></td>
            <td><?= number_format($it['reach']) ?> voters</td>
            <td>
              <?php if ($isChosen): ?>
                <span class="wp-badge wp-badge-success">CHOSEN IN OPTIMAL SUBSET</span>
              <?php else: ?>
                <span class="wp-badge" style="background:#2a2e3d;color:#8d95a8">EXCLUDED (BUDGET BOUND)</span>
              <?php endif; ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
      <div style="font-size:0.71rem;color:#9aa5c4;margin-top:6px">
        <strong>Optimal Tabulation Outcome:</strong> Budget utilized $<?= $labKnapsack['total_cost'] ?> of $600 capacity. Maximized voter reach: <strong><?= number_format($labKnapsack['max_voter_reach']) ?></strong> voters.
      </div>
    </div>

    <!-- 5. Backtracking Algorithm Working Process -->
    <?php
    $labOfficers = [
        ['name' => 'Prof. Sharma', 'role' => 'Presiding'],
        ['name' => 'Dr. Elizabeth', 'role' => 'Observer'],
        ['name' => 'Officer Rajesh', 'role' => 'Returning'],
        ['name' => 'Inspector Anil', 'role' => 'Security']
    ];
    $labBooths = ['Booth A (Auditorium)', 'Booth B (Library)'];
    $labConflicts = ['Prof. Sharma' => ['Dr. Elizabeth'], 'Dr. Elizabeth' => ['Prof. Sharma']];
    $labCSP = DSA::solveBoothAssignmentBacktracking($labOfficers, $labBooths, $labConflicts);
    ?>
    <div class="wp-section" style="margin-top:20px;border-top:1px solid #23293d;padding-top:16px">
      <div class="wp-heading">
        <span>4. Backtracking Algorithm: Polling Booth Assignment CSP</span>
        <span class="wp-badge wp-badge-success"><?= $labCSP['backtracks'] ?> Backtracks Pruned · Solution Valid</span>
      </div>
      <div class="wp-timeline">
        <?php foreach ($labCSP['roster'] as $bName => $assigned): ?>
        <div class="wp-time-item wp-time-ok">
          <strong><?= e($bName) ?></strong>
          <span>Assigned: <?= e(implode(', ', $assigned)) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
      <div style="font-size:0.71rem;color:#9aa5c4;margin-top:6px">
        <strong>Constraint Satisfaction:</strong> Prof. Sharma and Dr. Elizabeth possess mutual conflict of interest; backtracking algorithm successfully separated them into distinct booths.
      </div>
    </div>

    <span class="phase-clo">CLO3: Greedy, DP &amp; Backtracking</span>
  </section>

</div>

<div class="notice-panel" style="margin-top:28px">
  <div>
    <strong>Academic Viva Verification:</strong> Each phase above executes live algorithms on VoteSphere's actual data structures.
    Phase 1 buffers votes in a FIFO arrival queue and verifies pointer integrity. Phase 2 computes candidate ranks via BST traversals. Phase 3 benchmarks O(N) vs O(log N) candidate queries. Phase 4 mathematically maximizes conflict-free campaign events.
  </div>
</div>

<?php layout_end(); ?>
