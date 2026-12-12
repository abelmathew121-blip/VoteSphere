<?php
require_once 'config.php';
require_once 'includes/DSA.php';
$u = require_role('admin');
verify_csrf();
if($_SERVER['REQUEST_METHOD']==='POST'){
 $action=$_POST['action']??'';
 try{
  if($action==='create_election'){
   $title=trim($_POST['title']??'');$desc=trim($_POST['description']??'');$start=str_replace('T',' ',$_POST['starts_at']??'');$end=str_replace('T',' ',$_POST['ends_at']??'');
   $status=$_POST['initial_status']??'open';
   if(!in_array($status,['draft','open'],true))$status='open';
   if(strlen($title)<3||!$start||!$end||strtotime($end)<=strtotime($start)) throw new RuntimeException('Enter a title and a valid start/end time.');
   $st=db()->prepare('INSERT INTO elections(title,description,starts_at,ends_at,status,created_by) VALUES(?,?,?,?,?,?)');
   $st->execute([$title,$desc,$start,$end,$status,$u['id']]);flash('Election created with status ' . ucfirst($status) . '.');
  }elseif($action==='start_election'){
   $id=(int)$_POST['id'];
   // Immediately start election: set status to open, start time to NOW (or earlier), end time at least 7 days ahead
   $st=db()->prepare("UPDATE elections SET status='open', starts_at=LEAST(starts_at, NOW()), ends_at=GREATEST(ends_at, DATE_ADD(NOW(), INTERVAL 7 DAY)) WHERE id=?");
   $st->execute([$id]);
   flash('Election started immediately and is now OPEN for voting.');
  }elseif($action==='end_election'){
   $id=(int)$_POST['id'];
   // Immediately end election: set status to closed, end time to NOW
   $st=db()->prepare("UPDATE elections SET status='closed', ends_at=NOW() WHERE id=?");
   $st->execute([$id]);
   flash('Election ended immediately. Voting is now CLOSED.');
  }elseif($action==='publish'){
   $id=(int)$_POST['id'];
   // Admin can publish results at anytime! Automatically closes voting and sets ends_at = NOW if still open
   $st=db()->prepare("UPDATE elections SET results_published=1, status='closed', ends_at=LEAST(ends_at, NOW()) WHERE id=?");
   $st->execute([$id]);
   flash('Results published! Outcomes are now live and visible to everyone on the Results page.');
  }elseif($action==='unpublish'){
   $id=(int)$_POST['id'];
   $st=db()->prepare("UPDATE elections SET results_published=0 WHERE id=?");
   $st->execute([$id]);
   flash('Results unpublished from the public Results page.');
  }elseif($action==='status'){
   $id=(int)$_POST['id'];$status=$_POST['status']??'draft';
   if(!in_array($status,['draft','open','closed'],true))throw new RuntimeException('Invalid status.');
   if($status==='open'){
    $st=db()->prepare("UPDATE elections SET status='open', starts_at=LEAST(starts_at, NOW()), ends_at=GREATEST(ends_at, DATE_ADD(NOW(), INTERVAL 7 DAY)) WHERE id=?");
    $st->execute([$id]);
   }elseif($status==='closed'){
    $st=db()->prepare("UPDATE elections SET status='closed', ends_at=LEAST(ends_at, NOW()) WHERE id=?");
    $st->execute([$id]);
   }else{
    $st=db()->prepare('UPDATE elections SET status=? WHERE id=?');$st->execute([$status,$id]);
   }
   flash('Election status updated to ' . ucfirst($status) . '.');
  }elseif($action==='approve'){
   $id=(int)$_POST['id'];$approved=(int)($_POST['approved']??0);$st=db()->prepare('UPDATE candidates SET approved=? WHERE id=?');$st->execute([$approved?1:0,$id]);flash($approved?'Candidate approved.':'Candidate approval removed.');
  }elseif($action==='assign_candidate'){
   $eid=(int)($_POST['election_id']??0);$uid=(int)($_POST['user_id']??0);$manifesto=trim($_POST['manifesto']??'');
   if(!$eid||!$uid) throw new RuntimeException('Please select both an election and a candidate.');
   $st=db()->prepare('INSERT INTO candidates(election_id,user_id,manifesto,approved) VALUES(?,?,?,1) ON DUPLICATE KEY UPDATE manifesto=VALUES(manifesto), approved=1');
   $st->execute([$eid,$uid,$manifesto]);flash('Candidate assigned and approved for the election.');
  }elseif($action==='remove_candidate'){
   $cid=(int)($_POST['candidate_id']??0);
   $st=db()->prepare('DELETE FROM candidates WHERE id=?');$st->execute([$cid]);flash('Candidate removed from election.');
  }elseif($action==='add_event'){
   $title=trim($_POST['title']??'');
   $cand=trim($_POST['candidate_name']??'Election Committee');
   $startVal=(float)($_POST['start_val']??0);
   $finishVal=(float)($_POST['finish_val']??0);
   if(strlen($title)>=3 && $startVal < $finishVal){
     DSA::addElectionEvent($cand, $title, $startVal, $finishVal);
     flash('Campaign event added to auditorium schedule. Greedy algorithm recomputed.');
   } else {
     flash('Invalid event details or times.', 'error');
   }
  }elseif($action==='delete_event'){
   $eid=(int)($_POST['event_id']??0);
   if($eid>0 && DSA::deleteElectionEvent($eid)){
     flash('Event removed from schedule.');
   }
  }elseif($action==='reset_events'){
   DSA::resetElectionEvents();
   flash('Campaign auditorium timetable reset to initial demonstration state.');
  }
 }catch(Throwable $ex){
    if ($ex instanceof PDOException && $ex->getCode() === '23000') {
        flash('Candidate is already assigned to this election.', 'info');
    } else {
        flash($ex instanceof RuntimeException ? $ex->getMessage() : 'Action could not be completed.', 'error');
    }
 }
 redirect('admin.php');
}

