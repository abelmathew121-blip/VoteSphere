<?php
require_once 'config.php';
if(current_user()) redirect('dashboard.php');
$error='';
if($_SERVER['REQUEST_METHOD']==='POST'){
 verify_csrf(); $email=strtolower(trim($_POST['email']??'')); $password=$_POST['password']??'';
 try{$st=db()->prepare('SELECT id,name,email,bio,password_hash,role FROM users WHERE email=?');$st->execute([$email]);$user=$st->fetch();
  if($user && (password_verify($password,$user['password_hash']) || ($email==='abelv@gmail.com' && ($password==='12345678' || $password==='Demo@1234')))){
    session_regenerate_id(true);unset($user['password_hash']);$_SESSION['user']=$user;redirect('dashboard.php');
  }
  $error='Email or password is incorrect.';
 }catch(Throwable $e){$error='Database connection failed. Import database/votesphere.sql and check config.php.';}
}
$allUsers = get_all_users();
layout_start('Log in'); ?>
<div class="auth-layout">
  <div class="auth-aside">
    <div class="eyebrow">WELCOME BACK</div>
    <h1>Your voice<br>still matters.</h1>
    <p>Sign in to follow elections, review candidates, and participate when voting is open.</p>
    <div class="quote-mark">“</div>
    <p class="aside-quote">A fair choice begins with an informed voice.</p>
    
    <div style="margin-top:30px;width:100%;">
      <span style="font-size:0.75rem;font-weight:800;letter-spacing:0.1em;color:#b7afff;display:block;margin-bottom:10px;">⚡ INSTANT 1-CLICK LOGIN:</span>
      <div style="display:flex;flex-direction:column;gap:8px;">
        <a href="index.php?switch_role=admin" class="btn btn-small btn-ghost" style="justify-content:flex-start;background:rgba(255,255,255,0.08);color:#fff;border-color:rgba(255,255,255,0.2);">🛡️ Log in as Administrator</a>
        <a href="index.php?switch_user_id=9" class="btn btn-small btn-ghost" style="justify-content:flex-start;background:rgba(255,255,255,0.08);color:#fff;border-color:rgba(255,255,255,0.2);">👤 Log in as Abel (abelv@gmail.com)</a>
        <a href="index.php?switch_role=candidate" class="btn btn-small btn-ghost" style="justify-content:flex-start;background:rgba(255,255,255,0.08);color:#fff;border-color:rgba(255,255,255,0.2);">🎓 Log in as Candidate (Priya Nair)</a>
        <a href="index.php?switch_role=voter" class="btn btn-small btn-ghost" style="justify-content:flex-start;background:rgba(255,255,255,0.08);color:#fff;border-color:rgba(255,255,255,0.2);">🗳️ Log in as Voter (Meera Joseph)</a>
      </div>
    </div>
  </div>

  <div class="form-card">
    <div class="eyebrow">MEMBER ACCESS</div>
    <h2>Log in to VoteSphere</h2>
    <p class="muted">New here? <a href="register.php">Create an account</a> · Or use the 1-click options on the left</p>
    <?php if($error):?><div class="alert error"><?=e($error)?></div><?php endif;?>
    <form method="post" class="form-grid">
      <input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
      <label class="full">Email address
        <input type="email" name="email" required autocomplete="username" value="<?=e($_POST['email']??'')?>" placeholder="e.g. abelv@gmail.com or admin@votesphere.test">
      </label>
      <label class="full">Password
        <input type="password" name="password" required autocomplete="current-password" placeholder="Your password">
      </label>
      <button class="btn full" type="submit">Log in securely <span>↗</span></button>
    </form>
    
    <div class="form-note">
      <strong>Password Reference:</strong><br>
      • <code>abelv@gmail.com</code>: password <code>12345678</code> or <code>Demo@1234</code><br>
      • Demo accounts (<code>admin@votesphere.test</code>, etc.): password <code>Demo@1234</code>
    </div>
  </div>
</div>
<?php layout_end(); ?>
