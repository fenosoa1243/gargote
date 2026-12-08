<?php

namespace App\Services;

use App\Core\Gate;
use App\Core\Logger;
use App\Repositories\TrashRepository;

/**
 * Règles métier de la suppression logique et de la restauration.
 * Chaque méthode retourne ['ok' => bool, 'message' => string].
 */
final class TrashService
{
    private TrashRepository $repo;

    public function __construct(?TrashRepository $repo = null)
    {
        $this->repo = $repo ?? new TrashRepository();
    }

    public function delete(string $type, int $id): array
    {
        if (!TrashRepository::isType($type)) {
            return $this->fail('Type d\'élément inconnu.');
        }

        return $this->repo->atomic(function () use ($type, $id): array {
            $row = $this->repo->find($type, $id);
            if ($row === null || $row['deleted_at'] !== null) {
                return $this->fail('Cet élément n\'existe pas ou est déjà dans la corbeille.');
            }

            $why = $this->deleteBlocker($type, $id, $row);
            if ($why !== null) {
                return $this->fail($why);
            }
            if (!$this->repo->softDelete($type, $id)) {
                return $this->fail('Suppression impossible : l\'élément a été modifié entre-temps.');
            }

            $this->audit('supprime', $type, $id);
            return ['ok' => true, 'message' => sprintf('« %s » a été déplacé dans la corbeille : il peut être restauré.', $row['label'])];
        });
    }

    public function restore(string $type, int $id): array
    {
        if (!TrashRepository::isType($type)) {
            return $this->fail('Type d\'élément inconnu.');
        }

        return $this->repo->atomic(function () use ($type, $id): array {
            $row = $this->repo->find($type, $id);
            if ($row === null || $row['deleted_at'] === null) {
                return $this->fail('Cet élément n\'est pas dans la corbeille.');
            }

            $why = $this->restoreBlocker($type, $id, $row);
            if ($why !== null) {
                return $this->fail($why);
            }
            if (!$this->repo->restore($type, $id)) {
                return $this->fail('Restauration impossible : l\'élément a été modifié entre-temps.');
            }

            $this->audit('restaure', $type, $id);
            return ['ok' => true, 'message' => sprintf('« %s » a été restauré.', $row['label'])];
        });
    }

    /** Pourquoi la suppression est refusée (null = autorisée). */
    private function deleteBlocker(string $type, int $id, array $row): ?string
    {
        switch ($type) {
            case 'clients':
                $n = $this->repo->openOrdersOfCustomer($id);
                return $n > 0
                    ? sprintf('Suppression refusée : ce client a %d commande%s en cours. Terminez ou annulez %s d\'abord.', $n, $n > 1 ? 's' : '', $n > 1 ? 'les' : 'la')
                    : null;
            case 'categories':
                $n = $this->repo->activeProductsOfCategory($id);
                return $n > 0
                    ? sprintf('Suppression refusée : cette catégorie contient encore %d produit%s. Supprimez-les ou déplacez-les d\'abord.', $n, $n > 1 ? 's' : '')
                    : null;
            case 'produits':
                $n = $this->repo->openOrdersWithProduct($id);
                return $n > 0
                    ? sprintf('Suppression refusée : ce produit figure dans %d commande%s en cours.', $n, $n > 1 ? 's' : '')
                    : null;
            case 'commandes':
                return $row['statut'] === 'annulee'
                    ? null
                    : 'Suppression refusée : seule une commande annulée peut être supprimée (une vente réalisée reste dans l\'historique). Annulez-la d\'abord.';
        }
        return 'Suppression non autorisée.';
    }

    /** Pourquoi la restauration est refusée (null = autorisée). */
    private function restoreBlocker(string $type, int $id, array $row): ?string
    {
        switch ($type) {
            case 'clients':
                return $this->repo->phoneTaken($row['telephone'], $id)
                    ? 'Restauration refusée : ce numéro de téléphone est maintenant utilisé par un autre client.' : null;
            case 'categories':
                return $this->repo->categoryNameTaken((string) $row['nom'], $id)
                    ? 'Restauration refusée : une autre catégorie porte déjà ce nom.' : null;
            case 'produits':
                $cat = $this->repo->deletedCategoryName((int) $row['category_id']);
                if ($cat !== null) {
                    return sprintf('Restauration refusée : restaurez d\'abord la catégorie « %s ».', $cat);
                }
                return $this->repo->productNameTaken((string) $row['nom'], (int) $row['category_id'], $id)
                    ? 'Restauration refusée : un produit de même nom existe déjà dans cette catégorie.' : null;
            case 'commandes':
                return null;   // historique : toujours restaurable (reste annulée et verrouillée)
        }
        return 'Restauration non autorisée.';
    }

    private function fail(string $message): array
    {
        return ['ok' => false, 'message' => $message];
    }

    private function audit(string $action, string $type, int $id): void
    {
        $uid = (int) (Gate::user()['id'] ?? 0);
        Logger::write('audit.log', sprintf("[%s] user=%d %s %s #%d\n", gmdate('c'), $uid, $action, $type, $id));
    }
}
