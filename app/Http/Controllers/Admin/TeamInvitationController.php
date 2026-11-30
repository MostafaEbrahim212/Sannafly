<?php

namespace App\Http\Controllers\Admin;

use App\Exceptions\QuotaExceededException;
use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Services\Saas\QuotaService;
use App\Services\Tenancy\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;

class TeamInvitationController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenantContext,
        private readonly QuotaService $quotas,
    ) {}

    public function index(): Response
    {
        $invitations = TenantInvitation::query()
            ->with(['role:id,name,slug', 'inviter:id,name'])
            ->latest()
            ->get();

        return Inertia::render('Admin/Team/Invitations', [
            'invitations' => $invitations,
            'roles' => Role::query()->orderBy('name')->get(['id', 'name', 'slug']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $tenant = $this->tenantContext->getTenant();
        abort_if(! $tenant, 404);

        try {
            $this->quotas->assertWithinQuota($tenant, 'max_staff');
        } catch (QuotaExceededException $e) {
            return back()->with('error', $e->getMessage());
        }

        $data = $request->validate([
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('tenant_invitations', 'email')->where('tenant_id', $tenant->id),
                Rule::unique('users', 'email')->where('tenant_id', $tenant->id),
            ],
            'role_id' => ['nullable', 'integer', Rule::exists('roles', 'id')->where('tenant_id', $tenant->id)],
        ]);

        TenantInvitation::query()->create([
            'email' => Str::lower(trim($data['email'])),
            'role_id' => $data['role_id'] ?? null,
            'token' => Str::random(48),
            'invited_by' => $request->user()?->id,
            'expires_at' => now()->addDays(7),
        ]);

        return back()->with('success', __('Invitation created. Share the invite link with your team member.'));
    }

    public function destroy(TenantInvitation $invitation): RedirectResponse
    {
        $invitation->delete();

        return back()->with('success', __('Invitation revoked.'));
    }

    public function showAccept(string $token): Response
    {
        $invitation = TenantInvitation::withoutTenantScope()
            ->with(['tenant:id,name,subdomain', 'role:id,name'])
            ->where('token', $token)
            ->firstOrFail();

        abort_if($invitation->isAccepted() || $invitation->isExpired(), 410, 'This invitation is no longer valid.');

        return Inertia::render('Saas/AcceptInvitation', [
            'invitation' => $invitation,
        ]);
    }

    public function accept(Request $request, string $token): RedirectResponse
    {
        $invitation = TenantInvitation::withoutTenantScope()
            ->with('tenant')
            ->where('token', $token)
            ->firstOrFail();

        abort_if($invitation->isAccepted() || $invitation->isExpired() || ! $invitation->tenant, 410, 'This invitation is no longer valid.');

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'password' => ['required', Password::min(8)->mixedCase()->numbers()],
        ]);

        $tenant = $invitation->tenant;

        $user = $this->tenantContext->runForTenant($tenant, function () use ($tenant, $invitation, $data): User {
            return $this->quotas->consumeAtomically($tenant, 'max_staff', function () use ($invitation, $data): User {
                $lockedInvitation = TenantInvitation::withoutTenantScope()
                    ->whereKey($invitation->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_if($lockedInvitation->isAccepted() || $lockedInvitation->isExpired(), 410, 'This invitation is no longer valid.');

                $user = User::query()->create([
                    'name' => trim($data['name']),
                    'email' => $lockedInvitation->email,
                    'password' => Hash::make($data['password']),
                    'status' => 'active',
                    'email_verified_at' => now(),
                ]);

                if ($lockedInvitation->role_id) {
                    $user->roles()->sync([$lockedInvitation->role_id]);
                }

                $lockedInvitation->update(['accepted_at' => now()]);

                return $user;
            });
        });

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return redirect('/admin')->with('success', __('Welcome to the team!'));
    }
}
