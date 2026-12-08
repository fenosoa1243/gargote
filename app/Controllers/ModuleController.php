<?php

namespace App\Controllers;

use App\Core\Database;
use App\Core\Gate;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Models\Order;
use PDO;
use PDOException;

final class ModuleController extends Controller
{
    private array $m;
    private PDO $db;

    public function __construct(string $key)
    {
        $this->m = config("modules.$key");
        $this->m['key'] = $key;
        $this->db = Database::connection();
    }

    public function index(): void
    {
        $this->page($this->m['plural'], 'Consultez et gérez les enregistrements.',
            [['label' => $this->m['plural']]]);
    }

    public function create(): void
    {
        $this->form(null);
    }

    public function store(): void
    {
        $this->verifyCsrf($this->path('/creer'));
        $data = $this->validated();
        if (isset($data['errors'])) {
            $this->backWithErrors($this->path('/creer'), $data['errors'], $data['old']);
        }

        try {
            $this->save(null, $data);
            Session::flash('success', $this->m['detail'] . ' créé avec succès.');
            Response::redirect($this->path());
        } catch (PDOException $e) {
            $this->backWithErrors($this->path('/creer'), ['global' => $this->databaseError($e)], $data);
        }
    }

    public function show(string $id): void
    {
        $id = (int) $id;
        $row = $this->find($id);
        if (!$row) { http_response_code(404); $this->page('Introuvable', 'Cet enregistrement n’existe pas.', [$this->list()]); return; }
        $actions = Gate::can($this->perm('edit'))
            ? [['label' => 'Modifier', 'url' => $this->path("/$id/modifier"), 'class' => 'btn-primary']] : [];
        $this->page($this->m['detail'] . " n° $id", 'Fiche de l’enregistrement.',
            [$this->list(), ['label' => $this->m['detail'] . " n° $id"]], ['actions' => $actions, 'record' => $row, 'backUrl' => $this->path()]);
    }

    public function edit(string $id): void
    {
        $row = $this->find((int) $id);
        if (!$row) { http_response_code(404); $this->page('Introuvable', 'Cet enregistrement n’existe pas.', [$this->list()]); return; }
        $this->form($row);
    }

    public function update(string $id): void
    {
        $id = (int) $id;
        $this->verifyCsrf($this->path("/$id/modifier"));
        if (!$this->find($id)) { Response::redirect($this->path()); }
        $data = $this->validated();
        if (isset($data['errors'])) { $this->backWithErrors($this->path("/$id/modifier"), $data['errors'], $data['old']); }
        try {
            $this->save($id, $data);
            Session::flash('success', $this->m['detail'] . ' modifié avec succès.');
            Response::redirect($this->path());
        } catch (PDOException $e) {
            $this->backWithErrors($this->path("/$id/modifier"), ['global' => $this->databaseError($e)], $data);
        }
    }

    public function destroy(string $id): void
    {
        $id = (int) $id;
        $this->verifyCsrf($this->path());
        $table = $this->table();
        $stmt = $this->db->prepare("UPDATE $table SET deleted_at = datetime('now'), updated_at = datetime('now') WHERE id = :id");
        $stmt->execute(['id' => $id]);
        Session::flash('success', 'Enregistrement supprimé.');
        Response::redirect($this->path());
    }

    private function form(?array $row): void
    {
        $editing = $row !== null;
        $data = [
            'title' => ($editing ? $this->m['edit'] : $this->m['new']),
            'heading' => ($editing ? $this->m['edit'] : $this->m['new']),
            'module' => $this->m,
            'record' => $row ?? [],
            'formAction' => $editing ? $this->path('/' . (int)$row['id'] . '/modifier') : $this->path(),
            'backUrl' => $this->path(),
            'categories' => $this->options('categories'),
            'customers' => $this->options('customers'),
            'products' => $this->options('products'),
            'statuses' => Order::STATUTS,
            'breadcrumbs' => [$this->list(), ['label' => $editing ? 'Modifier' : 'Créer']],
        ];
        View::render('modules/form', $data, 'layouts/app');
    }

