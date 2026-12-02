<?php

namespace App\Http\Controllers;

use App\Models\Branch;
use App\Models\Organization;
use App\Models\SafeDivisionPic;
use App\Models\SafeQrChannel;
use App\Models\User;
use App\Services\SafeReportingService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SafeSettingController extends Controller
{
    public function __construct(private readonly SafeReportingService $safeService)
    {
    }

    public function index(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessSafeSettings(), 403);

        $isSafeAdmin = $user->isSafeAdministrator();
        $canManageAllQr = $isSafeAdmin || $user->isSafeEscalationPic();
        $canManagePics = $user->canManageSafePics();

        $allAssignments = $canManageAllQr
            ? collect()
            : $user->safeDivisionPics()->where('is_active', true)->get();

        $mainAssignments = $isSafeAdmin
            ? collect()
            : $user->safeDivisionPics()
                ->where('is_active', true)
                ->where('role_type', SafeDivisionPic::ROLE_MAIN_PIC)
                ->get();

        // QR Branches & Divisions scope (all PICs within their scope)
        $qrBranchesQuery = Branch::where('is_active', true)->orderBy('name');
        $qrOrgsQuery = Organization::orderBy('name');
        $qrQuery = SafeQrChannel::with(['branch', 'organization'])
            ->withCount('reports')
            ->latest('id');

        if (!$canManageAllQr) {
            $qrBranchIds = $allAssignments->pluck('branch_id')->unique()->values();
            $qrBranchesQuery->whereIn('id', $qrBranchIds);

            $hasCrossDivQr = $allAssignments->contains(fn ($a) => $a->organization_id === null);
            if (!$hasCrossDivQr) {
                $qrOrgsQuery->whereIn('id', $allAssignments->pluck('organization_id')->filter()->unique()->values());
            }

            $qrQuery->where(function (Builder $outer) use ($allAssignments) {
                foreach ($allAssignments as $assignment) {
                    $outer->orWhere(function (Builder $scope) use ($assignment) {
                        $scope->where('branch_id', $assignment->branch_id);
                        if ($assignment->organization_id !== null) {
                            $scope->where('organization_id', $assignment->organization_id);
                        }
                    });
                }
            });
        }

        // PIC Matrix scope (Admin or Main PIC only)
        $picBranches = collect();
        $picOrgs = collect();
        $pics = collect();
        $users = collect();

        if ($canManagePics) {
            $picBranchesQuery = Branch::where('is_active', true)->orderBy('name');
            $picOrgsQuery = Organization::orderBy('name');
            $picsQuery = SafeDivisionPic::with(['branch', 'organization', 'user'])
                ->orderBy('branch_id')
                ->orderBy('organization_id')
                ->orderBy('role_type');

            if (!$isSafeAdmin) {
                $picBranchIds = $mainAssignments->pluck('branch_id')->unique()->values();
                $picBranchesQuery->whereIn('id', $picBranchIds);

                $hasCrossDivMainPic = $mainAssignments->contains(fn ($a) => $a->organization_id === null);
                if (!$hasCrossDivMainPic) {
                    $picOrgsQuery->whereIn('id', $mainAssignments->pluck('organization_id')->filter()->unique()->values());
                }

                $picsQuery->where(function (Builder $outer) use ($mainAssignments) {
                    foreach ($mainAssignments as $assignment) {
                        $outer->orWhere(function (Builder $scope) use ($assignment) {
                            $scope->where('branch_id', $assignment->branch_id);
                            if ($assignment->organization_id !== null) {
                                $scope->where('organization_id', $assignment->organization_id);
                            }
                        });
                    }
                });
            }

            $picBranches = $picBranchesQuery->get();
            $picOrgs = $picOrgsQuery->get();
            $pics = $picsQuery->get();

            $users = User::with('employee.personal')
                ->where(function ($query) {
                    $query->whereHas('employee', fn ($q) => $q->where('is_active', true))
                        ->orWhereDoesntHave('employee')
                        ->orWhereHas('roles', fn ($q) => $q->whereIn('roles.id', [1]));
                })
                ->orderBy('name')
                ->get();
        }

        $roleTypes = $isSafeAdmin
            ? SafeDivisionPic::ROLES
            : [
                SafeDivisionPic::ROLE_CASE_COORDINATOR => SafeDivisionPic::ROLES[SafeDivisionPic::ROLE_CASE_COORDINATOR],
            ];

        $allDivisionSettings = $isSafeAdmin
            ? Organization::orderBy('name')->get()
            : collect();

        $visibilityBranches = $isSafeAdmin
            ? Branch::where('is_active', true)->orderBy('name')->get()
            : collect();

        $branchDivisionVisibility = [];
        if ($isSafeAdmin) {
            foreach ($visibilityBranches as $vb) {
                $visibleIds = $this->safeService->getPublicVisibleOrganizations($vb->id)->pluck('id')->all();
                $branchDivisionVisibility[$vb->id] = $visibleIds;
            }
        }

        return view('safe.settings.index', [
            'title' => 'MHIS S.A.F.E. Settings',
            'isSafeAdmin' => $isSafeAdmin,
            'canManagePics' => $canManagePics,
            'allowCrossDivisionQr' => $canManageAllQr || $allAssignments->contains(fn ($a) => $a->organization_id === null),
            'allowCrossDivisionPic' => $isSafeAdmin || $mainAssignments->contains(fn ($a) => $a->organization_id === null),
            'qrBranches' => $qrBranchesQuery->get(),
            'qrOrganizations' => $qrOrgsQuery->get(),
            'qrChannels' => $qrQuery->get(),
            'branches' => $picBranches,
            'organizations' => $picOrgs,
            'users' => $users,
            'pics' => $pics,
            'roleTypes' => $roleTypes,
            'allDivisionSettings' => $allDivisionSettings,
            'visibilityBranches' => $visibilityBranches,
            'branchDivisionVisibility' => $branchDivisionVisibility,
        ]);
    }

    public function updateDivisions(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->isSafeAdministrator(), 403);

        $validated = $request->validate([
            'branch_id' => ['nullable', Rule::exists('branches', 'id')],
            'visible_organization_ids' => ['nullable', 'array'],
            'visible_organization_ids.*' => ['integer', Rule::exists('organizations', 'id')],
        ]);

        $branchId = !empty($validated['branch_id']) ? (int) $validated['branch_id'] : null;

        $this->safeService->updatePublicDivisionVisibility(
            $validated['visible_organization_ids'] ?? [],
            $branchId
        );

        return redirect()->route('safe.settings.index')
            ->with('success', 'Public form division visibility updated.')
            ->with('active_visibility_branch_id', $branchId);
    }

    public function storePic(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->canManageSafePics(), 403);

        $validated = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')],
            'organization_id' => ['nullable', Rule::exists('organizations', 'id')],
            'user_id' => ['required', Rule::exists('users', 'id')],
            'role_type' => ['required', Rule::in(array_keys(SafeDivisionPic::ROLES))],
            'notify_email' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $branchId = (int) $validated['branch_id'];
        $organizationId = !empty($validated['organization_id']) ? (int) $validated['organization_id'] : null;

        abort_unless(
            $this->safeService->canManagePicAssignment($user, $branchId, $organizationId, $validated['role_type']),
            403
        );

        $this->safeService->assignPic([
            'branch_id' => $branchId,
            'organization_id' => $organizationId,
            'user_id' => (int) $validated['user_id'],
            'role_type' => $validated['role_type'],
            'notify_email' => $request->boolean('notify_email', true),
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('safe.settings.index')->with('success', 'Safeguarding PIC saved successfully.');
    }

    public function updatePic(Request $request, SafeDivisionPic $pic)
    {
        $user = $request->user();
        abort_unless($user && $user->canManageSafePics(), 403);

        $validated = $request->validate([
            'role_type' => ['required', Rule::in(array_keys(SafeDivisionPic::ROLES))],
            'notify_email' => ['nullable', 'boolean'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        abort_unless(
            $this->safeService->canManagePicAssignment($user, $pic->branch_id, $pic->organization_id, $pic->role_type)
            && $this->safeService->canManagePicAssignment($user, $pic->branch_id, $pic->organization_id, $validated['role_type']),
            403
        );

        $this->safeService->updatePic($pic, [
            'role_type' => $validated['role_type'],
            'notify_email' => $request->boolean('notify_email'),
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('safe.settings.index')->with('success', 'PIC assignment updated successfully.');
    }

    public function destroyPic(Request $request, SafeDivisionPic $pic)
    {
        $user = $request->user();
        abort_unless($user && $user->canManageSafePics(), 403);

        abort_unless(
            $this->safeService->canManagePicAssignment($user, $pic->branch_id, $pic->organization_id, $pic->role_type),
            403
        );

        $this->safeService->removePic($pic);

        return redirect()->route('safe.settings.index')->with('success', 'PIC assignment removed.');
    }

    public function storeQrChannel(Request $request)
    {
        $user = $request->user();
        abort_unless($user && $user->canAccessSafeSettings(), 403);

        $validated = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')],
            'organization_id' => ['nullable', Rule::exists('organizations', 'id')],
            'location_label' => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        $branchId = (int) $validated['branch_id'];
        $organizationId = !empty($validated['organization_id']) ? (int) $validated['organization_id'] : null;

        abort_unless(
            $this->safeService->canManageQrChannel($user, $branchId, $organizationId),
            403
        );

        $this->safeService->createQrChannel($validated, $user);

        return redirect()->route('safe.settings.index')->with('success', 'S.A.F.E. QR Channel created successfully.');
    }

    public function toggleQrChannel(Request $request, SafeQrChannel $qrChannel)
    {
        $user = $request->user();
        abort_unless(
            $user && $this->safeService->canManageQrChannel($user, $qrChannel->branch_id, $qrChannel->organization_id),
            403
        );

        $this->safeService->toggleQrChannel($qrChannel);

        return redirect()->route('safe.settings.index')->with('success', 'QR Channel status updated.');
    }

    public function regenerateQrToken(Request $request, SafeQrChannel $qrChannel)
    {
        $user = $request->user();
        abort_unless(
            $user && $this->safeService->canManageQrChannel($user, $qrChannel->branch_id, $qrChannel->organization_id),
            403
        );

        $this->safeService->regenerateQrToken($qrChannel);

        return redirect()->route('safe.settings.index')->with('success', 'QR token regenerated. Please reprint the poster.');
    }

    public function printPoster(Request $request, SafeQrChannel $qrChannel)
    {
        $user = $request->user();
        abort_unless(
            $user && $this->safeService->canManageQrChannel($user, $qrChannel->branch_id, $qrChannel->organization_id),
            403
        );

        $qrChannel->load(['branch', 'organization']);

        return view('safe.settings.print-poster', [
            'channel' => $qrChannel,
            'publicUrl' => $qrChannel->publicUrl(),
        ]);
    }
}