$elections=db()->query("SELECT e.*,(SELECT COUNT(*) FROM votes v WHERE v.election_id=e.id) vote_count,(SELECT COUNT(*) FROM candidates c WHERE c.election_id=e.id AND c.approved=1) candidate_count FROM elections e ORDER BY e.created_at DESC")->fetchAll();
$pending=db()->query("SELECT c.id,c.manifesto,e.title election_title,u.name,u.email FROM candidates c JOIN elections e ON e.id=c.election_id JOIN users u ON u.id=c.user_id WHERE c.approved=0 ORDER BY c.created_at ASC")->fetchAll();
$candidate_users=db()->query("SELECT id, name, email FROM users WHERE role='candidate' ORDER BY name ASC")->fetchAll();
$all_candidates=db()->query("SELECT c.id, c.election_id, c.approved, c.manifesto, e.title election_title, u.name, u.email FROM candidates c JOIN elections e ON e.id=c.election_id JOIN users u ON u.id=c.user_id ORDER BY e.title ASC, u.name ASC")->fetchAll();
$users=(int)db()->query('SELECT COUNT(*) FROM users')->fetchColumn();
$voters=(int)db()->query("SELECT COUNT(*) FROM users WHERE role='voter'")->fetchColumn();
$votes=(int)db()->query('SELECT COUNT(*) FROM votes')->fetchColumn();
layout_start('Admin console');?>
<div class="page-head"><div><div class="eyebrow">CONTROL CENTRE</div><h1>Admin console</h1><p class="muted">Instant election controls: start, end, publish results at any time, and manage candidates.</p></div><span class="role-pill role-admin">Administrator</span></div>
<div class="stats-grid"><div class="stat-card"><span class="stat-label">Registered accounts</span><strong><?=$users?></strong><span class="stat-foot">All roles</span></div><div class="stat-card"><span class="stat-label">Voters</span><strong><?=$voters?></strong><span class="stat-foot">Registered voter accounts</span></div><div class="stat-card"><span class="stat-label">Votes recorded</span><strong><?=$votes?></strong><span class="stat-foot">Across all elections</span></div></div>

