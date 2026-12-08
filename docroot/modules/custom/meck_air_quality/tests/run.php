<?php
// Standalone test harness: php tests/run.php  (no Drupal bootstrap needed for pure classes).
declare(strict_types=1);
$root = dirname(__DIR__);
// #570: ApDate (meck_component_base) for the AP time stamps.
spl_autoload_register(function($c){$p='Drupal\\meck_component_base\\';if(str_starts_with($c,$p)){$f=dirname(__DIR__,2).'/meck_component_base/src/'.str_replace('\\','/',substr($c,strlen($p))).'.php';if(is_file($f))require $f;}});

spl_autoload_register(function ($c) use ($root) {
  $p = 'Drupal\\meck_air_quality\\';
  if (str_starts_with($c, $p)) { $f = $root . '/src/' . str_replace('\\', '/', substr($c, strlen($p))) . '.php'; if (is_file($f)) require $f; }
});
$va = getenv('DRUPAL_ROOT') ?: '/workspace/drupal-test/d11'; if (is_file("$va/vendor/autoload.php")) { require "$va/vendor/autoload.php"; }
$GLOBALS['pass'] = 0; $GLOBALS['fail'] = 0;
function check(string $name, callable $fn): void {
  try { $fn(); $GLOBALS['pass']++; echo "ok   $name\n"; }
  catch (Throwable $e) { $GLOBALS['fail']++; echo "FAIL $name: " . $e->getMessage() . "\n"; }
}
function eq($a, $b, string $m = ''): void { if ($a !== $b) throw new Exception("$m expected " . var_export($b, true) . ' got ' . var_export($a, true)); }
function fx(string $n) { return json_decode(file_get_contents(__DIR__ . "/fixtures/$n"), true); }
foreach (glob(__DIR__ . '/cases/*.php') as $c) require $c;
echo "\n{$GLOBALS['pass']} passed, {$GLOBALS['fail']} failed\n";
exit($GLOBALS['fail'] ? 1 : 0);
