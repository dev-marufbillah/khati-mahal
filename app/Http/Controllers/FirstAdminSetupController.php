<?php

namespace App\Http\Controllers;

use App\Domain\Access\AccessManager;
use App\Domain\Access\AuditLogger;
use App\Domain\Access\Role;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

/**
 * Secure first-run setup for the owner account.
 *
 * The link only works while the shop has no Super Admin, and only with the
 * SETUP_TOKEN secret that lives in the server environment. Nothing about the
 * password is ever stored in code, logs or the repository: the owner types it
 * here and it is hashed by the framework.
 *
 * Once a Super Admin exists this controller answers 404 for good, so the link
 * cannot be replayed to add a second owner account.
 */
class FirstAdminSetupController extends Controller
{
    public function show(Request $request, string $token): View
    {
        $this->guard($token);

        return view('setup.first-admin', [
            'token' => $token,
            'defaultEmail' => (string) env('SETUP_ADMIN_EMAIL', ''),
            'shopName' => settings('business.name', config('app.name')),
        ]);
    }

    public function store(Request $request, string $token): RedirectResponse
    {
        $this->guard($token);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:80'],
            'email' => ['required', 'email:rfc', 'max:190', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(12)->letters()->mixedCase()->numbers()],
        ], [], [
            'name' => 'name',
            'email' => 'email',
            'password' => 'password',
        ]);

        $user = DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => Str::lower($data['email']),
                'password' => Hash::make($data['password']),
            ]);
            $user->is_active = true;
            $user->email_verified_at = now();
            $user->save();

            // Roles and permissions are seeded at build time; this is a no-op if they exist.
            app(AccessManager::class)->syncCatalogue();
            $user->assignRole(Role::SuperAdmin->value);

            return $user;
        });

        app(AuditLogger::class)->log('setup.first_admin_created', $user, [], ['email' => $user->email]);

        return redirect()
            ->to('/'.trim((string) config('hellosquare.admin_path'), '/').'/login')
            ->with('status', 'Owner account created. Sign in with your email and the password you just chose.');
    }

    /**
     * SETUP_TOKEN must be set in the environment and match, and the shop must
     * still have no owner account. Anything else is a 404, so the page is
     * invisible to visitors and dead after the first use.
     */
    private function guard(string $token): void
    {
        $expected = (string) env('SETUP_TOKEN', '');

        abort_if($expected === '' || ! hash_equals($expected, $token), 404);
        abort_if(User::role(Role::SuperAdmin->value)->exists(), 404);
    }
}