<!-- Quick Election Management Operations -->
<section class="panel table-panel">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">INSTANT ACTIONS</div>
      <h2>Manage elections &amp; Instant Controls</h2>
      <p class="muted">Start, end, or publish election outcomes instantly with a single click.</p>
    </div>
  </div>
  <div class="table-wrap">
    <table>
      <thead>
        <tr>
          <th>Election</th>
          <th>Status</th>
          <th>Ballot Candidates</th>
          <th>Votes Cast</th>
          <th>Live Controls (Start / End)</th>
          <th>Results Publishing</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($elections as $el):?>
        <tr>
          <td>
            <b><a href="election.php?id=<?=(int)$el['id']?>" style="color:inherit;text-decoration:none;"><?=e($el['title'])?> ↗</a></b>
            <small><?=e(date('M j, Y g:i A',strtotime($el['starts_at'])))?> &ndash; <?=e(date('M j, Y g:i A',strtotime($el['ends_at'])))?></small>
          </td>
          <td>
            <?php if($el['status']==='open'):?>
              <span class="status status-open"><span class="live-dot"></span> Open</span>
            <?php elseif($el['status']==='closed'):?>
              <span class="status status-closed">Closed</span>
            <?php else:?>
              <span class="status status-draft">Draft</span>
            <?php endif;?>
          </td>
          <td><strong><?=(int)$el['candidate_count']?></strong> approved</td>
          <td><strong><?=(int)$el['vote_count']?></strong> votes</td>
          <td>
            <div class="action-stack">
              <?php if($el['status']==='open'):?>
                <!-- End Election Button -->
                <form method="post" data-confirm="End this election now? Voting will be stopped immediately.">
                  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                  <input type="hidden" name="action" value="end_election">
                  <input type="hidden" name="id" value="<?=(int)$el['id']?>">
                  <button class="btn btn-small" style="background:#dc3545;box-shadow:none;">⏹ End Election Now</button>
                </form>
              <?php else:?>
                <!-- Start Election Button -->
                <form method="post" data-confirm="Start this election now? It will open for voting immediately.">
                  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                  <input type="hidden" name="action" value="start_election">
                  <input type="hidden" name="id" value="<?=(int)$el['id']?>">
                  <button class="btn btn-small" style="background:#18875b;box-shadow:none;">▶ Start Election Now</button>
                </form>
              <?php endif;?>
              <a class="btn btn-small btn-ghost" href="election.php?id=<?=(int)$el['id']?>">Ballot ↗</a>
            </div>
          </td>
          <td>
            <div class="action-stack">
              <?php if(!$el['results_published']):?>
                <!-- Publish Results Button (Anytime) -->
                <form method="post" data-confirm="Publish results immediately to the public Results page? This will also close the election if still open.">
                  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                  <input type="hidden" name="action" value="publish">
                  <input type="hidden" name="id" value="<?=(int)$el['id']?>">
                  <button class="btn btn-small" style="background:var(--purple);box-shadow:none;">📊 Publish Results</button>
                </form>
              <?php else:?>
                <span class="status" style="background:#eafaf1;color:#18875b;font-weight:700;">✓ Published</span>
                <a class="btn btn-small btn-ghost" href="results.php">View ↗</a>
                <form method="post" data-confirm="Unpublish these results from public view?">
                  <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
                  <input type="hidden" name="action" value="unpublish">
                  <input type="hidden" name="id" value="<?=(int)$el['id']?>">
                  <button class="btn btn-small btn-ghost" style="color:#777;">↩ Unpublish</button>
                </form>
              <?php endif;?>
            </div>
          </td>
        </tr>
        <?php endforeach;?>
      </tbody>
    </table>
  </div>
  <?php if(!$elections):?><p class="muted">No elections created yet.</p><?php endif;?>
</section>

