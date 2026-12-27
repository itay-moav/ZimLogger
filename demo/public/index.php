<?php
declare(strict_types=1);
/**
 * The demo in a browser: php -S 127.0.0.1:8080 -t demo/public
 */
require __DIR__ . '/../../vendor/autoload.php';

use ZimLogger\Demo\{CoffeeShop,FakeDb,InMemory};
use ZimLogger\{MainZim,Severity};

MainZim::include_shortcuts();
$logger = new InMemory('page',Severity::Debug);
$logger->setCallSignature(bin2hex(random_bytes(4)));
MainZim::$GlobalLogger = $logger;//instead of setGlobalLogger(), when you create the handler yourself

$db = new FakeDb(['latte'=>5,'espresso'=>20]);
$logger->full_stack_subscribe($db->debug_data(...),'db');

$drink = $_POST['drink'] ?? null;
$cups  = $_POST['cups'] ?? null;
if(is_string($drink) && is_string($cups)){
    new CoffeeShop($db)->order($drink,(int)$cups);
}
?>
<!DOCTYPE html>
<html lang="en">
<meta charset="utf-8">
<title>ZimLogger demo</title>
<style>body{font:16px system-ui;max-width:60rem;margin:2rem auto;padding:0 1rem}pre{background:#8882;padding:1rem;overflow:auto}</style>
<h1>Coffee shop</h1>
<p>Order tea to get an error with a full stack. The password and the cookies are hidden in it.</p>
<form method="post">
    <label>Drink <select name="drink"><option>latte<option>espresso<option>tea</select></label>
    <label>Cups <input name="cups" type="number" value="1" min="1"></label>
    <input name="password" type="hidden" value="never-in-the-log">
    <button>Order</button>
</form>
<h2>What was logged</h2>
<pre><?= htmlspecialchars(implode('',$logger->entries),ENT_SUBSTITUTE) ?></pre>
</html>
