<?php

declare(strict_types=1);

// Usage : php tests/profile_test.php   (serveur lancé : composer start ; base migrée : composer migrate)
define('BASE_PATH', dirname(__DIR__));
require BASE_PATH . '/vendor/autoload.php';
require __DIR__ . '/http_helpers.php';

use App\Core\Database;
use App\Core\Env;

Env::load(BASE_PATH . '/.env');
$base = 'http://localhost:8000';
$total = $failed = 0;
function check(string $l, bool $ok): void { global $total, $failed; $total++; if (!$ok) { $failed++; echo "ÉCHEC  $l" . PHP_EOL; } }

$db  = Database::connection();
$one = function (string $sql, array $p = []) use ($db) { $s = $db->prepare($sql); $s->execute($p); $v = $s->fetchColumn(); $s->closeCursor(); return $v; };

// --- Deux comptes jetables (supprimés à la fin) ---------------------------------
$tag = 'zz' . strtolower(strtr(bin2hex(random_bytes(3)), '0123456789', 'ghijklmnop'));
$mk  = function (string $role, string $pw) use ($db, $tag): array {
    $email = "$tag.$role@example.test";
    $db->prepare('INSERT INTO users (nom, prenom, email, password, role) VALUES (?,?,?,?,?)')
       ->execute(["Nom$role", 'Test', $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
    return [(int) $db->lastInsertId(), $email];
};
$pwU = 'Motdepasse1';
[$uid, $uMail] = $mk('utilisateur', $pwU);
[$gid, $gMail] = $mk('gestionnaire', $pwU);
register_shutdown_function(function () use ($db, $uid, $gid) {
    $db->exec("DELETE FROM login_attempts WHERE email IN ('pwd:$uid', 'pwd:$gid')");
    $db->exec("DELETE FROM users WHERE id IN ($uid, $gid)");
});

$row = fn (int $id) => (function () use ($db, $id) { $s = $db->prepare('SELECT * FROM users WHERE id = ?'); $s->execute([$id]); $r = $s->fetch(); $s->closeCursor(); return $r; })();

/** Soumet un formulaire : récupère jetons sur la page, poste, retourne la réponse (sans suivre la redirection). */
$submit = function (string $jar, string $formUrl, string $postUrl, array $fields) {
    $r = http('GET', $formUrl, $jar);
    preg_match('/name="_form" value="([^"]+)"/', $r['body'], $m);
    return http('POST', $postUrl, $jar, ['_token' => token($r['body']), '_form' => $m[1] ?? ''] + $fields);
};
$flash = fn (string $jar, string $url) => strip_tags(html_entity_decode(http('GET', $url, $jar)['body']));

// === Accès ====================================================================
$V = tempnam(sys_get_temp_dir(), 'gj');
foreach (['/profil', '/profil/modifier', '/profil/mot-de-passe', '/parametres'] as $u) {
    check("visiteur : $u => /login", str_ends_with((string) http('GET', $u, $V)['location'], '/login'));
}
$U = login_as($uMail, $pwU);
foreach (['/profil', '/profil/modifier', '/profil/mot-de-passe', '/parametres'] as $u) {
    check("connecté : $u accessible", http('GET', $u, $U)['status'] === 200);
}
$page = http('GET', '/profil', $U)['body'];
check('profil : affiche ses propres informations', str_contains($page, $uMail) && str_contains($page, 'Utilisateur'));
check('profil : statistiques de commandes présentes', str_contains($page, 'enregistrée'));

// === Modification du profil ======================================================
$r = $submit($U, '/profil/modifier', '/profil/modifier', ['nom' => 'Rakoto', 'prenom' => 'Jean', 'email' => $uMail, 'role' => 'admin', 'statut' => 'inactif', 'id' => (string) $gid]);
check('profil : nom et prénom modifiés', $row($uid)['nom'] === 'Rakoto' && $row($uid)['prenom'] === 'Jean');
check('profil : rôle et statut jamais modifiables par formulaire', $row($uid)['role'] === 'utilisateur' && $row($uid)['statut'] === 'actif');
check('profil : le compte d\'un autre utilisateur n\'est pas touché', $row($gid)['nom'] === 'Nomgestionnaire');
check('profil : message de confirmation', str_contains($flash($U, '/profil'), 'mis à jour') || str_ends_with((string) $r['location'], '/profil'));

$submit($U, '/profil/modifier', '/profil/modifier', ['nom' => '', 'prenom' => 'X', 'email' => $uMail]);
check('profil : nom obligatoire', $row($uid)['prenom'] === 'Jean');
$submit($U, '/profil/modifier', '/profil/modifier', ['nom' => 'Rakoto', 'prenom' => 'Jean', 'email' => 'pas-un-email']);
check('profil : email invalide refusé', $row($uid)['email'] === $uMail);

// Changement d'email : mot de passe actuel exigé
$newMail = "$tag.nouveau@example.test";
$submit($U, '/profil/modifier', '/profil/modifier', ['nom' => 'Rakoto', 'prenom' => 'Jean', 'email' => $newMail, 'current_password' => '']);
check('email : refusé sans mot de passe actuel', $row($uid)['email'] === $uMail);
$submit($U, '/profil/modifier', '/profil/modifier', ['nom' => 'Rakoto', 'prenom' => 'Jean', 'email' => $newMail, 'current_password' => 'FauxMotDePasse9']);
check('email : refusé avec un mauvais mot de passe', $row($uid)['email'] === $uMail);
$submit($U, '/profil/modifier', '/profil/modifier', ['nom' => 'Rakoto', 'prenom' => 'Jean', 'email' => 'admin@gargote.local', 'current_password' => $pwU]);
check('email : adresse déjà utilisée refusée', $row($uid)['email'] === $uMail);
$submit($U, '/profil/modifier', '/profil/modifier', ['nom' => 'Rakoto', 'prenom' => 'Jean', 'email' => strtoupper($newMail), 'current_password' => $pwU]);
check('email : changé avec le bon mot de passe (stocké en minuscules)', $row($uid)['email'] === $newMail);
$db->exec("DELETE FROM login_attempts WHERE email = 'pwd:$uid'");

// Jeton CSRF absent
$before = $row($uid)['nom'];
http('POST', '/profil/modifier', $U, ['nom' => 'Pirate', 'prenom' => 'X', 'email' => $newMail]);
check('sans jeton CSRF : rien n\'est modifié', $row($uid)['nom'] === $before);

// Double envoi du même formulaire
$r1 = http('GET', '/profil/modifier', $U); preg_match('/name="_form" value="([^"]+)"/', $r1['body'], $m);
$tok = token($r1['body']);
http('POST', '/profil/modifier', $U, ['_token' => $tok, '_form' => $m[1], 'nom' => 'Premier', 'prenom' => 'Jean', 'email' => $newMail]);
http('POST', '/profil/modifier', $U, ['_token' => $tok, '_form' => $m[1], 'nom' => 'Second', 'prenom' => 'Jean', 'email' => $newMail]);
check('double envoi : seul le premier est pris en compte', $row($uid)['nom'] === 'Premier');

// === Mot de passe ===============================================================
$newPw = 'Nouveau2026x';
$pwSubmit = fn (array $f) => $submit($U, '/profil/mot-de-passe', '/profil/mot-de-passe', $f);
$hash0 = $row($uid)['password'];
$pwSubmit(['current_password' => 'Mauvais1234', 'password' => $newPw, 'password_confirmation' => $newPw]);
check('mot de passe : mauvais mot de passe actuel refusé', $row($uid)['password'] === $hash0);
$pwSubmit(['current_password' => $pwU, 'password' => 'court1', 'password_confirmation' => 'court1']);
check('mot de passe : trop court refusé', $row($uid)['password'] === $hash0);
$pwSubmit(['current_password' => $pwU, 'password' => 'seulementdeslettres', 'password_confirmation' => 'seulementdeslettres']);
check('mot de passe : sans chiffre refusé', $row($uid)['password'] === $hash0);
$pwSubmit(['current_password' => $pwU, 'password' => $newPw, 'password_confirmation' => 'Different2026x']);
check('mot de passe : confirmation différente refusée', $row($uid)['password'] === $hash0);
$pwSubmit(['current_password' => $pwU, 'password' => $pwU, 'password_confirmation' => $pwU]);
check('mot de passe : identique à l\'actuel refusé', $row($uid)['password'] === $hash0);
$form = http('GET', '/profil/mot-de-passe', $U)['body'];
check('mot de passe : champs jamais préremplis', !str_contains($form, $pwU) && !str_contains($form, $newPw));

$pwSubmit(['current_password' => $pwU, 'password' => $newPw, 'password_confirmation' => $newPw]);
$h1 = $row($uid)['password'];
check('mot de passe : changé et haché', $h1 !== $hash0 && password_verify($newPw, $h1) && !str_contains($h1, $newPw));
check('mot de passe : session conservée après le changement', http('GET', '/profil', $U)['status'] === 200);
check('mot de passe : l\'ancien ne permet plus de se connecter', !str_ends_with((string) (function () use ($uMail, $pwU) {
    $j = tempnam(sys_get_temp_dir(), 'gj'); $p = http('GET', '/login', $j);
    return http('POST', '/login', $j, ['_token' => token($p['body']), 'email' => (string) $GLOBALS['newMail'], 'password' => $pwU])['location'];
})(), '/accueil'));
check('mot de passe : le nouveau permet de se connecter', http('GET', '/profil', login_as($newMail, $newPw))['status'] === 200);

// Limitation des essais
$db->exec("DELETE FROM login_attempts WHERE email = 'pwd:$uid'");
for ($i = 0; $i < 5; $i++) {
    $pwSubmit(['current_password' => 'Faux' . $i . 'abcdef', 'password' => 'Autre2026abc', 'password_confirmation' => 'Autre2026abc']);
}
$pwSubmit(['current_password' => $newPw, 'password' => 'Autre2026abc', 'password_confirmation' => 'Autre2026abc']);
check('essais limités : même le bon mot de passe est refusé après 5 échecs', $row($uid)['password'] === $h1);
$db->exec("DELETE FROM login_attempts WHERE email = 'pwd:$uid'");

// === Préférences =================================================================
$submit($U, '/parametres', '/parametres', ['pref_per_page' => '25', 'pref_periode' => '7j']);
check('préférences : éléments par page enregistré', (int) $row($uid)['pref_per_page'] === 25);
check('préférences : période ignorée sans accès au tableau de bord', $row($uid)['pref_periode'] === null);
check('préférences : la liste utilise la préférence', str_contains(http('GET', '/clients', $U)['body'], '<option value="25" selected'));
check('préférences : le paramètre d\'URL reste prioritaire', str_contains(http('GET', '/clients?per_page=50', $U)['body'], '<option value="50" selected'));
$submit($U, '/parametres', '/parametres', ['pref_per_page' => '7']);
check('préférences : valeur non proposée refusée', (int) $row($uid)['pref_per_page'] === 25);
$submit($U, '/parametres', '/parametres', ['pref_per_page' => '']);
check('préférences : retour à la valeur par défaut', $row($uid)['pref_per_page'] === null);
check('préférences : défaut = 10 par page', str_contains(http('GET', '/clients', $U)['body'], '<option value="10" selected'));

$G = login_as($gMail, $pwU);
check('préférences gestionnaire : champ période présent', str_contains(http('GET', '/parametres', $G)['body'], 'pref_periode'));
check('préférences utilisateur : champ période absent', !str_contains(http('GET', '/parametres', $U)['body'], 'pref_periode'));
$submit($G, '/parametres', '/parametres', ['pref_per_page' => '', 'pref_periode' => '7j']);
check('préférences : période du tableau de bord enregistrée', $row($gid)['pref_periode'] === '7j');
check('tableau de bord : s\'ouvre sur la période préférée', str_contains(http('GET', '/dashboard', $G)['body'], '7 derniers jours'));
check('tableau de bord : le paramètre d\'URL reste prioritaire', str_contains(http('GET', '/dashboard?periode=today', $G)['body'], 'Période : <strong>Aujourd'));
$submit($G, '/parametres', '/parametres', ['pref_per_page' => '', 'pref_periode' => 'hack']);
check('préférences : période invalide refusée', $row($gid)['pref_periode'] === '7j');

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);