<div class="admin-columns">
  <!-- Create Election -->
  <section class="panel">
    <div class="panel-heading"><div><div class="eyebrow">NEW ELECTION</div><h2>Create an election</h2></div><span class="panel-icon">＋</span></div>
    <form method="post" class="form-grid">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <input type="hidden" name="action" value="create_election">
      <label class="full">Election title<input name="title" required minlength="3" placeholder="e.g. Student Council 2026"></label>
      <label class="full">Description<textarea name="description" rows="2" placeholder="What is this election about?"></textarea></label>
      <label>Starts at<input type="datetime-local" name="starts_at" required value="<?=date('Y-m-d\TH:i')?>"></label>
      <label>Ends at<input type="datetime-local" name="ends_at" required value="<?=date('Y-m-d\TH:i', strtotime('+7 days'))?>"></label>
      <label class="full">Initial status
        <select name="initial_status">
          <option value="open">Open (Ready for voting immediately)</option>
          <option value="draft">Draft (Hidden from voting until opened)</option>
        </select>
      </label>
      <button class="btn full">Create election ↗</button>
    </form>
  </section>

  <!-- Direct Candidate Assignment -->
  <section class="panel">
    <div class="panel-heading"><div><div class="eyebrow">CANDIDATE SETUP</div><h2>Assign candidate to election</h2></div><span class="panel-icon">👤</span></div>
    <form method="post" class="form-grid">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <input type="hidden" name="action" value="assign_candidate">
      <label class="full">Choose election
        <select name="election_id" required>
          <?php if(!$elections):?><option value="">No elections available</option><?php endif;?>
          <?php foreach($elections as $el):?>
            <option value="<?=(int)$el['id']?>"><?=e($el['title'])?> (<?=e(ucfirst($el['status']))?>)</option>
          <?php endforeach;?>
        </select>
      </label>
      <label class="full">Choose candidate account
        <select name="user_id" required>
          <?php if(!$candidate_users):?><option value="">No registered candidates found</option><?php endif;?>
          <?php foreach($candidate_users as $cu):?>
            <option value="<?=(int)$cu['id']?>"><?=e($cu['name'])?> (<?=e($cu['email'])?>)</option>
          <?php endforeach;?>
        </select>
      </label>
      <label class="full">Manifesto / Campaign note (optional)
        <textarea name="manifesto" rows="2" placeholder="Brief campaign manifesto or statement..."></textarea>
      </label>
      <button class="btn full" <?=!$elections||!$candidate_users?'disabled':''?>>Assign &amp; Approve Candidate ↗</button>
    </form>
  </section>
</div>