    private function validated(): array
    {
        $key = $this->m['key'];
        $fields = match ($key) {
            'clients' => ['nom', 'prenom', 'telephone', 'adresse'],
            'categories' => ['nom', 'description'],
            'produits' => ['nom', 'category_id', 'type', 'prix', 'disponible'],
            'commandes' => ['customer_id', 'statut', 'product_id', 'quantite'],
            default => [],
        };
        $old = $this->post($fields);
        $errors = [];
        if (in_array($key, ['clients', 'categories', 'produits'], true) && $old['nom'] === '') $errors['nom'] = 'Ce champ est obligatoire.';
        if ($key === 'produits') {
            if ((int)$old['category_id'] < 1 || !$this->exists('categories', (int)$old['category_id'])) $errors['category_id'] = 'Choisissez une catégorie valide.';
            if (!in_array($old['type'], ['plat', 'boisson'], true)) $errors['type'] = 'Type invalide.';
            if ($old['prix'] === '' || !ctype_digit($old['prix'])) $errors['prix'] = 'Saisissez un prix entier positif.';
            if (!in_array($old['disponible'], ['0', '1'], true)) $errors['disponible'] = 'Disponibilité invalide.';
            if (strlen($old['nom']) > 120) $errors['nom'] = '120 caractères maximum.';
        }
        if ($key === 'commandes') {
            if ((int)$old['customer_id'] < 0 || ((int)$old['customer_id'] > 0 && !$this->exists('customers', (int)$old['customer_id']))) $errors['customer_id'] = 'Client invalide.';
            if (!isset(Order::STATUTS[$old['statut']])) $errors['statut'] = 'Statut invalide.';
            if ((int)$old['product_id'] < 1 || !$this->exists('products', (int)$old['product_id'])) $errors['product_id'] = 'Choisissez un produit valide.';
            if ($old['quantite'] === '' || !ctype_digit($old['quantite']) || (int)$old['quantite'] < 1) $errors['quantite'] = 'La quantité doit être supérieure à zéro.';
        }
        if ($key === 'clients' && strlen($old['nom']) > 100) $errors['nom'] = '100 caractères maximum.';
        if ($key === 'categories' && strlen($old['nom']) > 100) $errors['nom'] = '100 caractères maximum.';
        return $errors ? ['errors' => $errors, 'old' => $old] : $old;
    }

    private function save(?int $id, array $d): void
    {
        $key = $this->m['key'];
        if ($key === 'clients') {
            $sql = $id ? "UPDATE customers SET nom=:nom, prenom=:prenom, telephone=:telephone, adresse=:adresse, updated_at=datetime('now') WHERE id=:id"
                       : 'INSERT INTO customers (nom,prenom,telephone,adresse) VALUES (:nom,:prenom,:telephone,:adresse)';
            $this->execute($sql, ['nom'=>$d['nom'],'prenom'=>$d['prenom'],'telephone'=>$d['telephone'] ?: null,'adresse'=>$d['adresse'] ?: null,'id'=>$id]);
        } elseif ($key === 'categories') {
            $sql = $id ? "UPDATE categories SET nom=:nom, description=:description, updated_at=datetime('now') WHERE id=:id"
                       : 'INSERT INTO categories (nom,description) VALUES (:nom,:description)';
            $this->execute($sql, ['nom'=>$d['nom'],'description'=>$d['description'] ?: null,'id'=>$id]);
        } elseif ($key === 'produits') {
            $values = ['nom'=>$d['nom'],'category_id'=>(int)$d['category_id'],'type'=>$d['type'],'prix'=>(int)$d['prix'],'disponible'=>(int)$d['disponible'],'id'=>$id];
            $sql = $id ? "UPDATE products SET nom=:nom, category_id=:category_id, type=:type, prix=:prix, disponible=:disponible, updated_at=datetime('now') WHERE id=:id"
                       : 'INSERT INTO products (nom,category_id,type,prix,disponible) VALUES (:nom,:category_id,:type,:prix,:disponible)';
            $this->execute($sql, $values);
        } elseif ($key === 'commandes') {
            $user = Gate::user();
            $product = $this->db->prepare('SELECT prix FROM products WHERE id=:id AND deleted_at IS NULL');
            $product->execute(['id'=>(int)$d['product_id']]);
            $price = (int)$product->fetchColumn();
            $qty = (int)$d['quantite'];
            $total = $price * $qty;
            $this->db->beginTransaction();
            try {
                if ($id) {
                    $this->execute("UPDATE orders SET customer_id=:customer_id, statut=:statut, total=:total, updated_at=datetime('now') WHERE id=:id", ['customer_id'=>(int)$d['customer_id'] ?: null,'statut'=>$d['statut'],'total'=>$total,'id'=>$id]);
                    $this->execute('DELETE FROM order_lines WHERE order_id=:id', ['id'=>$id]);
                    $orderId = $id;
                } else {
                    $this->execute('INSERT INTO orders (customer_id,user_id,statut,total) VALUES (:customer_id,:user_id,:statut,:total)', ['customer_id'=>(int)$d['customer_id'] ?: null,'user_id'=>(int)$user['id'],'statut'=>$d['statut'],'total'=>$total]);
                    $orderId = (int)$this->db->lastInsertId();
                }
                $this->execute('INSERT INTO order_lines (order_id,product_id,quantite,prix_unitaire) VALUES (:order_id,:product_id,:quantite,:prix)', ['order_id'=>$orderId,'product_id'=>(int)$d['product_id'],'quantite'=>$qty,'prix'=>$price]);
                $this->db->commit();
            } catch (\Throwable $e) { $this->db->rollBack(); throw $e; }
        }
    }

