<?php 
require_once 'config.php'; 
$u = current_user();
$allUsers = get_all_users();
layout_start('Online Voting & Role Switcher'); 
?>

<!-- Home Hero Section -->
<section class="hero">
  <div class="hero-copy">
    <div class="eyebrow"><span class="live-dot"></span> NO PASSWORD REQUIRED · 1-CLICK ROLE SWITCHING</div>
    <h1>Your voice.<br><span>Your choice.</span></h1>
    <p class="hero-text">A modern voting experience for campus elections. Switch seamlessly between <strong>Admin</strong>, <strong>Candidate</strong>, and <strong>Voter</strong> perspectives directly from this home page.</p>
    <div class="hero-actions">
      <?php if ($u && $u['role'] === 'admin'): ?>
        <a class="btn" href="admin.php">Open Admin Panel <span>↗</span></a>
        <a class="btn btn-ghost" href="dsa_lab.php">DSA Lab ↗</a>
      <?php elseif ($u && $u['role'] === 'candidate'): ?>
        <a class="btn" href="candidate.php">Candidate Workspace <span>↗</span></a>
        <a class="btn btn-ghost" href="nominate.php">Submit Nomination ↗</a>
      <?php else: ?>
        <a class="btn" href="elections.php">Browse & Cast Vote <span>↗</span></a>
        <a class="btn btn-ghost" href="results.php">View Results ↗</a>
      <?php endif; ?>
    </div>
    <div class="hero-trust">
      <span>✓ Instant 1-Click Role Switching</span>
      <span>✓ One Vote Per Election</span>
      <span>✓ Live Transparent Outcomes</span>
    </div>
  </div>
  <div class="hero-card">
    <div class="card-top">
      <span>ACTIVE SESSION</span>
      <span class="avatar"><?= e(strtoupper(substr($u ? $u['role'] : 'VS', 0, 2))) ?></span>
    </div>
    <div class="poll-title"><?= e(ucfirst($u ? $u['role'] : 'Guest')) ?> Mode</div>
    <p class="muted">Currently operating as <strong><?= e($u ? $u['name'] : 'Guest User') ?></strong> <?= $u ? '('.e($u['email']).')' : '' ?>.</p>
    <div class="poll-line">
      <span class="poll-icon purple">✦</span>
      <div>
        <b>Role-Based Access</b>
        <small>Switch freely below to test each role's permissions</small>
      </div>
      <span class="arrow">↗</span>
    </div>
    <div class="poll-line">
      <span class="poll-icon mint">✓</span>
      <div>
        <b>Direct Navigation</b>
        <small>No separate password required</small>
      </div>
      <span class="arrow">↗</span>
    </div>
    <div class="card-bottom"><span class="live-dot"></span> Ready to participate</div>
  </div>
</section>

