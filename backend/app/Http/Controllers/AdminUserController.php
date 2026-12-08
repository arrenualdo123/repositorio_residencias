<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class AdminUserController extends Controller
{
    public function index(Request $request)
    {
        abort_unless($request->user()->role === 'admin', 403);

        $users = User::query()
            ->where('role', 'institutional')
            ->whereNull('approved_at')
            ->latest()
            ->get()
            ->map(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'career_code' => $user->career_code,
                'created_at' => $user->created_at?->format('d/m/Y H:i'),
            ])
            ->values();

        return response()->json(['users' => $users]);
    }

    public function approve(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_unless($user->role === 'institutional', 404);

        if (!$user->approved_at) {
            $user->forceFill(['approved_at' => now()])->save();
        }

        return response()->json([
            'message' => 'Cuenta aprobada correctamente.',
            'user' => [
                'id' => $user->id,
                'approved' => true,
            ],
        ]);
    }

    public function destroy(Request $request, User $user)
    {
        abort_unless($request->user()->role === 'admin', 403);
        abort_unless($user->role === 'institutional', 404);

        $user->delete();

        return response()->json(['message' => 'Solicitud rechazada y cuenta eliminada.']);
    }
}