    private function find(int $id): ?array
    {
        $table = $this->table();
        $stmt = $this->db->prepare("SELECT * FROM $table WHERE id=:id AND " . ($table === 'users' ? '1=1' : 'deleted_at IS NULL'));
        $stmt->execute(['id'=>$id]);
        $row = $stmt->fetch();
        if (!$row) return null;
        if ($this->m['key'] === 'commandes') {
            $line = $this->db->prepare('SELECT product_id, quantite FROM order_lines WHERE order_id=:id ORDER BY id LIMIT 1');
            $line->execute(['id'=>$id]);
            $row = array_merge($row, $line->fetch() ?: ['product_id'=>'','quantite'=>'1']);
        }
        return $row;
    }

    private function table(): string
    {
        return ['clients'=>'customers','categories'=>'categories','produits'=>'products','commandes'=>'orders'][$this->m['key']] ?? 'customers';
    }

    private function options(string $table): array
    {
        $sql = match ($table) {
            'categories' => 'SELECT id, nom AS label FROM categories WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE',
            'customers' => "SELECT id, (prenom || ' ' || nom) AS label FROM customers WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE",
            'products' => 'SELECT id, nom AS label FROM products WHERE deleted_at IS NULL ORDER BY nom COLLATE NOCASE',
        };
        return $this->db->query($sql)->fetchAll();
    }

    private function exists(string $table, int $id): bool
    {
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM $table WHERE id=:id AND deleted_at IS NULL");
        $stmt->execute(['id'=>$id]);
        return (int)$stmt->fetchColumn() > 0;
    }

    private function execute(string $sql, array $params): void
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_filter($params, fn($v, $k) => $k !== 'id' || $v !== null, ARRAY_FILTER_USE_BOTH));
    }

    private function databaseError(PDOException $e): string
    {
        return str_contains(strtolower($e->getMessage()), 'unique') ? 'Cette valeur existe déjà.' : 'Enregistrement impossible. Vérifiez les données saisies.';
    }

    private function path(string $suffix = ''): string { return $this->m['path'] . $suffix; }
    private function perm(string $action): string { return $this->m['permissions'][$action]; }
    private function list(): array { return ['label' => $this->m['plural'], 'url' => $this->m['path']]; }

    private function page(string $heading, string $description, array $crumbs, array $extra = []): void
    {
        View::render('modules/placeholder', array_merge(['title'=>$heading,'heading'=>$heading,'description'=>$description,'breadcrumbs'=>$crumbs], $extra), 'layouts/app');
    }
}
