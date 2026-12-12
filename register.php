<?php
require_once 'config.php';
if (current_user()) redirect('dashboard.php');
$errors=[];
if ($_SERVER['REQUEST_METHOD']==='POST') {
 verify_csrf();
 $name=trim($_POST['name']??''); $email=strtolower(trim($_POST['email']??'')); $role=$_POST['role']??'voter'; $password=$_POST['password']??''; $confirm=$_POST['confirm']??''; $bio=trim($_POST['bio']??'');
 if (mb_strlen($name)<2) $errors[]='Enter your full name.';
 if (!filter_var($email,FILTER_VALIDATE_EMAIL)) $errors[]='Enter a valid email address.';
 if (!in_array($role,['voter','candidate'],true)) $errors[]='Choose Voter or Candidate. Admin accounts are assigned manually.';
 if (strlen($password)<8) $errors[]='Password must be at least 8 characters.';
 if ($password!==$confirm) $errors[]='Passwords do not match.';
 if (!$errors) {
  try {
   $stmt=db()->prepare('INSERT INTO users (name,email,password_hash,role,bio) VALUES (?,?,?,?,?)');
   $stmt->execute([$name,$email,password_hash($password,PASSWORD_DEFAULT),$role,$bio]);
   flash($role==='candidate'?'Account created. Your candidate profile is pending admin approval.':'Account created. You can now log in.');
   redirect('login.php');
  } catch (PDOException $ex) { if ($ex->getCode()==='23000') $errors[]='That email is already registered.'; else $errors[]='Could not create the account. Check database setup.'; }
 }
}
layout_start('Create account');
?>
<div class="auth-layout"><div class="auth-aside"><div class="eyebrow">JOIN THE COMMUNITY</div><h1>Participation<br>starts here.</h1><p>Create your VoteSphere account and take part in campus elections with confidence.</p><div class="aside-stat"><b>01</b><span>One account<br>for every election</span></div><div class="aside-stat"><b>02</b><span>Clear roles<br>and permissions</span></div></div>
<div class="form-card"><div class="eyebrow">GET STARTED</div><h2>Create your account</h2><p class="muted">Already registered? <a href="login.php">Log in</a></p>
<?php foreach($errors as $err): ?><div class="alert error"><?=e($err)?></div><?php endforeach; ?>
<form method="post" class="form-grid"><input type="hidden" name="csrf" value="<?=e(csrf_token())?>">
<label class="full">Full name<input name="name" required minlength="2" value="<?=e($_POST['name']??'')?>"></label>
<label class="full">Email address<input type="email" name="email" required value="<?=e($_POST['email']??'')?>"></label>
<label class="full">Register as<select name="role" id="roleSelect"><option value="voter" <?=($_POST['role']??'voter')==='voter'?'selected':''?>>Voter</option><option value="candidate" <?=($_POST['role']??'')==='candidate'?'selected':''?>>Candidate</option></select><small>Admin accounts must be assigned by the database owner.</small></label>
<label class="full">Short bio / manifesto <textarea name="bio" rows="3" placeholder="Optional — tell voters a little about yourself"><?=e($_POST['bio']??'')?></textarea></label>
<label>Password<input type="password" name="password" required minlength="8" autocomplete="new-password"></label><label>Confirm password<input type="password" name="confirm" required minlength="8" autocomplete="new-password"></label>
<button class="btn full" type="submit">Create account <span>↗</span></button></form></div></div>
<?php layout_end(); ?>