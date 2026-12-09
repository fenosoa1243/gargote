<?php

declare(strict_types=1);

// Usage : php tests/feedback_test.php   (serveur lancé : composer start ; base de démonstration)
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require __DIR__ . '/http_helpers.php';

use App\Core\Database;
use App\Core\Env;
use App\Core\Logger;
use App\Core\Session;

Env::load(BASE_PATH . '/.env');
$base = 'http://localhost:8000';
$pw   = 'Gargote2026!';
$total = $failed = 0;
function check(string $l, bool $ok): void { global $total, $failed; $total++; if (!$ok) { $failed++; echo "ÉCHEC  $l" . PHP_EOL; } }

// === 1. Messages : plusieurs par type, sans doublon (session de test locale) ==============
ini_set('session.use_cookies', '0');
session_name('GARGOTE_SESSID');
session_save_path(sys_get_temp_dir());
session_id('fbtest' . bin2hex(random_bytes(6)));
Session::flash('success', 'Premier');
Session::flash('success', 'Premier');          // doublon ignoré
Session::flash('success', 'Second');
Session::flash('error', 'Oups');
check('plusieurs messages de succès conservés', ($_SESSION['_flash']['success'] ?? null) === ['Premier', 'Second']);
check('message identique non répété', count($_SESSION['_flash']['success']) === 2);
check('types indépendants', ($_SESSION['_flash']['error'] ?? null) === ['Oups']);

// === 2. Expiration de session : l'utilisateur est prévenu ===================================
session_write_close();
$_SESSION = [];
session_id('fbexp' . bin2hex(random_bytes(6)));
session_start();
$_SESSION['user_id'] = 5;
$_SESSION['_last_activity'] = time() - 99999;
session_write_close();
Session::start();
check('session expirée : utilisateur déconnecté', !isset($_SESSION['user_id']));
check('session expirée : message explicatif', str_contains((string) ($_SESSION['_flash']['info'][0] ?? ''), 'inactivité'));
session_write_close();

// === 3. Référence d'incident sur les erreurs serveur ========================================
$ref = Logger::reference();
check('référence : 6 caractères hexadécimaux', (bool) preg_match('/^[0-9A-F]{6}$/', $ref) && Logger::reference() !== $ref);
$logFile = BASE_PATH . '/storage/logs/app.log';
Logger::error(new RuntimeException('essai-feedback'), $ref);
check('référence retrouvable dans le journal', str_contains((string) file_get_contents($logFile), "ref=$ref"));
ob_start(); $reference = $ref; require BASE_PATH . '/resources/views/errors/500.php'; $html = ob_get_clean();
check('page 500 : affiche la référence', str_contains($html, $ref) && str_contains($html, 'incident-ref'));
ob_start(); $reference = null; require BASE_PATH . '/resources/views/errors/500.php'; $html = ob_get_clean();
check('page 500 : sans référence, pas de bloc vide', !str_contains($html, 'incident-ref'));

// === 4. Messages à l'écran (HTTP) ===========================================================
$V = tempnam(sys_get_temp_dir(), 'gj');
$p = http('GET', '/login', $V);
$r = http('POST', '/login', $V, ['_token' => token($p['body']), 'email' => 'inconnu@example.test', 'password' => 'Faux12345']);
$page = http('GET', '/login', $V)['body'];
check('connexion refusée : message d\'erreur annoncé (role=alert)', str_contains($page, 'role="alert"') && str_contains($page, 'alert-error') && str_contains($page, 'incorrect'));
check('erreur : jamais masquée automatiquement', !preg_match('/alert-error[^>]*data-autohide/', $page));
check('message : bouton de fermeture accessible', str_contains($page, 'data-alert-close') && str_contains($page, 'aria-label="Fermer ce message"'));
check('message : libellé du type pour lecteur d\'écran', str_contains($page, 'sr-only'));

