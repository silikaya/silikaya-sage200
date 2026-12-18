<?php

namespace App\Http\Controllers;

use App\Models\AccessRight;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AccessController extends Controller
{
    public function index()
    {
        $users = User::orderBy('name')->paginate(20);
        $rights = AccessRight::where('company', config('freedom.company'))->where('module', 'customers')
            ->whereIn('user_id', $users->modelKeys())->get()->keyBy('user_id');

        return view('access', compact('users', 'rights'));
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'actions' => 'sometimes|array',
            'actions.*' => ['string', Rule::in(AccessRight::ACTIONS)],
        ]);
        AccessRight::assign($user, 'customers', $data['actions'] ?? []);

        return back()->with('status', 'Customer permissions saved.');
    }
}
