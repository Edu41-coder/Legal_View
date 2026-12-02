<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Request;
use App\Core\Response;
use App\Models\ChatThread;
use App\Models\Document;
use App\Models\Favorite;
use App\Models\User;

final class HomeController extends Controller
{
    private const RECENT = 5;

    public function index(Request $request): Response
    {
        $user = Auth::user();
        $id = (int) $user['id'];

        return $this->view('home/dashboard', [
            'title' => 'Inicio',
            'active' => 'home',
            'scripts' => ['chart-counters.js'],
            'user' => $user,
            'counters' => [
                'Documentos' => Document::countByUser($id),
                'Favoritos' => Favorite::countByUser($id),
                'Conversaciones' => ChatThread::countByUser($id),
            ],
            'userCounters' => Auth::isAdmin() ? User::investigadorTotals() : null,
            'documents' => Document::recentByUser($id, self::RECENT),
            'favorites' => Favorite::recentByUser($id, self::RECENT),
            'threads' => ChatThread::recentByUser($id, self::RECENT),
        ]);
    }
}
