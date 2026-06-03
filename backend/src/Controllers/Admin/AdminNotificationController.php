<?php
namespace App\Controllers\Admin;

use App\Core\Request;
use App\Models\AdminNotification;

class AdminNotificationController {
    public function send(Request $request): void {
        $data = $request->validate([
            'title' => 'required|max:255',
            'message' => 'required',
            'type' => 'required',
            'recipient_type' => 'required',
        ]);

        $userId = null;
        if ($data['recipient_type'] === 'user' && $request->input('recipient_id')) {
            $userId = (int) $request->input('recipient_id');
        }

        AdminNotification::create([
            'user_id' => $userId,
            'title' => $data['title'],
            'message' => $data['message'],
            'type' => $data['type'],
        ]);

        jsonResponse(['success' => true, 'message' => 'Notificação enviada'], 201);
    }

    public function history(Request $request): void {
        $page = (int) $request->get('page', 1);
        $limit = (int) $request->get('limit', 20);

        $result = AdminNotification::paginate($page, $limit);
        jsonResponse(['success' => true] + $result);
    }
}