$G = login_as('gestionnaire@gargote.local', $pw);
$db = Database::connection();
$cid = (int) $db->query('SELECT id FROM customers WHERE deleted_at IS NULL LIMIT 1')->fetchColumn();
$r  = http('GET', "/clients/$cid/modifier", $G); preg_match('/name="_form" value="([^"]+)"/', $r['body'], $m);
$tag = 'Zz' . strtr(strtolower(bin2hex(random_bytes(3))), '0123456789', 'ghijklmnop');
http('POST', "/clients/$cid/modifier", $G, ['_token' => token($r['body']), '_form' => $m[1] ?? '', 'nom' => '', 'prenom' => $tag]);
$err = http('GET', "/clients/$cid/modifier", $G)['body'];
check('formulaire invalide : message d\'erreur + erreurs de champ', str_contains($err, 'alert-error') && str_contains($err, 'field-error'));

// Succès : annoncé poliment (role=status) et masqué automatiquement
$cust = $db->query("SELECT nom, prenom, telephone, adresse FROM customers WHERE id = $cid")->fetch();
$r  = http('GET', "/clients/$cid/modifier", $G); preg_match('/name="_form" value="([^"]+)"/', $r['body'], $m);
http('POST', "/clients/$cid/modifier", $G, ['_token' => token($r['body']), '_form' => $m[1] ?? '', 'nom' => $cust['nom'], 'prenom' => (string) $cust['prenom'], 'telephone' => (string) $cust['telephone'], 'adresse' => (string) $cust['adresse']]);
$ok = http('GET', "/clients/$cid", $G)['body'];
check('succès : role=status et masquage automatique', str_contains($ok, 'alert-success') && preg_match('/role="status"[^>]*data-alert data-autohide/', $ok) === 1);
check('succès affiché une seule fois', !str_contains(http('GET', "/clients/$cid", $G)['body'], 'alert-success'));

// === 5. Confirmations et accessibilité ======================================================
$cat  = (int) $db->query("SELECT id FROM categories WHERE deleted_at IS NULL LIMIT 1")->fetchColumn();
$prod = (int) $db->query("SELECT id FROM products WHERE deleted_at IS NULL LIMIT 1")->fetchColumn();
$ord  = (int) $db->query("SELECT id FROM orders WHERE deleted_at IS NULL AND statut = 'annulee' LIMIT 1")->fetchColumn();
foreach (["/clients/$cid" => 'corbeille', "/categories/$cat" => 'corbeille', "/produits/$prod" => 'corbeille', "/commandes/$ord" => 'corbeille'] as $url => $word) {
    $b = http('GET', $url, $G)['body'];
    check("$url : confirmation de suppression explicite", str_contains($b, 'data-confirm-title="Supprimer') && str_contains($b, 'data-confirm-ok="Supprimer"') && str_contains($b, $word));
}
$edit = (int) $db->query("SELECT id FROM orders WHERE deleted_at IS NULL AND statut = 'en_attente' LIMIT 1")->fetchColumn();
$f = http('GET', "/commandes/$edit/modifier", $G)['body'];
check('annulation d\'une commande : confirmation ciblée sur le statut', str_contains($f, 'data-confirm-field="statut"') && str_contains($f, 'data-confirm-value="annulee"'));
check('création de commande : aucune confirmation inutile', !str_contains(http('GET', '/commandes/creer', $G)['body'], 'data-confirm'));
$home = http('GET', '/accueil', $G)['body'];
check('lien d\'évitement vers le contenu', str_contains($home, 'class="skip-link" href="#contenu"') && str_contains($home, 'id="contenu"'));
check('message si JavaScript désactivé', str_contains($home, '<noscript>'));
$js = file_get_contents(BASE_PATH . '/public/assets/js/app.js');
check('JavaScript : boîte de dialogue, repli confirm(), alertes, modifications non enregistrées',
    str_contains($js, 'showModal') && str_contains($js, 'window.confirm') && str_contains($js, 'data-alert-close') && str_contains($js, 'beforeunload'));
check('aucun style en ligne ajouté', !str_contains($home, 'style="'));

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
