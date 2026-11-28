<?php
declare(strict_types=1);
define('ESPORTS_DIRECTORY_SNAPSHOT_ONLY',true);
require_once __DIR__.'/config.php';
require_once __DIR__.'/includes/role_auth.php';
require_once __DIR__.'/includes/portal_layout.php';
$role=portalAuthCurrentRole();
if(!in_array($role,['admin','school','teacher'],true)){http_response_code(403);exit('Sign in to access the directory.');}
$type=(string)($_GET['type']??'students');
if(!in_array($type,['schools','students','teachers'],true)){http_response_code(400);exit('Invalid directory type.');}
header('Cache-Control: private, no-store');
$back=match($role){
 'admin'=>'/admin/'.$type.'.php',
 'school'=>in_array($type,['students','teachers'],true)?'/school/'.$type.'.php':'/school/',
 default=>'/teacher/',
};
portalPageStart($role,$type,ucfirst($type).' Directory');
?>
<section class="card stat-card" data-mobile-icon-links="off" id="directory-search" data-type="<?=e($type)?>" data-role="<?=e($role)?>">
<div class="card-body">
<div class="d-flex flex-wrap justify-content-between gap-2 mb-3"><h2 class="h5">Quick search</h2><a href="<?=e($back)?>" class="btn btn-outline-secondary btn-sm">Live records</a></div>
<div class="row g-2 mb-3">
<div class="col-12 col-md-7"><label for="directory-q" class="form-label">Search name or code</label><input id="directory-q" class="form-control" type="search" autocomplete="off"></div>
<?php if($type==='schools'):?><div class="col-12 col-md-5"><label for="directory-state" class="form-label">State</label><input id="directory-state" class="form-control" type="search" autocomplete="off"></div><?php endif;?>
</div>
<p id="directory-status" class="small text-secondary" role="status" aria-live="polite"></p>
<div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Name</th><th>Code / ID</th><th>School / State</th><th>Class / Position / District</th><?php if($role==='admin'||$role==='school'):?><th>Action</th><?php endif;?></tr></thead><tbody id="directory-rows"></tbody></table></div>
<div class="d-flex align-items-center justify-content-between"><button id="directory-prev" class="btn btn-outline-secondary btn-sm" type="button" disabled>Previous</button><span id="directory-page" class="small"></span><button id="directory-next" class="btn btn-outline-secondary btn-sm" type="button" disabled>Next</button></div>
</div></section>
<script src="/assets/js/directory-search.js?v=1" defer></script>
<?php portalPageEnd(); ?>
