<?php

namespace App\Http\Controllers;

use App\Models\IMS\ImsNotification;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;

class NotificationController extends Controller
{
    public function getWarehouseNotifications()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        try {
            $warehouseUrl = rtrim(config('portals.targets.warehouse.base_url', 'http://10.11.10.130:8087'), '/');

            $response = Http::connectTimeout(1)->timeout(3)->get($warehouseUrl . '/api/notifications/external/get-data', [
                'username' => $user->username,
                'departemen' => $user->departemen,
            ]);

            return $response->json();
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal terhubung ke Warehouse system: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function getAllNotifications()
    {
        $user = Auth::user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Unauthorized'], 401);
        }

        $items = collect();
        $imsUnreadCount = 0;

        if (Schema::hasTable('ims_notifications')) {
            $imsItems = ImsNotification::forUser($user)->latest()->take(15)->get();
            $imsUnreadCount = ImsNotification::forUser($user)->where('is_read', false)->count();

            foreach ($imsItems as $notif) {
                $items->push([
                    'id' => $notif->id,
                    'source' => 'ims',
                    'target_role' => $notif->target_role,
                    'type' => 'ims',
                    'title' => $notif->title,
                    'message' => $notif->message,
                    'is_read' => (bool) $notif->is_read,
                    'created_at_human' => $notif->created_at?->diffForHumans() ?? '',
                    'read_url' => route('ims.notifications.read', $notif),
                    'delete_url' => route('ims.notifications.destroy', $notif),
                    'url' => $notif->document_request_id
                        ? route('ims.document-control.show', $notif->document_request_id)
                        : route('ims.dashboard'),
                    'sort_ts' => $notif->created_at?->timestamp ?? 0,
                ]);
            }
        }

        $warehouseUnreadCount = 0;
        try {
            $warehouseUrl = rtrim(config('portals.targets.warehouse.base_url', 'http://10.11.10.130:8087'), '/');
            $response = Http::connectTimeout(1)->timeout(2)->get($warehouseUrl . '/api/notifications/external/get-data', [
                'username' => $user->username,
                'departemen' => $user->departemen,
            ]);

            if ($response->successful()) {
                $payload = $response->json();
                foreach (($payload['data'] ?? []) as $n) {
                    $isRead = (bool) ($n['is_read'] ?? false);
                    if (!$isRead) {
                        $warehouseUnreadCount++;
                    }
                    $items->push([
                        'id' => $n['id'] ?? null,
                        'source' => 'warehouse',
                        'target_role' => 'Warehouse',
                        'type' => $n['type'] ?? 'warehouse',
                        'title' => $n['title'] ?? 'Warehouse Notification',
                        'message' => $n['message'] ?? '',
                        'is_read' => $isRead,
                        'created_at_human' => $n['created_at_human'] ?? '',
                        'read_url' => null,
                        'url' => route('portal.redirect.get', 'warehouse') . '?redirect=' . urlencode((string) ($n['url'] ?? '/')),
                        'sort_ts' => isset($n['created_at']) ? strtotime((string) $n['created_at']) : 0,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            // Warehouse offline — keep IMS notifications intact
        }

        $sorted = $items->sortByDesc('sort_ts')->take(15)->values();

        return response()->json([
            'success' => true,
            'unread_count' => $imsUnreadCount + $warehouseUnreadCount,
            'ims_unread_count' => $imsUnreadCount,
            'ims_total_count' => $imsItems->count(),
            'data' => $sorted,
        ]);
    }
}
