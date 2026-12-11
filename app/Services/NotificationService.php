<?php

namespace App\Services;

use App\Models\Order;
use App\Repositories\NotificationRepository;

/**
 * Notifications internes (cloche en haut de page). Respecte les préférences de chaque utilisateur :
 * les messages sont stockés sous forme de données et rédigés à l'affichage, dans la langue du lecteur.
 */
final class NotificationService
{
    private NotificationRepository $repo;

    public function __construct(?NotificationRepository $repo = null)
    {
        $this->repo = $repo ?? new NotificationRepository();
    }

    /** Prévient la personne qui a saisi la commande (sauf si c'est elle qui vient de la modifier). */
    public function orderStatusChanged(int $orderId, string $newStatut, int $actorId): void
    {
        $to = $this->repo->orderCreatorToNotify($orderId);
        if ($to === null || $to === $actorId) {
            return;
        }
        $this->repo->create($to, 'order_status', ['order_id' => $orderId, 'statut' => $newStatut], "/commandes/$orderId");
    }

    /** Alerte les gestionnaires quand des produits atteignent leur seuil (une alerte non lue par produit et par personne). */
    public function checkLowStock(array $productIds): void
    {
        $low = $this->repo->lowStock($productIds);
        if (!$low) {
            return;
        }
        $recipients = $this->repo->stockRecipients();
        foreach ($low as $p) {
            $ref = 'stock:' . (int) $p['id'];
            foreach ($recipients as $uid) {
                if (!$this->repo->existsUnread($uid, $ref)) {
                    $this->repo->create($uid, 'low_stock', [
                        'product_id' => (int) $p['id'], 'nom' => $p['nom'],
                        'stock' => (int) $p['stock'], 'seuil' => (int) $p['seuil_alerte'],
                    ], '/produits/' . (int) $p['id'], $ref);
                }
            }
        }
    }

    /** @return array{text:string,icon:string} message dans la langue courante */
    public static function render(array $n): array
    {
        $d = json_decode((string) $n['data'], true) ?: [];

        if ($n['type'] === 'order_status') {
            $label = Order::STATUTS[$d['statut'] ?? ''] ?? (string) ($d['statut'] ?? '');
            return [
                'icon' => '🧾',
                'text' => t('Commande n° {id} : statut « {statut} »', ['id' => (int) ($d['order_id'] ?? 0), 'statut' => t($label)]),
            ];
        }
        if ($n['type'] === 'low_stock') {
            $nom = (string) ($d['nom'] ?? '');
            return (int) ($d['stock'] ?? 0) === 0
                ? ['icon' => '⛔', 'text' => t('Rupture de stock : « {nom} »', ['nom' => $nom])]
                : ['icon' => '📉', 'text' => t('Stock bas : « {nom} » (reste {stock}, seuil {seuil})', [
                    'nom' => $nom, 'stock' => (int) $d['stock'], 'seuil' => (int) ($d['seuil'] ?? 0),
                ])];
        }
        return ['icon' => '🔔', 'text' => ''];
    }
}