<!-- Dedicated Role Switcher Section -->
<section class="home-switch-section" id="role-switcher">
  <div class="section-heading">
    <div>
      <div class="eyebrow">ONE-CLICK ACCOUNT &amp; ROLE SWITCHER</div>
      <h2>Switch Your Active Mode Instantly</h2>
    </div>
    <p>Choose any account or role below. The system immediately applies your selected identity without asking for passwords.</p>
  </div>

  <div class="active-status-bar">
    <div class="active-status-left">
      <span class="live-dot"></span>
      <span>Active Identity: <strong><?= e($u ? $u['name'] : 'None') ?></strong></span>
      <?php if ($u): ?>
      <span class="role-pill role-<?= e($u['role']) ?>"><?= e(strtoupper($u['role'])) ?></span>
      <span class="muted small">(<?= e($u['email']) ?>)</span>
      <?php endif; ?>
    </div>
    <?php if (!empty($allUsers)): ?>
      <div class="account-selector-box">
        <label for="userSelect"><strong>Quick Account Switch:</strong></label>
        <select id="userSelect" onchange="if(this.value) window.location.href='index.php?switch_user_id=' + this.value">
          <?php foreach ($allUsers as $usr): ?>
            <option value="<?= (int)$usr['id'] ?>" <?= ($u && $usr['id'] == $u['id']) ? 'selected' : '' ?>>
              [<?= e(ucfirst($usr['role'])) ?>] <?= e($usr['name']) ?> (<?= e($usr['email']) ?>)
            </option>
          <?php endforeach; ?>
        </select>
      </div>
    <?php endif; ?>
  </div>

  <div class="home-roles-grid">
    <!-- Admin Card -->
    <div class="home-role-card <?= ($u && $u['role'] === 'admin') ? 'active-card' : '' ?>">
      <div class="home-role-header">
        <span class="role-badge role-admin">ADMINISTRATOR</span>
        <?php if ($u && $u['role'] === 'admin'): ?>
          <span class="active-indicator">● CURRENTLY ACTIVE</span>
        <?php endif; ?>
      </div>
      <div class="home-role-icon">🛡️</div>
      <h3>System Administrator</h3>
      <p>Create & manage elections, review candidate nominations, monitor duplicate vote protection, publish certified election outcomes, and run DSA Lab algorithms.</p>
      <div class="home-role-buttons">
        <a class="btn btn-small" href="index.php?switch_role=admin">Switch to Admin Mode ↗</a>
        <?php if ($u && $u['role'] === 'admin'): ?>
          <a class="btn btn-small btn-ghost" href="admin.php">Open Panel</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Candidate Card -->
    <div class="home-role-card <?= ($u && $u['role'] === 'candidate') ? 'active-card' : '' ?>">
      <div class="home-role-header">
        <span class="role-badge role-candidate">CANDIDATE</span>
        <?php if ($u && $u['role'] === 'candidate'): ?>
          <span class="active-indicator">● CURRENTLY ACTIVE</span>
        <?php endif; ?>
      </div>
      <div class="home-role-icon">🎓</div>
      <h3>Election Candidate</h3>
      <p>Submit campaign nominations for scheduled elections, publish your platform manifesto, track approval status from the election officer, and view candidate statistics.</p>
      <div class="home-role-buttons">
        <a class="btn btn-small" href="index.php?switch_role=candidate">Switch to Candidate Mode ↗</a>
        <?php if ($u && $u['role'] === 'candidate'): ?>
          <a class="btn btn-small btn-ghost" href="nominate.php">Nominate</a>
        <?php endif; ?>
      </div>
    </div>

    <!-- Voter Card -->
    <div class="home-role-card <?= ($u && $u['role'] === 'voter') ? 'active-card' : '' ?>">
      <div class="home-role-header">
        <span class="role-badge role-voter">VOTER</span>
        <?php if ($u && $u['role'] === 'voter'): ?>
          <span class="active-indicator">● CURRENTLY ACTIVE</span>
        <?php endif; ?>
      </div>
      <div class="home-role-icon">🗳️</div>
      <h3>Student Voter</h3>
      <p>Explore all active campus elections, inspect candidate credentials & manifestos, submit your confidential one-time vote, and view official published tally results.</p>
      <div class="home-role-buttons">
        <a class="btn btn-small" href="index.php?switch_role=voter">Switch to Voter Mode ↗</a>
        <?php if ($u && $u['role'] === 'voter'): ?>
          <a class="btn btn-small btn-ghost" href="elections.php">Elections</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</section>

<!-- How It Works Section -->
<section class="section">
  <div class="section-heading">
    <div>
      <div class="eyebrow">SEAMLESS DEMONSTRATION</div>
      <h2>Simple by design.</h2>
    </div>
    <p>Test the full voting lifecycle without friction.</p>
  </div>
  <div class="feature-grid">
    <article class="feature">
      <span class="feature-number">01</span>
      <h3>Switch to Admin</h3>
      <p>Create an election, set its start and end times, or immediately open voting.</p>
    </article>
    <article class="feature">
      <span class="feature-number">02</span>
      <h3>Switch to Candidate</h3>
      <p>Submit candidate nominations and manifestos, then switch to Admin to approve them.</p>
    </article>
    <article class="feature">
      <span class="feature-number">03</span>
      <h3>Switch to Voter</h3>
      <p>Cast your secure vote. Then switch back to Admin to publish final results for everyone to see.</p>
    </article>
  </div>
</section>

<section class="cta">
  <div>
    <div class="eyebrow">READY TO PARTICIPATE</div>
    <h2>Explore VoteSphere Elections</h2>
  </div>
  <a class="btn btn-light" href="elections.php">View Active Elections ↗</a>
</section>

<?php layout_end(); ?>
