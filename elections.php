<?php
require_once 'config.php'; $u=current_user();
$q=trim($_GET['q']??''); $sort=$_GET['sort']??'newest';
$order=$sort==='title'?'e.title ASC':($sort==='ending'?'e.ends_at ASC':'e.created_at DESC');
$sql="SELECT e.*, (SELECT COUNT(*) FROM candidates c WHERE c.election_id=e.id AND c.approved=1) candidate_count FROM elections e WHERE (e.title LIKE ? OR e.description LIKE ?) ORDER BY $order";
$st=db()->prepare($sql);$like='%'.$q.'%';$st->execute([$like,$like]);$items=$st->fetchAll();
layout_start('Elections'); ?>
<div class="page-head"><div><div class="eyebrow">MAKE YOUR VOICE COUNT</div><h1>Explore elections</h1><p class="muted">Review the details and candidates before making your choice.</p></div></div>
<form class="filter-bar" method="get"><div class="search-box"><span>⌕</span><input name="q" placeholder="Search elections..." value="<?=e($q)?>"></div><select name="sort"><option value="newest" <?=$sort==='newest'?'selected':''?>>Recently added</option><option value="title" <?=$sort==='title'?'selected':''?>>Title A–Z</option><option value="ending" <?=$sort==='ending'?'selected':''?>>Ending soon</option></select><button class="btn btn-small">Search</button></form>
<div class="election-grid"><?php foreach($items as $el):?><article class="election-card"><div class="election-card-top"><span class="status status-<?=e($el['status'])?>"><?=e(ucfirst($el['status']))?></span><span class="muted small"><?= (int)$el['candidate_count']?> candidates</span></div><h3><?=e($el['title'])?></h3><p><?=e($el['description']?:'Read about this election and the candidates standing for it.')?></p><div class="card-meta">Voting window: <?=e(date('M j',strtotime($el['starts_at'])))?> – <?=e(date('M j, Y',strtotime($el['ends_at'])))?></div><a class="text-link" href="election.php?id=<?=(int)$el['id']?>">Explore election ↗</a></article><?php endforeach;?></div>
<?php if(!$items):?><div class="empty-state"><div class="empty-icon">⌕</div><h3>No matching elections</h3><p>Try a different search, or check back later.</p></div><?php endif;?>
<?php layout_end();?>