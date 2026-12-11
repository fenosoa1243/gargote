<?php

namespace App\Services;

use App\Models\Order;
use App\Repositories\CustomerRepository;
use App\Repositories\ProductRepository;

final class OrderService
{
    public const MAX_LINES = 30;
    public const MAX_QTY   = 99;

    private CustomerRepository $customers;
    private ProductRepository $products;

    public function __construct()
    {
        $this->customers = new CustomerRepository();
        $this->products  = new ProductRepository();
    }

    /**
     * @param array  $input             champs scalaires du formulaire (customer_id, statut)
     * @param mixed  $rawLines          $_POST['lines'] : seuls product_id et quantite sont lus
     * @param array  $keptPrices        product_id => prix déjà enregistré dans la commande (modification)
     * @param ?int   $currentCustomerId client actuel de la commande (modification)
     * @param array  $heldQty           product_id => quantité déjà réservée par cette commande (modification)
     * @return array{data:array,errors:array,old:array}
     */
    public function build(array $input, mixed $rawLines, bool $isEdit, array $keptPrices = [], ?int $currentCustomerId = null, ?string $currentStatut = null, array $heldQty = []): array
    {
        $errors = [];
        $str    = fn (mixed $v): string => is_string($v) ? trim($v) : '';

        // --- Client : obligatoire (une commande appartient à un seul client) ---
        // Seule exception : une ancienne commande « de passage » (sans client) peut le rester en modification.
        $cid        = $str($input['customer_id'] ?? '');
        $customerId = null;
        if ($cid === '') {
            if (!$isEdit || $currentCustomerId !== null) {
                $errors['customer_id'] = 'Sélectionnez un client.';
            }
        } else {
            if (!ctype_digit($cid) || strlen($cid) > 12) {
                $errors['customer_id'] = 'Client invalide.';
            } elseif ((int) $cid !== $currentCustomerId && !$this->customers->exists((int) $cid)) {
                $errors['customer_id'] = "Le client sélectionné n'existe pas ou a été supprimé.";
            } else {
                $customerId = (int) $cid;
            }
        }

        // --- Statut (modification seulement) ----------------------------------
        $statutIn = $str($input['statut'] ?? '');
        $statut   = 'en_attente';
        if ($isEdit) {
            if (!isset(Order::STATUTS[$statutIn])) {
                $errors['statut'] = 'Choisissez un statut valide.';
            } elseif ($currentStatut !== null && !isset(Order::allowedStatuts($currentStatut)[$statutIn])) {
                $errors['statut'] = 'Changement de statut non autorisé depuis « ' . (Order::STATUTS[$currentStatut] ?? $currentStatut) . ' ».';
            } else {
                $statut = $statutIn;
            }
        }

        // --- Lignes : lecture ---------------------------------------------------
        $rows = is_array($rawLines) ? $rawLines : [];
        if (count($rows) > 100) {
            $errors['lines'] = 'Trop de lignes envoyées.';
            $rows = array_slice($rows, 0, 100);
        }

        $kept = [];
        $n    = 0;
        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }
            $pid = $str($row['product_id'] ?? '');
            $qty = $str($row['quantite'] ?? '');
            if ($pid === '' && ($qty === '' || $qty === '1')) {
                continue;   // ligne vide laissée par l'interface
            }
            $kept[$n++] = ['pid' => $pid, 'qty' => $qty];
        }

        $old = [
            'customer_id' => $cid,
            'statut'      => $statutIn,
            'lines'       => array_map(fn (array $r) => ['product_id' => $r['pid'], 'quantite' => $r['qty']], $kept),
        ];

        if (!$kept) {
            $errors['lines'] ??= 'Ajoutez au moins un produit à la commande.';
        }

        // --- Lignes : types et valeurs -----------------------------------------
        $ids = [];
        foreach ($kept as $i => $r) {
            if ($r['pid'] === '') {
                $errors["lines.$i.product_id"] = 'Choisissez un produit.';
            } elseif (!ctype_digit($r['pid']) || strlen($r['pid']) > 12 || (int) $r['pid'] < 1) {
                $errors["lines.$i.product_id"] = 'Produit invalide.';
            } else {
                $ids[(int) $r['pid']] = true;
            }

            if ($r['qty'] === '') {
                $errors["lines.$i.quantite"] = 'Indiquez une quantité.';
            } elseif (!ctype_digit($r['qty'])) {
                $errors["lines.$i.quantite"] = 'La quantité doit être un nombre entier positif.';
            } elseif ((int) $r['qty'] < 1) {
                $errors["lines.$i.quantite"] = 'La quantité minimale est 1.';
            } elseif (strlen($r['qty']) > 3 || (int) $r['qty'] > self::MAX_QTY) {
                $errors["lines.$i.quantite"] = 'La quantité maximale par ligne est ' . self::MAX_QTY . '.';
            }
        }

        // --- Lignes : relations (une seule requête pour tous les produits) -------
        $found  = $this->products->findManyByIds(array_keys($ids));
        $merged = [];
        foreach ($kept as $i => $r) {
            if (isset($errors["lines.$i.product_id"]) || isset($errors["lines.$i.quantite"])) {
                continue;
            }
            $pid = (int) $r['pid'];
            $qty = (int) $r['qty'];
            $p   = $found[$pid] ?? null;

            if ($p === null || $p['deleted_at'] !== null) {
                $errors["lines.$i.product_id"] = "Ce produit n'existe plus.";
                continue;
            }
            if ((int) $p['disponible'] !== 1 && !isset($keptPrices[$pid])) {
                $errors["lines.$i.product_id"] = "« {$p['nom']} » n'est plus disponible.";
                continue;
            }
            if (isset($merged[$pid])) {
                if ($merged[$pid]['quantite'] + $qty > self::MAX_QTY) {
                    $errors["lines.$i.quantite"] = 'Quantité cumulée supérieure à ' . self::MAX_QTY . ' pour ce produit.';
                } else {
                    $merged[$pid]['quantite'] += $qty;
                }
                continue;
            }
            $merged[$pid] = [
                'product_id'    => $pid,
                'quantite'      => $qty,
                // Jamais un prix venu du navigateur : prix d'origine de la commande, sinon prix du catalogue
                'prix_unitaire' => (int) ($keptPrices[$pid] ?? $p['prix']),
            ];
        }

        // --- Stock : un produit suivi ne peut pas être commandé au-delà de ce qui reste ---
        // (en modification, la quantité déjà réservée par cette commande redevient disponible)
        if ($statut !== 'annulee') {
            $short = [];
            foreach ($merged as $pid => $l) {
                $stock = $found[$pid]['stock'] ?? null;
                if ($stock === null) {
                    continue;   // stock non suivi
                }
                $available = (int) $stock + (int) ($heldQty[$pid] ?? 0);
                if ($l['quantite'] > $available) {
                    $short[] = sprintf('« %s » : %d demandé(s), %d disponible(s)', $found[$pid]['nom'], $l['quantite'], max(0, $available));
                }
            }
            if ($short) {
                $errors['lines'] = 'Stock insuffisant pour ' . implode(' ; ', $short) . '.';
            }
        }

        if (count($merged) > self::MAX_LINES) {
            $errors['lines'] = 'Une commande ne peut pas dépasser ' . self::MAX_LINES . ' produits différents.';
        }

        $total = 0;
        foreach ($merged as $l) {
            $total += $l['quantite'] * $l['prix_unitaire'];
        }

        return [
            'data' => [
                'customer_id' => $customerId,
                'statut'      => $statut,
                'lines'       => array_values($merged),
                'total'       => $total,
            ],
            'errors' => $errors,
            'old'    => $old,
        ];
    }

    /**
     * Commande déjà lancée (préparation, prête) : seul le statut peut évoluer.
     * @return array{statut:string,errors:array}
     */
    public function buildStatusChange(array $input, string $currentStatut): array
    {
        $in = is_string($input['statut'] ?? null) ? trim($input['statut']) : '';
        if (!isset(Order::allowedStatuts($currentStatut)[$in])) {
            return ['statut' => $currentStatut, 'errors' => ['statut' => 'Changement de statut non autorisé depuis « ' . (Order::STATUTS[$currentStatut] ?? $currentStatut) . ' ».']];
        }
        return ['statut' => $in, 'errors' => []];
    }
}
