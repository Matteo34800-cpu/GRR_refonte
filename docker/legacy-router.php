<?php
// Équivalent des règles du .htaccess racine, pour lancer l'ancienne version sans Apache.
$root=dirname(__DIR__); $p=parse_url($_SERVER['REQUEST_URI'],PHP_URL_PATH);
$first=explode('/',trim($p,'/'))[0];
if ($p==='/') { chdir($root); $_SERVER['SCRIPT_NAME']=$_SERVER['PHP_SELF']='/index.php'; require $root.'/index.php'; return; }
if (is_file($root.$p) && $first!=='app.php') return false;
if (is_dir($root.$p) && is_file($root.rtrim($p,'/').'/index.php')) return false;
$_SERVER['SCRIPT_NAME']=$_SERVER['PHP_SELF']='/public/index.php';
$_SERVER['SCRIPT_FILENAME']=$root.'/public/index.php';
chdir($root.'/public'); require $root.'/public/index.php';