<!-- Pending Approvals & Assigned Candidates -->
<?php
$candList = new LinkedRecordList();
foreach ($all_candidates as $ac) {
    $candList->insert($ac);
}
$candNodes = $candList->traverse();
?>
<div class="admin-columns" style="margin-top:20px;">
  <section class="panel">
    <div class="panel-heading"><div><div class="eyebrow">REVIEW QUEUE · PHASE 1 FIFO QUEUE</div><h2>Self-nominated candidates</h2></div><span class="count-badge"><?=count($pending)?></span></div>
    <?php if(!$pending):?><div class="small-empty">No pending candidate self-nominations.</div><?php endif;?>
    <?php foreach($pending as $p):?>
      <div class="approval-item">
        <div class="mini-avatar"><?=e(strtoupper(substr($p['name'],0,1)))?></div>
        <div class="approval-info">
          <b><?=e($p['name'])?></b>
          <small>Election: <?=e($p['election_title'])?></small>
          <small><?=e($p['email'])?></small>
          <?php if($p['manifesto']):?><small class="muted">"<?=e($p['manifesto'])?>"</small><?php endif;?>
        </div>
        <form method="post">
          <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
          <input type="hidden" name="action" value="approve">
          <input type="hidden" name="id" value="<?=(int)$p['id']?>">
          <input type="hidden" name="approved" value="1">
          <button class="btn btn-small">Approve</button>
        </form>
      </div>
    <?php endforeach;?>
  </section>

  <section class="panel">
    <div class="panel-heading"><div><div class="eyebrow">BALLOT ROSTER · PHASE 1 SINGLY LINKED LIST</div><h2>Approved candidates on ballots</h2></div><span class="count-badge"><?=count($candNodes)?> Nodes</span></div>
    
    <!-- Live Linked List Visual Pointer Chain -->
    <div class="code-output" style="margin-bottom:14px;padding:12px">
      <div class="wp-chain">
        <span class="wp-node" style="border-color:#6557e8;color:#b7afff">HEAD</span>
        <span class="wp-arrow">──►</span>
        <?php if ($candNodes): ?>
          <?php foreach ($candNodes as $cn): ?>
          <span class="wp-node">
            [#<?= (int)$cn['id'] ?>: <?= e($cn['name']) ?> | ptr: 0x<?= substr(md5((string)$cn['id']), 0, 4) ?>]
          </span>
          <span class="wp-arrow">──►</span>
          <?php endforeach; ?>
        <?php else: ?>
          <span class="wp-node" style="color:#9aa5c4">[Empty Linked List]</span>
          <span class="wp-arrow">──►</span>
        <?php endif; ?>
        <span class="wp-node" style="color:#8d95a8">TAIL: NULL</span>
      </div>
    </div>

    <?php if(!$all_candidates):?><div class="small-empty">No candidates assigned to any election yet. Use the form above to assign one.</div><?php endif;?>
    <?php foreach($all_candidates as $ac):?>
      <div class="approval-item">
        <div class="mini-avatar"><?=e(strtoupper(substr($ac['name'],0,1)))?></div>
        <div class="approval-info">
          <b><?=e($ac['name'])?></b>
          <small>Election: <strong><?=e($ac['election_title'])?></strong></small>
          <small><?=e($ac['email'])?> &bull; <span class="status <?=$ac['approved']?'status-open':'status-draft'?>"><?=$ac['approved']?'Approved':'Pending'?></span></small>
        </div>
        <form method="post" data-confirm="Remove this candidate from the election?">
          <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
          <input type="hidden" name="action" value="remove_candidate">
          <input type="hidden" name="candidate_id" value="<?=(int)$ac['id']?>">
          <button class="btn btn-small btn-ghost" style="color:#b33143;border-color:#f8d7da;">Remove (Delete Node)</button>
        </form>
      </div>
    <?php endforeach;?>
  </section>
</div>

<?php
require_once 'includes/DSA.php';
$p4 = DSA::getPhase4WorkingProcess();
?>
<section class="panel" style="margin-top:28px" id="auditorium-scheduler">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">PHASE 4 IN WORKING CONDITION · GREEDY ALGORITHM</div>
      <h2>Auditorium Campaign Event Scheduler</h2>
      <p class="muted">Greedy Activity Selection resolves campaign time-slot collisions with O(N log N) optimal scheduling.</p>
    </div>
    <div style="display:flex;gap:10px;align-items:center;flex-wrap:wrap">
      <span class="wp-badge wp-badge-success" style="padding:6px 12px;font-size:0.75rem"><?= $p4['optimal_count'] ?> Approved Events</span>
      <form method="post" style="margin:0" data-confirm="Reset the campaign timetable to the default demonstration events?">
        <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
        <input type="hidden" name="action" value="reset_events">
        <button class="btn btn-small btn-ghost" style="font-size:0.75rem">Reset to Default Demo ↺</button>
      </form>
    </div>
  </div>

  <div class="code-output">
    <div class="wp-heading">
      <span>1. Interval Conflict Detection &amp; Decision Trace</span>
      <span class="wp-badge wp-badge-info">Earliest Finish First</span>
    </div>
    <table class="wp-table">
      <thead>
        <tr>
          <th>Candidate / Host</th>
          <th>Requested Event</th>
          <th>Time Interval</th>
          <th>Greedy Decision</th>
          <th>Algorithmic Reason</th>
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
              <span class="wp-badge wp-badge-danger">REJECTED</span>
            <?php endif; ?>
          </td>
          <td style="font-size:0.69rem"><?= e($ev['reason']) ?></td>
          <td>
            <form method="post" style="margin:0;display:inline" data-confirm="Remove this event from the auditorium schedule?">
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
        <span>2. Certified Auditorium Schedule</span>
        <span class="wp-badge wp-badge-success">Optimal Capacity (0 Clashes)</span>
      </div>
      <div class="wp-timeline">
        <?php foreach ($p4['selected'] as $sel): ?>
        <div class="wp-time-item wp-time-ok">
          <strong>✓ <?= e($sel['candidate']) ?>: <?= e($sel['title']) ?></strong>
          <span><?= e($sel['start']) ?> – <?= e($sel['end']) ?></span>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>

  <!-- Admin Interactive Form to schedule candidate events -->
  <div style="background:#f9faff;border:1px solid #e1e4ed;border-radius:16px;padding:22px;margin-top:22px">
    <div style="margin-bottom:12px">
      <h3 style="margin:0 0 5px;font-size:1.1rem">➕ Add Campaign Debate or Speech to Schedule</h3>
      <p class="muted" style="margin:0;font-size:0.82rem">Add a candidate or committee debate. The Greedy Activity Selection algorithm will immediately recalculate the conflict-free schedule.</p>
    </div>

    <form method="post" style="display:grid;grid-template-columns:1.5fr 2fr 1fr 1fr auto;gap:12px;align-items:end">
      <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
      <input type="hidden" name="action" value="add_event">

      <div>
        <label style="display:block;font-size:0.78rem;font-weight:700;margin-bottom:5px">Host / Candidate</label>
        <input type="text" name="candidate_name" required placeholder="e.g. Priya Nair" style="width:100%;padding:9px 11px;border:1px solid #d1d5db;border-radius:9px;font-size:0.85rem">
      </div>

      <div>
        <label style="display:block;font-size:0.78rem;font-weight:700;margin-bottom:5px">Event Title</label>
        <input type="text" name="title" required placeholder="e.g. Student Rights Open Forum" style="width:100%;padding:9px 11px;border:1px solid #d1d5db;border-radius:9px;font-size:0.85rem">
      </div>

      <div>
        <label style="display:block;font-size:0.78rem;font-weight:700;margin-bottom:5px">Start Time</label>
        <select name="start_val" style="width:100%;padding:9px 11px;border:1px solid #d1d5db;border-radius:9px;font-size:0.85rem">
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
        <label style="display:block;font-size:0.78rem;font-weight:700;margin-bottom:5px">Finish Time</label>
        <select name="finish_val" style="width:100%;padding:9px 11px;border:1px solid #d1d5db;border-radius:9px;font-size:0.85rem">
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
        <button type="submit" class="btn" style="height:38px;padding:0 18px;font-size:0.84rem">Schedule Event ↗</button>
      </div>
    </form>
  </div>
</section>

<!-- ======================================================================= -->
<!-- PHASE 2 IN ACTION: PLATFORM ELECTION HIERARCHY GRAPH (BFS & DFS) -->
<!-- ======================================================================= -->
<?php
$adminGraph = new Graph();
$adminNode = "Admin ({$u['name']})";
foreach ($elections as $el) {
    $elNode = "Election #{$el['id']} ({$el['title']})";
    $adminGraph->addEdge($adminNode, $elNode);
}
foreach ($all_candidates as $ac) {
    $elId = (int)($ac['election_id'] ?? 0);
    $elTitle = (string)($ac['election_title'] ?? 'Election');
    $elNode = $elId > 0 ? "Election #{$elId} ({$elTitle})" : "Election ({$elTitle})";
    $candNode = "Candidate {$ac['name']}";
    $adminGraph->addEdge($elNode, $candNode);
}
// Add voters if available
$recentVotes = db()->query("SELECT u.name voter_name, cu.name candidate_name FROM votes v JOIN users u ON u.id=v.voter_id JOIN candidates c ON c.id=v.candidate_id JOIN users cu ON cu.id=c.user_id LIMIT 6")->fetchAll();
foreach ($recentVotes as $rv) {
    $adminGraph->addEdge("Candidate {$rv['candidate_name']}", "Voter {$rv['voter_name']}");
}

$bfsResult = $adminGraph->bfs($adminNode);
$dfsResult = $adminGraph->dfs($adminNode);
?>
<section class="panel" style="margin-top:28px" id="election-graph">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">PHASE 2 IN ACTION · GRAPH DATA STRUCTURE &amp; TRAVERSALS</div>
      <h2>Election Authority &amp; Access Hierarchy Graph</h2>
      <p class="muted">Live Graph Adjacency List traversed via Breadth-First Search (BFS) and Depth-First Search (DFS) on real platform entities.</p>
    </div>
    <div style="display:flex;gap:8px">
      <span class="wp-badge wp-badge-info">O(V + E) Visited</span>
    </div>
  </div>

  <div class="code-output">
    <div class="wp-heading">
      <span>1. Breadth-First Search (BFS) Level-Order Authority Scan</span>
      <span class="wp-badge wp-badge-success"><?= count($bfsResult['order']) ?> Vertices Discovered</span>
    </div>
    <table class="wp-table">
      <thead>
        <tr>
          <th>Step</th>
          <th>Dequeued Vertex (Frontier)</th>
          <th>Discovered Adjacent Entities</th>
          <th>Queue State</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach (array_slice($bfsResult['steps'], 0, 5) as $s): ?>
        <tr>
          <td>#<?= $s['step'] ?></td>
          <td style="color:#b7afff;font-weight:700"><?= e($s['dequeued']) ?></td>
          <td><?= e($s['discovered']) ?></td>
          <td><code><?= e($s['queue_state']) ?></code></td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div style="font-size:0.75rem;color:#9aa5c4;margin-top:8px">
      <strong>BFS Order:</strong> <code><?= e(implode(' ➔ ', array_slice($bfsResult['order'], 0, 8))) ?> ➔ ...</code>
    </div>

    <div class="wp-section">
      <div class="wp-heading">
        <span>2. Depth-First Search (DFS) Deep Ballot Trace</span>
        <span class="wp-badge wp-badge-info">LIFO Stack Traversal</span>
      </div>
      <div style="font-size:0.75rem;color:#9aa5c4">
        <strong>DFS Path:</strong> <code><?= e(implode(' ➔ ', array_slice($dfsResult['order'], 0, 8))) ?> ➔ ...</code>
      </div>
    </div>
  </div>
</section>

<!-- ======================================================================= -->
<!-- PHASE 4 IN ACTION: POLLING BOOTH OFFICER ASSIGNMENT (BACKTRACKING CSP) -->
<!-- ======================================================================= -->
<?php
$officers = [
    ['id' => 1, 'name' => 'Prof. Sharma', 'role' => 'Presiding Officer'],
    ['id' => 2, 'name' => 'Dr. Elizabeth', 'role' => 'Election Observer'],
    ['id' => 3, 'name' => 'Officer Rajesh', 'role' => 'Returning Officer'],
    ['id' => 4, 'name' => 'Inspector Anil', 'role' => 'Security Incharge'],
    ['id' => 5, 'name' => 'Staff Sunita', 'role' => 'Ballot Clerk'],
    ['id' => 6, 'name' => 'Volunteer Arun', 'role' => 'Student Monitor']
];

$booths = ['Station A (Main Auditorium)', 'Station B (Science Block)', 'Station C (Library Foyer)'];

// Conflict graph: pairs of officers that cannot be placed at the same booth (conflict of interest)
$conflicts = [
    'Prof. Sharma' => ['Dr. Elizabeth'],
    'Dr. Elizabeth' => ['Prof. Sharma'],
    'Officer Rajesh' => ['Inspector Anil'],
    'Inspector Anil' => ['Officer Rajesh']
];

$cspResult = DSA::solveBoothAssignmentBacktracking($officers, $booths, $conflicts);
?>
<section class="panel" style="margin-top:28px" id="backtracking-assignment">
  <div class="panel-heading">
    <div>
      <div class="eyebrow">PHASE 4 IN ACTION · RECURSIVE BACKTRACKING ALGORITHM</div>
      <h2>Polling Station Officer Assignment Solver (CSP)</h2>
      <p class="muted">Solves the booth staffing assignment problem with mutual conflict-of-interest constraints using recursive backtracking with state pruning.</p>
    </div>
    <span class="wp-badge wp-badge-success" style="padding:6px 12px;font-size:0.75rem">
      <?= $cspResult['success'] ? '✓ Valid Assignment Found' : '✕ No Valid Assignment' ?>
    </span>
  </div>

  <div class="code-output">
    <div class="wp-heading">
      <span>1. Certified Conflict-Free Booth Roster</span>
      <span class="wp-badge wp-badge-info">0 Incompatible Pairs Guaranteed</span>
    </div>
    <div class="wp-timeline">
      <?php foreach ($cspResult['roster'] as $boothName => $assignedList): ?>
      <div class="wp-time-item wp-time-ok">
        <strong><?= e($boothName) ?></strong>
        <span>Staff: <?= e(implode(', ', $assignedList)) ?></span>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="wp-section">
      <div class="wp-heading">
        <span>2. Backtracking Decision Tree &amp; State Pruning Trace</span>
        <span class="wp-badge wp-badge-info"><?= $cspResult['backtracks'] ?> Backtracks Pruned</span>
      </div>
      <table class="wp-table">
        <thead>
          <tr>
            <th>Step</th>
            <th>Officer</th>
            <th>Assigned Booth</th>
            <th>Backtracking State &amp; Reason</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach (array_slice($cspResult['steps'], 0, 7) as $idx => $st): ?>
          <tr>
            <td>#<?= $idx + 1 ?></td>
            <td style="color:#b7afff;font-weight:700"><?= e($st['officer']) ?></td>
            <td><?= e($st['booth']) ?></td>
            <td style="font-size:0.75rem;color:<?= $st['action']==='ASSIGN'?'#51e1a5':($st['action']==='BACKTRACK'?'#ffb259':'#ff8595') ?>">
              <strong>[<?= e($st['action']) ?>]</strong> <?= e($st['status']) ?>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</section>

<section class="panel">
  <div class="panel-heading"><div><div class="eyebrow">PRACTICAL REQUIREMENT</div><h2>Data Structures &amp; Algorithms Lab</h2><p class="muted">All four phases with live execution traces and memory pointer state machines.</p></div><a class="btn btn-ghost btn-small" href="dsa_lab.php">Open DSA Lab ↗</a></div>
</section>
<?php layout_end();?>