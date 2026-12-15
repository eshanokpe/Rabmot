<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\AgentDetailMessage;
use App\Mail\AgentEmailForgetPassword;
use App\Mail\AgentReactivatedMessage;
use App\Mail\AgentSuspendedMessage;
use App\Models\Agent;
use App\Models\AgentCommissionTier;
use App\Models\AgentPasswordModel;
use App\Models\Order;
use App\Models\ProcessHistory;
use App\Models\Wallet;
use App\Models\WalletPayment;
use App\Services\AgentCommissionAuditLogger;
use App\Services\AgentReferralCommissionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class AdminAgentManagementController extends Controller
{
    public function index(Request $request)
    {
        $query = Agent::with('commissionTier');

        if ($search = $request->query('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('username', 'like', "%{$search}%")
                  ->orWhere('fullname', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone_no', 'like', "%{$search}%");
            });
        }

        // One combined status filter: active | suspended | pending | rejected (see Agent::STATUS_LABELS).
        $query->withStatusKey($request->query('status'));

        // Older links may still use ?approval_status=.
        if ($approvalStatus = $request->query('approval_status')) {
            $query->where('approval_status', $approvalStatus);
        }

        $items = $query->latest()->paginate(20)->withQueryString();

        return view('admin.pages.agents.index', compact('items'));
    }

    public function create()
    {
        $tiers = AgentCommissionTier::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.pages.agents.create', compact('tiers'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'username' => 'required',
            'email' => 'required|string|email|max:255|unique:agents,email',
            'fullname' => 'required',
            'phone_no' => 'nullable',
            'location' => 'nullable',
            'gender' => 'required',
            'commission_tier_id' => 'nullable|exists:agent_commission_tiers,id',
            // Same identity documents as self-registration (AgentRegisterController).
            'means_of_identification_type' => 'required|in:national_id,drivers_license,voters_card,international_passport',
            'means_of_identification' => 'required|file|mimes:jpeg,jpg,png,pdf|max:9048',
            'passport_photograph' => 'required|file|mimes:jpeg,jpg,png|max:9048',
        ]);

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($validator);
        }

        $agentData = $request->only(['username', 'email', 'fullname', 'phone_no', 'location', 'gender', 'means_of_identification_type']);

        // Stored where (and named how) self-registration stores them, so the agent profile and
        // Agent Approvals pages can preview/download them.
        $slug = Str::slug($request->input('username'));
        foreach (['means_of_identification' => 'id', 'passport_photograph' => 'passport'] as $field => $suffix) {
            $file = $request->file($field);
            $filename = time() . "_{$slug}_{$suffix}." . $file->getClientOriginalExtension();
            $file->move(public_path('documents/agentApprovals'), $filename);
            $agentData[$field] = $filename;
        }

        // Nobody (not even the admin) knows this password: the agent chooses their own
        // through the "Set Your Password" link in the welcome email.
        $agentData['password'] = Hash::make(Str::random(40));
        $agentData['userType'] = 'agent';
        $agentData['status'] = 'active';
        $agentData['approval_status'] = 'approved';
        $agentData['approved_by'] = Auth::guard('admin')->user()->id;
        $agentData['approved_at'] = now();
        $agentData['referral_code'] = Agent::generateReferralCode();
        $agentData['commission_tier_id'] = $request->input('commission_tier_id');

        $agentData['referred_by'] = null;
        if ($request->filled('referral_code')) {
            $referringAgent = Agent::where('referral_code', $request->input('referral_code'))->first();
            if ($referringAgent) {
                $agentData['referred_by'] = $referringAgent->id;
            }
        }

        $agent = Agent::create($agentData);

        if ($agent->commissionTier) {
            (new AgentCommissionAuditLogger())->log(
                Auth::guard('admin')->user(),
                'agent_tier_assigned',
                "Tier \"{$agent->commissionTier->name}\" assigned to {$agent->fullname} ({$agent->username})",
                null,
                "{$agent->commissionTier->name} ({$agent->commissionTier->rate}%)",
                $agent->id,
                $agent->commissionTier->id
            );
        }

        try {
            $token = AgentPasswordModel::issue($agent->email, 'welcome');
            Mail::to($agent->email)->send(new AgentDetailMessage(
                $agent->email,
                $agent->fullname,
                $agent->username,
                route('agent.reset.password.get', $token),
                AgentPasswordModel::lifetimeHours('welcome')
            ));
        } catch (\Throwable $e) {
            Log::warning('Agent welcome email failed.', [
                'agent_id' => $agent->id,
                'exception' => $e->getMessage(),
            ]);

            return redirect()->route('admin.agents')->with(
                'warning',
                'Agent created, but the welcome email with their set-password link could not be sent. Check the mail settings, then use Reset Credentials (Email) on the agent profile to send them a new link.'
            );
        }

        return redirect()->route('admin.agents')->with('success', "Agent created. A welcome email with a link to set their password was sent to {$agent->email}.");
    }

    public function edit($id)
    {
        $items = Agent::find(decrypt($id));
        return view('admin.pages.agents.edit', compact('items'));
    }

    public function update(Request $request, $id)
    {
        $item = Agent::find($id);

        if ($request->input('status') == 'delete') {
            $item->delete();
            return redirect()->route('admin.agents')->with('success', 'Agent account deleted successfully');
        }
        // Identity documents are optional on edit; when given, they follow the registration rules.
        // An ID document needs an ID type, either chosen now or already on record.
        $request->validate([
            'means_of_identification_type' => [
                \Illuminate\Validation\Rule::requiredIf(fn () => $request->hasFile('means_of_identification') && empty($item->means_of_identification_type)),
                'nullable', 'in:national_id,drivers_license,voters_card,international_passport',
            ],
            'means_of_identification' => 'nullable|file|mimes:jpeg,jpg,png,pdf|max:9048',
            'passport_photograph' => 'nullable|file|mimes:jpeg,jpg,png|max:9048',
        ], [], ['means_of_identification_type' => 'means of identification type']);

        if ($request->filled('means_of_identification_type')) {
            $item->means_of_identification_type = $request->input('means_of_identification_type');
        }
        $this->replaceIdentityDocuments($request, $item);

        $item->username = $request->input('username');
        $item->email = $request->input('email');
        $item->fullname = $request->input('fullname');
        $item->phone_no = $request->input('phone_no');
        $item->location = $request->input('location');
        $item->gender = $request->input('gender');

        if ($request->filled('password')) {
            // Must be hashed like at registration, or the agent can no longer log in.
            $item->password = \Illuminate\Support\Facades\Hash::make($request->input('password'));
        }

        // Only approved agents can be set active/suspended here; pending and rejected
        // applications are decided on the Agent Approvals page.
        $change = null; // 'suspended' or 'reactivated' when the status actually flips
        if ($item->approval_status === 'approved' && in_array($request->input('status'), ['active', 'disable'], true)) {
            if ($item->status === 'active' && $request->input('status') === 'disable') {
                $change = 'suspended';
            } elseif ($item->status === 'disable' && $request->input('status') === 'active') {
                $change = 'reactivated';
            }
            $item->status = $request->input('status');
        }
        $item->save();

        if (!$change) {
            return redirect()->back()->with('success', 'Agent account updated successfully');
        }

        return $this->afterStatusEmail($item, $change, "Agent account updated and {$change}.");    }

    /**
     * Store newly uploaded ID document / passport photograph for an agent, using the same folder
     * and naming as registration, and remove the files they replace.
     */
    private function replaceIdentityDocuments(Request $request, Agent $agent): void
    {
        $dir = public_path('documents/agentApprovals');
        $slug = Str::slug($request->input('username') ?: $agent->username);

        foreach (['means_of_identification' => 'id', 'passport_photograph' => 'passport'] as $field => $suffix) {
            if (!$request->hasFile($field)) {
                continue;
            }
            $file = $request->file($field);
            $filename = time() . "_{$slug}_{$suffix}." . $file->getClientOriginalExtension();
            $file->move($dir, $filename);

            $old = $agent->{$field};
            $agent->{$field} = $filename;
            if ($old && $old !== $filename && is_file("{$dir}/{$old}")) {
                @unlink("{$dir}/{$old}");
            }
        }
    }

    public function show($id)
    {
        $agent = Agent::find(decrypt($id));

        if (!$agent) {
            abort(404);
        }

        $orders = Order::where('user_id', $agent->id)
            ->where('user_email', $agent->email)
            ->where('userType', 'agent')
            ->latest()
            ->paginate(10, ['*'], 'orders_page');

        $processHistory = ProcessHistory::where('user_id', $agent->id)
            ->where('user_email', $agent->email)
            ->where('userType', 'agent')
            ->latest()
            ->get();

        $withdrawals = Wallet::where('user_id', $agent->id)
            ->where('user_email', $agent->email)
            ->where('userType', 'agent')
            ->latest()
            ->paginate(10, ['*'], 'withdrawals_page');

        $totalEarning = WalletPayment::where('user_id', $agent->id)
            ->where('user_email', $agent->email)
            ->where('userType', 'agent')
            ->sum('amount');

        $totalWithdrawn = Wallet::where('user_id', $agent->id)
            ->where('user_email', $agent->email)
            ->where('userType', 'agent')
            ->where('status', 'paid')
            ->sum('amount');

        $walletBalance = $totalEarning - $totalWithdrawn;

        $referredBy = $agent->referred_by ? Agent::find($agent->referred_by) : null;

        $referredAgents = Agent::where('referred_by', $agent->id)->latest()->get();

        $totalReferralCommission = WalletPayment::where('user_id', $agent->id)
            ->where('user_email', $agent->email)
            ->where('userType', 'agent')
            ->where('type', 'referral_commission')
            ->sum('amount');

        $commissionResolution = (new AgentReferralCommissionService())->resolveRateForAgent($agent);
        $tiers = AgentCommissionTier::orderBy('sort_order')->orderBy('name')->get();

        return view('admin.pages.agents.show', compact(
            'agent', 'orders', 'processHistory', 'withdrawals',
            'totalEarning', 'totalWithdrawn', 'walletBalance',
            'referredBy', 'referredAgents', 'totalReferralCommission',
            'commissionResolution', 'tiers'
        ));
    }

    public function setCommissionTier(Request $request, $id)
    {
        $validated = $request->validate([
            'commission_tier_id' => 'nullable|exists:agent_commission_tiers,id',
        ]);

        $agent = Agent::findOrFail(decrypt($id));
        $admin = Auth::guard('admin')->user();
        $oldTier = $agent->commissionTier;
        $newTier = isset($validated['commission_tier_id'])
            ? AgentCommissionTier::findOrFail($validated['commission_tier_id'])
            : null;

        $agent->commission_tier_id = $newTier?->id;
        $agent->save();

        (new AgentCommissionAuditLogger())->log(
            $admin,
            $newTier ? 'agent_tier_assigned' : 'agent_tier_cleared',
            ($newTier ? "Tier \"{$newTier->name}\" assigned to " : 'Assigned tier cleared for ')
                . "{$agent->fullname} ({$agent->username})",
            $oldTier ? "{$oldTier->name} ({$oldTier->rate}%)" : null,
            $newTier ? "{$newTier->name} ({$newTier->rate}%)" : null,
            $agent->id,
            $newTier?->id
        );

        return redirect()->back()->with('success', $newTier
            ? "Commission tier \"{$newTier->name}\" assigned successfully."
            : 'Agent commission tier cleared.');
    }

    public function setOverride(Request $request, $id)
    {
        $validated = $request->validate([
            'override_rate' => 'required|numeric|min:0|max:100',
        ]);

        $agent = Agent::find(decrypt($id));
        if (!$agent) {
            return redirect()->back()->with('error', 'Agent not found.');
        }

        $admin = Auth::guard('admin')->user();
        $old = $agent->commission_override_rate;

        $agent->commission_override_rate = $validated['override_rate'];
        $agent->save();

        (new AgentCommissionAuditLogger())->log(
            $admin,
            'override_set',
            "Commission override for {$agent->fullname} ({$agent->username}) set to {$agent->commission_override_rate}%" . (is_null($old) ? '' : " (was {$old}%)"),
            $old !== null ? (string) $old : null,
            (string) $agent->commission_override_rate,
            $agent->id
        );

        return redirect()->back()->with('success', 'Commission override set.');
    }

    public function clearOverride($id)
    {
        $agent = Agent::find(decrypt($id));
        if (!$agent) {
            return redirect()->back()->with('error', 'Agent not found.');
        }

        $admin = Auth::guard('admin')->user();
        $old = $agent->commission_override_rate;

        $agent->commission_override_rate = null;
        $agent->save();

        (new AgentCommissionAuditLogger())->log(
            $admin,
            'override_cleared',
            "Commission override cleared for {$agent->fullname} ({$agent->username}); reverts to tier/base rate",
            $old !== null ? (string) $old : null,
            null,
            $agent->id
        );

        return redirect()->back()->with('success', 'Commission override cleared.');
    }

    public function activate($id)
    {
        $agent = Agent::find(decrypt($id));
        if (!$agent) {
            return redirect()->back()->with('error', 'Agent not found.');
        }
        if ($agent->approval_status !== 'approved') {
            return redirect()->back()->with('error', 'This agent has not been approved yet. Review the application under Agent Approvals first.');
        }
        $wasSuspended = $agent->status === 'disable';
        $agent->status = 'active';
        $agent->save();

        if (!$wasSuspended) {
            return redirect()->back()->with('success', 'Agent activated successfully.');
        }

        return $this->afterStatusEmail($agent, 'reactivated', 'Agent reactivated successfully.');
    }

    public function suspend($id)
    {
        $agent = Agent::find(decrypt($id));
        if (!$agent) {
            return redirect()->back()->with('error', 'Agent not found.');
        }
        $wasActive = $agent->status === 'active';
        $agent->status = 'disable';
        $agent->save();

        if (!$wasActive) {
            return redirect()->back()->with('success', 'Agent suspended successfully.');
        }

        return $this->afterStatusEmail($agent, 'suspended', 'Agent suspended successfully.');
    }

    /**
     * Email the agent that their account was suspended or reactivated, then redirect back.
     * The status change stands even if the email fails; the failure is logged and the admin
     * is asked to tell the agent themselves.
     */
    private function afterStatusEmail(Agent $agent, string $change, string $successMessage)
    {
        $mail = $change === 'suspended'
            ? new AgentSuspendedMessage($agent->email, $agent->fullname, $agent->username)
            : new AgentReactivatedMessage($agent->email, $agent->fullname, $agent->username);

        try {
            Mail::to($agent->email)->send($mail);
        } catch (\Throwable $e) {
            Log::error("Agent {$change} email failed", ['agent_id' => $agent->id, 'error' => $e->getMessage()]);

            return redirect()->back()
                ->with('success', $successMessage)
                ->with('error', 'The ' . ($change === 'suspended' ? 'suspension' : 'reactivation') . " email to {$agent->email} could not be sent. Please let the agent know.");
        }

        return redirect()->back()->with('success', "{$successMessage} A notification email was sent to {$agent->email}.");
    }

    public function resetCredentials($id)
    {
        $agent = Agent::find(decrypt($id));
        if (!$agent) {
            return redirect()->back()->with('error', 'Agent not found.');
        }

        $token = AgentPasswordModel::issue($agent->email, 'admin_reset');
        $hours = AgentPasswordModel::lifetimeHours('admin_reset');

        try {
            Mail::to($agent->email)->send(new AgentEmailForgetPassword($agent->email, $token, "{$hours} hours"));
        } catch (\Throwable $e) {
            Log::error('Agent reset credentials email failed', ['agent_id' => $agent->id, 'error' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Could not send the password reset email. Please try again.');
        }

        return redirect()->back()->with('success', "Password reset email sent to {$agent->email}. The link works once and expires in {$hours} hours.");
    }
}
