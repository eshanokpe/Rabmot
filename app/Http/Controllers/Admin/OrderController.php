<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\DeliveredMode;
use App\Mail\DeliveryinprogressMode;
use App\Mail\ProcessingMode;
use App\Mail\ReadyforDeliveryMode;
use App\Models\Admin;
use App\Models\Agent;
use App\Models\ProcessHistory;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    // Customer email for each status, the same ones the Document Process pages send
    private const STATUS_MAILS = [
        '1' => ProcessingMode::class,
        '2' => ReadyforDeliveryMode::class,
        '3' => DeliveryinprogressMode::class,
        '4' => DeliveredMode::class,
    ];

    // Main Order List with filters
    public function index(Request $request)
    {
        $query = ProcessHistory::with(['user', 'adminAssigned'])
            ->latest();

        // Apply filters
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('process_type')) {
            $query->where('process_type', $request->process_type);
        }
        if ($request->filled('user_type')) {
            $query->where('userType', $request->user_type);
        }
        if ($request->filled('date_from')) {
            $query->where('created_at', '>=', Carbon::parse($request->date_from)->startOfDay());
        }
        if ($request->filled('date_to')) {
            $query->where('created_at', '<=', Carbon::parse($request->date_to)->endOfDay());
        }
        if ($request->filled('assigned_admin_id')) {
            $query->where('assigned_admin_id', $request->assigned_admin_id);
        }

        $orders = $query->paginate(20)->withQueryString();
        $admins = Admin::where('status', 'active')->get();
        $serviceTypes = ProcessHistory::distinct()->pluck('process_type');

        return view('admin.pages.orders.index', compact('orders', 'admins', 'serviceTypes'));
    }

    // Filter by single status
    public function byStatus($status)
    {
        $orders = ProcessHistory::with(['user', 'adminAssigned'])
            ->where('status', $status)
            ->latest()
            ->paginate(20);

        $admins = Admin::where('status', 'active')->get();
        $serviceTypes = ProcessHistory::distinct()->pluck('process_type');

        return view('admin.pages.orders.index', compact('orders', 'status', 'admins', 'serviceTypes'));
    }

    // Orders assigned to current admin
    public function assigned(Request $request)
    {
        $adminId = auth()->guard('admin')->id();
        $orders = ProcessHistory::with(['user'])
            ->where('assigned_admin_id', $adminId)
            ->latest()
            ->paginate(20);

        $admins = Admin::where('status', 'active')->get();
        $serviceTypes = ProcessHistory::distinct()->pluck('process_type');

        return view('admin.pages.orders.index', compact('orders', 'admins', 'serviceTypes'));
    }

    // Single order detail
    public function show($id)
    {
        $order = ProcessHistory::with(['user', 'adminAssigned'])->findOrFail($id);
        $admins = Admin::where('status', 'active')->orderBy('name')->get();

        return view('admin.pages.orders.show', compact('order', 'admins'));
    }

    // Update order status, log it, and email the customer
    public function updateStatus(Request $request, $id)
    {
        $request->validate([
            'status' => ['required', Rule::in(array_keys(ProcessHistory::STATUS_LABELS))],
            'note' => 'nullable|string|max:1000',
        ]);

        $order = ProcessHistory::findOrFail($id);
        $oldStatus = (string) $order->status;
        $newStatus = (string) $request->status;
        $admin = auth()->guard('admin')->user();

        $order->update([
            'status' => $newStatus,
            'status_history' => collect($order->status_history ?? [])->push([
                'from' => $oldStatus,
                'to' => $newStatus,
                'by_admin_id' => $admin->id,
                'by_admin_name' => $admin->name,
                'note' => $request->note ?? '',
                'created_at' => now()->toDateTimeString(),
            ])->all(),
        ]);

        if ($newStatus !== $oldStatus && !$this->emailCustomer($order, $newStatus)) {
            return back()->with('success', 'Status updated, but the customer email could not be sent.');
        }

        return back()->with('success', 'Status updated successfully');
    }

    // Set ETA
    public function setEta(Request $request, $id)
    {
        $request->validate([
            'estimated_completion_date' => 'required|date|after_or_equal:today',
        ], [
            'estimated_completion_date.after_or_equal' => 'The estimated completion date cannot be in the past.',
        ]);

        ProcessHistory::findOrFail($id)->update([
            'estimated_completion_date' => $request->estimated_completion_date
        ]);

        return back()->with('success', 'ETA updated');
    }

    // Add an internal note; notes are kept as a running log, newest last
    public function addNotes(Request $request, $id)
    {
        $request->validate(['internal_admin_notes' => 'required|string|max:2000']);

        $order = ProcessHistory::findOrFail($id);
        $entry = '[' . now()->timezone(config('app.display_timezone'))->format('d M Y, g:i A') . ' — '
            . auth()->guard('admin')->user()->name . '] ' . trim($request->internal_admin_notes);

        $order->update([
            'internal_admin_notes' => trim(($order->internal_admin_notes ? $order->internal_admin_notes . "\n\n" : '') . $entry),
        ]);

        return back()->with('success', 'Notes saved');
    }

    // Assign order to an active admin
    public function assignAdmin(Request $request, $id)
    {
        $request->validate([
            'assigned_admin_id' => ['required', Rule::exists('admins', 'id')->where('status', 'active')],
        ], [
            'assigned_admin_id.exists' => 'Please choose an active administrator.',
        ]);

        ProcessHistory::findOrFail($id)->update([
            'assigned_admin_id' => $request->assigned_admin_id
        ]);

        return back()->with('success', 'Order assigned');
    }

    /**
     * Send the customer the email for their order's new status. Returns false
     * if it could not be sent (the status change itself is kept).
     */
    private function emailCustomer(ProcessHistory $order, string $status): bool
    {
        $mailable = self::STATUS_MAILS[$status] ?? null;
        if (!$mailable || !$order->user_email) {
            return true;
        }

        // Look the recipient up in the table matching who placed the order, so an agent is
        // greeted by their agent name even if a customer account shares the email.
        $recipient = strtolower((string) $order->userType) === 'agent'
            ? (Agent::where('email', $order->user_email)->first() ?? User::where('email', $order->user_email)->first())
            : (User::where('email', $order->user_email)->first() ?? Agent::where('email', $order->user_email)->first());

        try {
            Mail::to($order->user_email)->send(new $mailable($recipient, $order));
        } catch (\Throwable $e) {
            Log::error("Order {$order->id} status email failed: {$e->getMessage()}");

            return false;
        }

        return true;
    }
}
