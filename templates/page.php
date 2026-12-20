<?php
$escape = static fn($service)=>htmlspecialchars((string)$service,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
$csrf = '<input type="hidden" name="csrf" value="'.$escape($csrf_token).'">';
?>
<!doctype html>
<html lang="en"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>YVS · Service access</title>
<style>
body{font:1rem/1.5 system-ui;color:#17283f;margin:3rem auto;max-width:44rem;padding:0 1rem}
nav,a{color:#145958}nav{display:flex;gap:1rem}form,output{display:block;padding:1rem;margin:1rem 0;background:#f1f5f8;border-radius:.5rem;overflow-wrap:anywhere}
label,input{display:block}input,button{padding:.6rem;font:inherit;border:1px solid #738398;border-radius:.3rem;margin:.3rem 0 .7rem}
input{width:100%;box-sizing:border-box}button{background:#145958;color:white;cursor:pointer}output{background:#def6e9}
</style>
<nav><a href="/">Request access</a><a href="/recover">Recover token</a><a href="/admin">Admin</a></nav>
<?php if ($notice!==''): ?><output><?= $escape($notice) ?></output><?php endif ?>
<?php if ($path==='/admin' && $administrator_logged_in): ?>
<h1>Services</h1>
<form method="post"><?= $csrf ?><button name="action" value="logout">Sign out</button></form>
<?php foreach ($services as $service): ?>
<form method="post"><?= $csrf ?>
<input type="hidden" name="id" value="<?= $service['id'] ?>">
<strong>#<?= $service['id'] ?> <?= $escape($service['name']) ?></strong> · <?= $escape($service['email']) ?> · <?= $escape($service['state']) ?>
<label>Allowed IPs or CIDRs (empty allows all)<input name="networks" value="<?= $escape($service['networks']) ?>"></label>
<button name="action" value="networks">Save IP restrictions</button>
<?php foreach (match ($service['state']) {'pending'=>['approve','reject'],'active'=>['disable','reset'],'disabled'=>['enable'],default=>[]} as $action): ?>
<button name="action" value="<?= $action ?>"><?= $action==='reset' ? 'Replace token immediately' : ucfirst($action) ?></button>
<?php endforeach ?></form>
<?php endforeach ?>
<?php else: ?>
<h1><?= match ($path) {'/'=>'Request service access','/admin'=>'Administrator login','/recover'=>'Recover service token','/confirm'=>'Replace service token'} ?></h1>
<form method="post"><?= $csrf ?>
<?php if ($path==='/'): ?>
<label>Service name<input name="name" required></label>
<label>Recovery email<input type="email" name="email" required></label>
<label>Allowed IPs or CIDRs (optional, comma separated)<input name="networks"></label>
<?php elseif ($path==='/admin'): ?>
<label>Login<input name="login" required></label>
<?php else: ?>
<label>Service ID<input name="id" required></label>
<?php endif ?>
<?php if ($path==='/confirm'): ?>
<p>Confirming immediately invalidates both prior service tokens.</p>
<label>Email confirmation code<input name="code" required autocomplete="off"></label>
<script nonce="<?= $nonce ?>">
const [id,code]=location.hash.slice(1).split(':');
if(id && code){document.querySelector('[name=id]').value=id;document.querySelector('[name=code]').value=code;history.replaceState(null,'','/confirm')}
</script>
<?php else: ?>
<label>Password <?= $path==='/' ? '(at least 12 bytes)' : '' ?><input type="password" name="password" required></label>
<?php endif ?>
<button><?= $path==='/confirm' ? 'Confirm replacement' : 'Submit' ?></button></form>
<?php endif ?></html>
