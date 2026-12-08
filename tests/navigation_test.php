<?php

declare(strict_types=1);

// Usage : php tests/navigation_test.php [http://localhost:8000]   (serveur déjà lancé)
$base     = rtrim($argv[1] ?? 'http://localhost:8000', '/');
$password = 'Gargote2026!';
$total = $failed = 0;

function http(string $method, string $path, string $jar, array $post = []): array
{
    global $base;
    $ch = curl_init($base . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true, CURLOPT_HEADER => true, CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_COOKIEJAR => $jar, CURLOPT_COOKIEFILE => $jar, CURLOPT_TIMEOUT => 10,
    ]);
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $raw = curl_exec($ch);
    if ($raw === false) { exit("Serveur injoignable : $base" . PHP_EOL); }
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $size   = (int) curl_getinfo($ch, CURLINFO_HEADER_SIZE);
    curl_close($ch);
    preg_match('/^Location:\s*(\S+)/mi', substr($raw, 0, $size), $m);
    return ['status' => $status, 'location' => $m[1] ?? null, 'body' => substr($raw, $size)];
}

function check(string $label, bool $ok): void
{
    global $total, $failed;
    $total++;
    if (!$ok) { $failed++; echo "ÉCHEC  $label" . PHP_EOL; }
}

function token(string $body): string
{
    preg_match('/name="_token" value="([^"]+)"/', $body, $m);
    return $m[1] ?? '';
}

function login(string $email, string $pass): string
{
    global $base;
    $jar = tempnam(sys_get_temp_dir(), 'gj');
    $page = http('GET', '/login', $jar);
    http('POST', '/login', $jar, ['_token' => token($page['body']), 'email' => $email, 'password' => $pass]);
    return $jar;
}

$U = 'utilisateur'; $G = 'gestionnaire'; $A = 'admin';
$all = [$U, $G, $A];

// Une commande encore modifiable (les commandes terminées ou annulées sont verrouillées)
$gj = login('gestionnaire@gargote.local', $password);
preg_match('#/commandes/(\d+)/modifier#', http('GET', '/commandes?statut=en_attente', $gj)['body'], $mm);
$editId = (int) ($mm[1] ?? 1);

// chemin => rôles autorisés (les autres reçoivent 403)
$access = [
    '/accueil' => $all, '/profil' => $all,
    '/commandes' => $all, '/commandes/creer' => $all, '/commandes/1' => $all,
    "/commandes/$editId/modifier" => [$G, $A],
    '/clients' => $all, '/clients/creer' => $all, '/clients/1' => $all, '/clients/1/modifier' => $all,
    '/produits' => [$G, $A], '/produits/creer' => [$G, $A], '/produits/1' => [$G, $A], '/produits/1/modifier' => [$G, $A],
    '/categories' => [$G, $A], '/categories/creer' => [$G, $A], '/categories/1' => [$G, $A], '/categories/1/modifier' => [$G, $A],
    '/dashboard' => [$G, $A],
    '/admin/utilisateurs' => [$A], '/admin/utilisateurs/creer' => [$A], '/admin/utilisateurs/1' => [$A],
];

$menus = [
    $U => ['/accueil', '/clients', '/commandes'],
    $G => ['/accueil', '/categories', '/clients', '/commandes', '/corbeille', '/dashboard', '/produits'],
    $A => ['/accueil', '/admin/utilisateurs', '/categories', '/clients', '/commandes', '/corbeille', '/dashboard', '/produits'],
];

$accounts = [$U => 'user@gargote.local', $G => 'gestionnaire@gargote.local', $A => 'admin@gargote.local'];

// --- Visiteur ---------------------------------------------------------------
$jar = tempnam(sys_get_temp_dir(), 'gj');
foreach (['/', '/login', '/register', '/forgot-password'] as $p) {
    check("visiteur $p => 200", http('GET', $p, $jar)['status'] === 200);
}
foreach (array_keys($access) as $p) {
    $r = http('GET', $p, $jar);
    check("visiteur $p => redirection /login", $r['status'] === 303 && str_ends_with((string) $r['location'], '/login'));
}
check('visiteur page inconnue => 404', http('GET', '/nimporte-quoi', $jar)['status'] === 404);
$r = http('GET', '/orders', $jar);
check('ancienne URL /orders => 301 /commandes', $r['status'] === 301 && str_ends_with((string) $r['location'], '/commandes'));

// --- Retour vers la page demandée après connexion ---------------------------
$jar = tempnam(sys_get_temp_dir(), 'gj');
http('GET', '/commandes', $jar);
$page = http('GET', '/login', $jar);
$r = http('POST', '/login', $jar, ['_token' => token($page['body']), 'email' => $accounts[$U], 'password' => $password]);
check('connexion => retour vers /commandes', str_ends_with((string) $r['location'], '/commandes'));

// --- Chaque rôle ------------------------------------------------------------
foreach ($accounts as $role => $email) {
    $jar = login($email, $password);
    $home = http('GET', '/accueil', $jar);
    check("$role connexion OK", $home['status'] === 200);

    preg_match_all('/<a href="([^"]+)" class="nav-link/', $home['body'], $m);
    $menu = $m[1];
    sort($menu);
    check("$role menu = " . implode(',', $menus[$role]) . ' (obtenu : ' . implode(',', $menu) . ')', $menu === $menus[$role]);

    foreach ($menu as $link) {
        check("$role lien de menu $link => 200", http('GET', $link, $jar)['status'] === 200);
    }

    foreach ($access as $path => $roles) {
        $want = in_array($role, $roles, true) ? 200 : 403;
        $got  = http('GET', $path, $jar)['status'];
        check("$role $path attendu $want, obtenu $got", $got === $want);
    }

    $detail = http('GET', '/commandes/1', $jar);
    check("$role fil d'Ariane sur le détail d'une commande",
        str_contains($detail['body'], 'class="breadcrumb"') && str_contains($detail['body'], 'Détail de la commande'));

    check("$role page inconnue => 404 avec menu", ($r = http('GET', '/introuvable', $jar))['status'] === 404 && str_contains($r['body'], 'class="sidebar"'));

    // Déconnexion
    $r = http('POST', '/logout', $jar, ['_token' => token($home['body'])]);
    check("$role déconnexion => /login", $r['status'] === 303);
    check("$role /accueil après déconnexion => /login", http('GET', '/accueil', $jar)['status'] === 303);
}

echo PHP_EOL . ($total - $failed) . "/$total vérifications réussies." . PHP_EOL;
exit($failed === 0 ? 0 : 1);