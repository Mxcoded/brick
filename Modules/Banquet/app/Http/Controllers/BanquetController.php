<?php

namespace Modules\Banquet\Http\Controllers;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Modules\Banquet\Models\BanquetOrder;
use Modules\Banquet\Models\BanquetOrderDay;
use Modules\Banquet\Models\BanquetOrderMenuItem;
use Modules\Banquet\Models\BanquetPayment;
use Modules\Banquet\Models\BanquetSetupStyle;
use Modules\Banquet\Models\BanquetVenue;
use Modules\Banquet\Models\Customer;
use Modules\Banquet\Services\BanquetBeoService;
use Modules\Banquet\Services\BanquetPricingService;
use Modules\Finance\Services\PostingService;
use Modules\Frontdeskcrm\Rules\ValidPhoneNumber;
use Yajra\DataTables\DataTables;

class BanquetController extends Controller
{
    /**
     * Display a listing of the banquet orders.
     */
    public function index()
    {
        $stats = [
            'total_orders' => BanquetOrder::count(),
            'pending_orders' => BanquetOrder::where('status', 'Pending')->count(),
            'total_revenue' => BanquetOrder::sum('total_revenue'),
            'total_paid' => BanquetPayment::sum('amount'),
            'total_balance' => BanquetOrder::sum('total_revenue') - BanquetPayment::sum('amount'),
            'total_customers' => Customer::count(),
            'this_month_events' => BanquetOrder::whereHas('eventDays', function ($q) {
                $q->whereMonth('event_date', now()->month)
                    ->whereYear('event_date', now()->year);
            })->count(),
        ];

        $thisMonthOrders = BanquetOrder::with(['customer', 'eventDays' => function ($q) {
            $q->whereMonth('event_date', now()->month)
                ->whereYear('event_date', now()->year);
        }])
            ->whereHas('eventDays', function ($q) {
                $q->whereMonth('event_date', now()->month)
                    ->whereYear('event_date', now()->year);
            })
            ->orderBy(
                BanquetOrderDay::select('event_date')
                    ->whereColumn('banquet_order_days.banquet_order_id', 'banquet_orders.id')
                    ->orderBy('event_date')
                    ->limit(1)
            )
            ->get();

        $statusBreakdown = [
            'Pending' => BanquetOrder::where('status', 'Pending')->count(),
            'Confirmed' => BanquetOrder::where('status', 'Confirmed')->count(),
            'Completed' => BanquetOrder::where('status', 'Completed')->count(),
            'Cancelled' => BanquetOrder::where('status', 'Cancelled')->count(),
        ];

        $weeklyUpcoming = BanquetOrderDay::with('banquetOrder.customer')
            ->whereBetween('event_date', [now()->startOfDay(), now()->addDays(7)->endOfDay()])
            ->where('event_status', '!=', 'Cancelled')
            ->orderBy('event_date')
            ->take(5)
            ->get();

        $statuses = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

        $calendar = $this->buildCalendarData();

        return view('banquet::index', compact(
            'statuses',
            'stats',
            'statusBreakdown',
            'weeklyUpcoming',
            'thisMonthOrders',
            'calendar'
        ));
    }

    /**
     * Build the monthly event calendar + venue density data for the dashboard.
     */
    private function buildCalendarData(): array
    {
        $month = now();
        if (request()->filled('month')) {
            $parsed = Carbon::createFromFormat('Y-m', request('month'));
            if ($parsed) {
                $month = $parsed;
            }
        }
        $month = $month->copy()->startOfMonth();

        $monthStart = $month->copy()->startOfMonth()->toDateString();
        $monthEnd = $month->copy()->endOfMonth()->toDateString();

        // Calendar grid rows (weeks), Monday-first.
        $calendarWeeks = [];
        $cursor = $month->copy()->startOfWeek(Carbon::MONDAY);
        while ($cursor->lte($month->copy()->endOfMonth())) {
            $week = [];
            for ($i = 0; $i < 7; $i++) {
                $week[] = $cursor->copy();
                $cursor->addDay();
            }
            $calendarWeeks[] = $week;
        }

        $monthEventDays = BanquetOrderDay::with(['banquetOrder.customer', 'venue'])
            ->whereBetween('event_date', [$monthStart, $monthEnd])
            ->where('event_status', '!=', 'Cancelled')
            ->orderBy('event_date')
            ->get();

        $eventsByDate = $monthEventDays->groupBy(fn ($day) => $day->event_date->toDateString());

        $busiest = $eventsByDate
            ->map(fn ($events, $date) => ['date' => $date, 'count' => $events->count()])
            ->sortByDesc('count')
            ->first();

        $venueCounts = BanquetOrderDay::whereBetween('event_date', [$monthStart, $monthEnd])
            ->where('event_status', '!=', 'Cancelled')
            ->whereNotNull('banquet_venue_id')
            ->selectRaw('banquet_venue_id, COUNT(*) as total')
            ->groupBy('banquet_venue_id')
            ->pluck('total', 'banquet_venue_id');

        $venueDensity = BanquetVenue::orderBy('name')
            ->get()
            ->map(fn (BanquetVenue $venue) => [
                'id' => $venue->id,
                'name' => $venue->name,
                'capacity' => $venue->capacity,
                'count' => (int) ($venueCounts[$venue->id] ?? 0),
            ])
            ->sortByDesc('count')
            ->values();

        $topVenue = $venueDensity
            ->where('count', '>', 0)
            ->sortByDesc('count')
            ->first();

        return [
            'month' => $month,
            'prevMonth' => $month->copy()->subMonth(),
            'nextMonth' => $month->copy()->addMonth(),
            'weeks' => $calendarWeeks,
            'eventsByDate' => $eventsByDate,
            'venueDensity' => $venueDensity,
            'densityMax' => $venueDensity->max('count') ?: 1,
            'monthEventTotal' => $monthEventDays->count(),
            'busiest' => $busiest,
            'topVenue' => $topVenue,
        ];
    }

    /**
     * Show the form for creating a new banquet order.
     */
    public function create()
    {
        $customers = Customer::all(['id', 'name', 'email', 'phone', 'organization']);
        $statuses = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

        return view('banquet::create', compact('customers', 'statuses'));
    }

    /**
     * Display the specified banquet order.
     */
    public function show($order_id)
    {
        $order = BanquetOrder::with(['customer', 'eventDays.menuItems', 'eventDays.venue']) // Added venue relationship
            ->where('order_id', $order_id)
            ->firstOrFail();
        $customers = Customer::all(['id', 'name', 'email', 'phone', 'organization']);

        return view('banquet::show', compact('order', 'customers'));
    }

    /**
     * Store a new banquet order (customer details only).
     */
    public function store(Request $request)
    {
        // 1. Validate Input
        $validated = $request->validate([
            'preparation_date' => 'required|date',
            'contact_person_name' => 'required|string|max:255',
            'contact_person_phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
            'contact_person_email' => 'required|email|max:255',
            'organization' => 'nullable|string|max:255',
            'customer_id' => 'nullable',
            'department' => 'nullable|string|max:255',
            'referred_by' => 'nullable|string|max:255',
            'status' => 'required|in:Pending,Confirmed,Cancelled,Completed',
            'contact_person_name_ii' => 'nullable|string|max:255',
            'contact_person_phone_ii' => ['nullable', 'string', 'max:20', new ValidPhoneNumber],
            'contact_person_email_ii' => 'nullable|email|max:255',
            'hall_rental_fees' => 'nullable|numeric|min:0',
            'expenses' => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:2000',
            'service_charge_enabled' => 'nullable|boolean',
            'service_charge_rate' => 'nullable|numeric|min:0|max:100',
            'hall_rental_vat_applicable' => 'nullable|boolean',
        ]);

        try {
            return DB::transaction(function () use ($validated, $request) {
                // 2. Handle Customer Logic
                $customerId = $request->input('customer_id');
                $customer = null;

                if (! empty($customerId)) {
                    $customer = Customer::find($customerId);
                    if ($customer && ! empty($validated['organization'])) {
                        $customer->update(['organization' => $validated['organization']]);
                    }
                }

                if (! $customer) {
                    $customer = Customer::firstOrCreate(
                        ['email' => $validated['contact_person_email']],
                        [
                            'name' => $validated['contact_person_name'],
                            'phone' => $validated['contact_person_phone'],
                            'organization' => $validated['organization'] ?? null,
                        ]
                    );
                }

                // 3. Calculate Financials
                $hallFees = $validated['hall_rental_fees'] ?? 0;
                $expenses = $validated['expenses'] ?? 0;
                $profitMargin = $this->calculateProfitMargin($hallFees, $expenses);

                // 4. Create Order
                $order = BanquetOrder::create([
                    'order_id' => $this->generateOrderId(),
                    'preparation_date' => $validated['preparation_date'],
                    'customer_id' => $customer->id,
                    'status' => $validated['status'],
                    'contact_person_name' => $validated['contact_person_name'],
                    'contact_person_phone' => $validated['contact_person_phone'],
                    'contact_person_email' => $validated['contact_person_email'],
                    'organization' => $validated['organization'],
                    'department' => $validated['department'],
                    'referred_by' => $validated['referred_by'],
                    'contact_person_name_ii' => $validated['contact_person_name_ii'],
                    'contact_person_phone_ii' => $validated['contact_person_phone_ii'],
                    'contact_person_email_ii' => $validated['contact_person_email_ii'],
                    'hall_rental_fees' => $hallFees,
                    'total_revenue' => $hallFees,
                    'expenses' => $expenses,
                    'profit_margin' => $profitMargin,
                    'discount_amount' => $validated['discount_amount'] ?? 0,
                    'discount_reason' => $validated['discount_reason'] ?? null,
                    'service_charge_enabled' => $request->boolean('service_charge_enabled'),
                    'service_charge_rate' => $validated['service_charge_rate'] ?? setting('service_charge_rate', 10),
                    'hall_rental_vat_applicable' => $request->boolean('hall_rental_vat_applicable', true),
                ]);

                app(BanquetPricingService::class)->apply($order, [], $request->user());

                return redirect()->route('banquet.orders.add-day', $order->order_id)
                    ->with('success', 'Order created successfully! Please add event days.');
            });
        } catch (\Exception $e) {
            Log::error('Order creation failed: '.$e->getMessage());

            return back()->withInput()->with('error', 'Failed to create order: '.$e->getMessage());
        }
    }

    /**
     * Show the form for editing an existing banquet order.
     */
    public function edit($order_id)
    {
        $order = BanquetOrder::with(['customer', 'eventDays'])->where('order_id', $order_id)->firstOrFail();
        $customers = Customer::all(['id', 'name', 'email', 'phone', 'organization']);
        $statuses = ['Pending', 'Confirmed', 'Cancelled', 'Completed'];

        return view('banquet::edit', compact('order', 'customers', 'statuses'));
    }

    /**
     * Update an existing banquet order.
     */
    public function update(Request $request, $order_id)
    {
        $request->validate([
            'preparation_date' => 'required|date',
            'contact_person_name' => 'required|string|max:255',
            'contact_person_phone' => ['required', 'string', 'max:20', new ValidPhoneNumber],
            'contact_person_email' => 'required|email|max:255',
            'department' => 'nullable|string|max:255',
            'referred_by' => 'nullable|string|max:255',
            'contact_person_name_ii' => 'nullable|string|max:255',
            'contact_person_phone_ii' => ['nullable', 'string', 'max:20', new ValidPhoneNumber],
            'contact_person_email_ii' => 'nullable|email|max:255',
            'expenses' => 'nullable|numeric|min:0',
            'status' => 'required|in:Pending,Confirmed,Cancelled,Completed',
            'organization' => 'nullable|string|max:255',
            'hall_rental_fees' => 'nullable|numeric|min:0',
            'customer_id' => 'nullable|exists:customers,id', // Added validation for switching customer
            'discount_amount' => 'nullable|numeric|min:0',
            'discount_reason' => 'nullable|string|max:2000',
            'service_charge_enabled' => 'nullable|boolean',
            'service_charge_rate' => 'nullable|numeric|min:0|max:100',
            'hall_rental_vat_applicable' => 'nullable|boolean',
        ]);

        try {
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();

            return DB::transaction(function () use ($request, $order) {
                // 1. Handle Customer Logic (Switch vs Update vs Create)
                if ($request->filled('customer_id')) {
                    // Case A: Switching to a different existing customer
                    if ($order->customer_id != $request->customer_id) {
                        $order->customer_id = $request->customer_id;
                        // We do NOT update the *linked* customer's details here to preserve their record
                        // We only update the Order's contact snapshot below
                    } else {
                        // Case B: Updating the currently linked customer's master record
                        $order->customer->update([
                            'name' => $request->contact_person_name,
                            'phone' => $request->contact_person_phone,
                            'email' => $request->contact_person_email,
                            'organization' => $request->input('organization'),
                        ]);
                    }
                } else {
                    // Case C: "New Customer" selected (customer_id is empty)
                    // Check if we should create a new one or if one exists by email
                    $customer = Customer::firstOrCreate(
                        ['email' => $request->contact_person_email],
                        [
                            'name' => $request->contact_person_name,
                            'phone' => $request->contact_person_phone,
                            'organization' => $request->input('organization'),
                        ]
                    );
                    $order->customer_id = $customer->id;
                }

                // 2. Calculate Financials
                $menuRevenue = $order->eventDays->flatMap->menuItems->sum('total_price') ?? 0;
                $hallFees = $request->hall_rental_fees ?? 0;
                $totalRevenue = $menuRevenue + $hallFees;
                $expenses = $request->expenses ?? 0;
                $profitMargin = $this->calculateProfitMargin($totalRevenue, $expenses);

                // 3. Update Order Details
                $order->update([
                    'preparation_date' => $request->preparation_date,
                    'customer_id' => $order->customer_id, // Ensure link is saved
                    'contact_person_name' => $request->contact_person_name,
                    'contact_person_phone' => $request->contact_person_phone,
                    'contact_person_email' => $request->contact_person_email,
                    'department' => $request->department,
                    'referred_by' => $request->referred_by,
                    'contact_person_name_ii' => $request->contact_person_name_ii,
                    'contact_person_phone_ii' => $request->contact_person_phone_ii,
                    'contact_person_email_ii' => $request->contact_person_email_ii,
                    'expenses' => $expenses,
                    'hall_rental_fees' => $hallFees,
                    'status' => $request->status,
                    'total_revenue' => $totalRevenue,
                    'profit_margin' => $profitMargin,
                    'discount_amount' => $request->discount_amount ?? 0,
                    'discount_reason' => $request->discount_reason,
                    'service_charge_enabled' => $request->boolean('service_charge_enabled'),
                    'service_charge_rate' => $request->service_charge_rate ?? setting('service_charge_rate', 10),
                    'hall_rental_vat_applicable' => $request->boolean('hall_rental_vat_applicable', true),
                ]);

                if ($order->pricing_version === BanquetPricingService::VERSION) {
                    app(BanquetPricingService::class)->apply($order->fresh(), [], $request->user());
                }

                return redirect()->route('banquet.orders.show', $order->order_id)
                    ->with('success', 'Order details updated successfully.');
            });
        } catch (\Exception $e) {
            Log::error('Order update failed: '.$e->getMessage());

            return back()->withInput()->with('error', 'Failed to update order: '.$e->getMessage());
        }
    }

    /**
     * Delete banquet Order
     */
    public function destroy($order_id)
    {
        try {
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();

            DB::transaction(function () use ($order) {
                $order->eventDays->each(function ($day) {
                    $day->menuItems()->delete();
                    $day->delete();
                });
                $order->delete();
            });

            if (request()->wantsJson()) {
                return response()->json(['success' => true, 'message' => 'Order deleted successfully.']);
            }

            return redirect()->route('banquet.orders.index')
                ->with('success', 'Order deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Delete failed: '.$e->getMessage());

            if (request()->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Server Error: '.$e->getMessage()], 500);
            }

            return back()->with('error', 'Failed to delete order: '.$e->getMessage());
        }
    }

    /**
     * Show the form to add an event day to an existing order.
     */
    public function addDayForm($order_id)
    {
        $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
        $eventStatuses = ['Pending', 'Confirmed', 'Cancelled'];
        $eventTypes = ['Wedding', 'Conference', 'Meeting', 'Banquet', 'Other'];

        // REFACTORED: Fetch from Database instead of hardcoded arrays
        $venues = BanquetVenue::where('is_active', true)->get();
        $setupStyles = BanquetSetupStyle::all();

        return view('banquet::add-day', compact('order', 'eventStatuses', 'eventTypes', 'setupStyles', 'venues'));
    }

    /**
     * Store a new event day with fixed Time Validation.
     */
    public function storeDay(Request $request, $order_id)
    {
        // Log incoming request for debugging
        Log::info('storeDay called', [
            'order_id' => $order_id,
            'request_data' => $request->all(),
        ]);

        $validated = $request->validate([
            'event_date' => 'required|date',
            'guest_count' => 'required|integer|min:1',
            'event_status' => 'required|in:Pending,Confirmed,Cancelled',
            'event_type' => 'required|string',
            'banquet_venue_id' => 'required|exists:banquet_venues,id',
            'banquet_setup_style_id' => 'required|exists:banquet_setup_styles,id',
            'start_time' => 'required',
            'end_time' => 'required',
            'event_description' => 'nullable|string',
        ]);

        // Parse time - handle various formats
        $startTime = date('H:i', strtotime($request->start_time));
        $endTime = date('H:i', strtotime($request->end_time));

        // Validate time parsing
        if ($startTime === false || $endTime === false) {
            Log::error('Time parsing failed', [
                'start_time_input' => $request->start_time,
                'end_time_input' => $request->end_time,
            ]);

            return back()->withInput()->with('error', 'Invalid time format. Please use HH:MM format.');
        }

        // Perform Conflict Check using ID
        $conflict = $this->checkAvailability(
            $request->event_date,
            $request->banquet_venue_id,
            $startTime,
            $endTime
        );

        if ($conflict) {
            return back()->withInput()->with('error', "Venue Conflict! Order #{$conflict->banquetOrder->order_id} has this venue booked from {$conflict->start_time} to {$conflict->end_time}.");
        }

        try {
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();

            // Retrieve Objects to populate legacy string columns
            $venue = BanquetVenue::find($request->banquet_venue_id);
            $style = BanquetSetupStyle::find($request->banquet_setup_style_id);

            if (! $venue || ! $style) {
                Log::error('Venue or Style not found', [
                    'venue_id' => $request->banquet_venue_id,
                    'style_id' => $request->banquet_setup_style_id,
                ]);

                return back()->withInput()->with('error', 'Invalid venue or setup style selected.');
            }

            $dayData = [
                'event_date' => $request->event_date,
                'event_description' => $request->event_description,
                'guest_count' => $request->guest_count,
                'event_status' => $request->event_status,
                'event_type' => $request->event_type,
                'banquet_venue_id' => $venue->id,
                'banquet_setup_style_id' => $style->id,
                'room' => $venue->name,
                'setup_style' => $style->name,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_minutes' => $this->calculateDuration($startTime, $endTime),
            ];

            Log::info('Creating event day', ['data' => $dayData]);

            $day = $order->eventDays()->create($dayData);

            Log::info('Event day created successfully', ['day_id' => $day->id]);

            return redirect()->route('banquet.orders.add-menu-item', [$order->order_id, $day->id])
                ->with('success', 'Event day added successfully.');
        } catch (\Exception $e) {
            Log::error('Add Day failed', [
                'order_id' => $order_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return back()->withInput()->with('error', 'Failed to add day: '.$e->getMessage());
        }
    }

    /**
     * Show the form for editing an existing event day.
     */
    public function editDay($order_id, $day_id)
    {
        $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
        $day = BanquetOrderDay::findOrFail($day_id);
        $eventStatuses = ['Pending', 'Confirmed', 'Cancelled'];
        $eventTypes = ['Wedding', 'Conference', 'Meeting', 'Banquet', 'Other'];

        // REFACTORED: Fetch from Database
        $venues = BanquetVenue::where('is_active', true)->get();
        $setupStyles = BanquetSetupStyle::all();

        return view('banquet::edit-day', compact('order', 'day', 'eventStatuses', 'eventTypes', 'setupStyles', 'venues'));
    }

    /**
     * Update an existing event day with Conflict Checking.
     */
    public function updateDay(Request $request, $order_id, $day_id)
    {
        $request->validate([
            'event_date' => 'required|date',
            'guest_count' => 'required|integer|min:1',
            'event_status' => 'required|in:Pending,Confirmed,Cancelled',
            'event_type' => 'required|string',
            'banquet_venue_id' => 'required|exists:banquet_venues,id',
            'banquet_setup_style_id' => 'required|exists:banquet_setup_styles,id',
            'start_time' => 'required',
            'end_time' => 'required',
            'event_description' => 'nullable|string',
        ]);

        $startTime = date('H:i', strtotime($request->start_time));
        $endTime = date('H:i', strtotime($request->end_time));

        // Perform Conflict Check, excluding the current day being edited
        $conflict = $this->checkAvailability(
            $request->event_date,
            $request->banquet_venue_id,
            $startTime,
            $endTime,
            $day_id // Exclude current day from conflict check
        );

        if ($conflict) {
            return back()->withInput()->with('error', "Venue Conflict! Order #{$conflict->banquetOrder->order_id} has this venue booked from {$conflict->start_time} to {$conflict->end_time}.");
        }

        try {
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
            $day = BanquetOrderDay::findOrFail($day_id);

            // Retrieve Objects to populate legacy string columns
            $venue = BanquetVenue::find($request->banquet_venue_id);
            $style = BanquetSetupStyle::find($request->banquet_setup_style_id);

            if (! $venue || ! $style) {
                return back()->withInput()->with('error', 'Invalid venue or setup style selected.');
            }

            // Update the existing day instead of creating a new one
            $day->update([
                'event_date' => $request->event_date,
                'event_description' => $request->event_description,
                'guest_count' => $request->guest_count,
                'event_status' => $request->event_status,
                'event_type' => $request->event_type,
                'banquet_venue_id' => $venue->id,
                'banquet_setup_style_id' => $style->id,
                'room' => $venue->name,
                'setup_style' => $style->name,
                'start_time' => $startTime,
                'end_time' => $endTime,
                'duration_minutes' => $this->calculateDuration($startTime, $endTime),
            ]);

            return redirect()->route('banquet.orders.show', $order->order_id)
                ->with('success', 'Event day updated successfully.');
        } catch (\Exception $e) {
            Log::error('Update Day failed: '.$e->getMessage());

            return back()->withInput()->with('error', 'Failed to update day: '.$e->getMessage());
        }
    }

    /**
     * Delete an event day and its menu items.
     */
    public function destroyDay($order_id, $day_id)
    {
        try {
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
            $day = BanquetOrderDay::findOrFail($day_id);

            // Calculate revenue to subtract from order total
            $dayMenuTotal = $day->menuItems->sum('total_price') ?? 0;

            DB::transaction(function () use ($day, $order, $dayMenuTotal) {
                // Delete all menu items for this day
                $day->menuItems()->delete();

                // Delete the day
                $day->delete();

                // Update order financials
                if ($order->pricing_version === BanquetPricingService::VERSION) {
                    app(BanquetPricingService::class)->apply($order->fresh(), [], auth()->user());
                } else {
                    $newTotalRevenue = $order->total_revenue - $dayMenuTotal;
                    $profitMargin = $this->calculateProfitMargin($newTotalRevenue, $order->expenses);

                    $order->update([
                        'total_revenue' => $newTotalRevenue,
                        'profit_margin' => $profitMargin,
                    ]);
                }
            });

            return redirect()->route('banquet.orders.show', $order_id)
                ->with('success', 'Event day deleted successfully.');
        } catch (\Exception $e) {
            Log::error('Delete Day failed: '.$e->getMessage());

            return back()->with('error', 'Failed to delete event day: '.$e->getMessage());
        }
    }

    /**
     * Update the status of an event day quickly.
     */
    public function updateDayStatus(Request $request, $order_id, $day_id)
    {
        $request->validate([
            'event_status' => 'required|in:Pending,Confirmed,Cancelled',
        ]);

        try {
            $day = BanquetOrderDay::findOrFail($day_id);
            $day->update([
                'event_status' => $request->event_status,
            ]);

            return back()->with('success', 'Event day status updated successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to update event day status: '.$e->getMessage());
        }
    }

    /**
     * Show the form to add a menu item to an existing event day.
     */
    public function addMenuItemForm($order_id, $day_id)
    {
        $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
        $day = BanquetOrderDay::findOrFail($day_id);
        $mealTypes = ['Breakfast', 'Lunch', 'Dinner', 'Snacks'];

        return view('banquet::add-menu-item', compact('order', 'day', 'mealTypes'));
    }

    /**
     * Store a new menu item for an existing event day.
     */
    public function storeMenuItem(Request $request, $order_id, $day_id)
    {
        $request->validate([
            'meal_type' => 'required|string|max:255',
            'menu_items' => 'required|array|min:1',
            'menu_items.*' => 'string|max:255',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'dietary_restrictions' => 'nullable|array',
            'dietary_restrictions.*' => 'string|max:255',
            'vat_applicable' => 'nullable|boolean',
        ]);

        try {
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
            $day = BanquetOrderDay::findOrFail($day_id);

            $totalPrice = $request->quantity * $request->unit_price;
            $day->menuItems()->create([
                'meal_type' => $request->meal_type,
                'menu_items' => $request->menu_items,
                'quantity' => $request->quantity,
                'unit_price' => $request->unit_price,
                'total_price' => $totalPrice,
                'dietary_restrictions' => $request->dietary_restrictions ?? [],
                'vat_applicable' => $request->boolean('vat_applicable', true),
            ]);

            if ($order->pricing_version === BanquetPricingService::VERSION) {
                app(BanquetPricingService::class)->apply($order->fresh(), [], auth()->user());
            } else {
                $totalRevenue = ($order->total_revenue ?? 0) + $totalPrice;
                $profitMargin = $this->calculateProfitMargin($totalRevenue, $order->expenses);

                $order->total_revenue = $totalRevenue;
                $order->profit_margin = $profitMargin;
                $order->save();
            }

            return redirect()->route('banquet.orders.add-menu-item', [$order->order_id, $day->id])
                ->with('success', 'Menu item added! Add another or go back to Event List.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to add menu item: '.$e->getMessage());
        }
    }

    /**
     * Show the form for editing an existing menu item.
     */
    public function editMenuItem($order_id, $day_id, $menu_item_id)
    {
        $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
        $day = BanquetOrderDay::findOrFail($day_id);
        $menuItem = BanquetOrderMenuItem::findOrFail($menu_item_id);
        $mealTypes = ['Breakfast', 'Lunch', 'Dinner', 'Snack'];

        return view('banquet::edit-menu-item', compact('order', 'day', 'menuItem', 'mealTypes'));
    }

    /**
     * Update an existing menu item.
     */
    public function updateMenuItem(Request $request, $order_id, $day_id, $menu_item_id)
    {
        $request->validate([
            'meal_type' => 'required|string|max:255',
            'menu_items' => 'required|array|min:1',
            'menu_items.*' => 'string|max:255',
            'quantity' => 'required|integer|min:1',
            'unit_price' => 'required|numeric|min:0',
            'dietary_restrictions' => 'nullable|array',
            'dietary_restrictions.*' => 'string|max:255',
            'vat_applicable' => 'nullable|boolean',
        ]);

        try {
            $menuItem = BanquetOrderMenuItem::findOrFail($menu_item_id);
            $oldTotalPrice = $menuItem->total_price;
            $newTotalPrice = $request->quantity * $request->unit_price;

            $menuItem->update([
                'meal_type' => $request->meal_type,
                'menu_items' => $request->menu_items,
                'quantity' => $request->quantity,
                'unit_price' => $request->unit_price,
                'total_price' => $newTotalPrice,
                'dietary_restrictions' => $request->dietary_restrictions ?? [],
                'vat_applicable' => $request->boolean('vat_applicable', true),
            ]);

            // Adjust order's total_revenue and profit_margin
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
            if ($order->pricing_version === BanquetPricingService::VERSION) {
                app(BanquetPricingService::class)->apply($order->fresh(), [], auth()->user());
            } else {
                $totalRevenue = ($order->total_revenue - $oldTotalPrice) + $newTotalPrice;
                $profitMargin = $this->calculateProfitMargin($totalRevenue, $order->expenses);

                $order->total_revenue = $totalRevenue;
                $order->profit_margin = $profitMargin;
                $order->save();
            }

            return redirect()->route('banquet.orders.show', $order_id)
                ->with('success', 'Menu item updated successfully.');
        } catch (\Exception $e) {
            return back()->withInput()->with('error', 'Failed to update menu item: '.$e->getMessage());
        }
    }

    /**
     * Delete a menu item and adjust order financials.
     */
    public function deleteMenuItem($order_id, $day_id, $menu_item_id)
    {
        $menuItem = BanquetOrderMenuItem::findOrFail($menu_item_id);
        $totalPrice = $menuItem->total_price;
        $menuItem->delete();

        $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
        if ($order->pricing_version === BanquetPricingService::VERSION) {
            app(BanquetPricingService::class)->apply($order->fresh(), [], auth()->user());
        } else {
            $totalRevenue = $order->total_revenue - $totalPrice;
            $profitMargin = $this->calculateProfitMargin($totalRevenue, $order->expenses);

            $order->total_revenue = $totalRevenue;
            $order->profit_margin = $profitMargin;
            $order->save();
        }

        return redirect()->route('banquet.orders.show', $order_id)
            ->with('success', 'Menu item deleted.');
    }

    /**
     * Search customers based on query string.
     */
    public function searchCustomers(Request $request)
    {
        $query = $request->input('query');
        $customers = Customer::where('name', 'like', "%$query%")
            ->orWhere('email', 'like', "%$query%")
            ->orWhere('phone', 'like', "%$query%")
            ->get(['id', 'name', 'email', 'phone', 'organization']);

        return response()->json($customers);
    }

    /**
     * Generate pdf function sheet.
     */
    public function generatePdf($order_id)
    {
        $order = BanquetOrder::with(['customer', 'eventDays.menuItems', 'eventDays.venue', 'eventDays.style', 'payments'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $revision = app(BanquetBeoService::class)
            ->generate($order, [], auth()->user());

        return Storage::disk('local')
            ->download($revision->pdf_path, 'BEO-'.$order->order_id.'-rev-'.$revision->revision_no.'.pdf');
    }

    /**
     * Display the form for selecting the report date range.
     */
    public function eventReportForm()
    {
        return view('banquet::reports.event-report-form');
    }

    /**
     * Generate the HTML View Report
     */
    public function generateEventReport(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $data = $this->getReportData($request->start_date, $request->end_date);

        return view('banquet::reports.event-report', [
            'reportData' => $data['reportData'],
            'startDate' => $data['startDate'],
            'endDate' => $data['endDate'],
            'summary' => $data['summary'],
            'totalRevenue' => $data['totals']['revenue'],
            'totalExpenses' => $data['totals']['expenses'],
            'totalProfit' => $data['totals']['profit'],
        ]);
    }

    /**
     * Export Report to Excel (CSV)
     */
    public function exportEventReport(Request $request)
    {
        $request->validate([
            'start_date' => 'required|date',
            'end_date' => 'required|date|after_or_equal:start_date',
        ]);

        $data = $this->getReportData($request->start_date, $request->end_date);
        $filename = 'banquet-report-'.now()->format('Y-m-d-His').'.csv';

        $headers = [
            'Content-type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=$filename",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");

            fputcsv($file, [
                'Order ID',
                'Organization/Client',
                'Dates',
                'Location',
                'Guests',
                'Hall Fee',
                'F&B Revenue',
                'Total Revenue',
                'Expenses',
                'Profit',
                'Status',
            ]);

            foreach ($data['reportData'] as $row) {
                fputcsv($file, [
                    $row['order_id'],
                    $row['organization'],
                    $row['event_date_range'],
                    $row['location'],
                    $row['guest_count'],
                    $row['hall_rental_fees'],
                    $row['food_beverage_total'],
                    $row['total_revenue'],
                    $row['expenses'],
                    $row['profit'],
                    $row['status'],
                ]);
            }
            fputcsv($file, []);
            fputcsv($file, ['SUMMARY']);
            fputcsv($file, ['Total Events', $data['summary']['total_events']]);
            fputcsv($file, ['Total Revenue', $data['totals']['revenue']]);
            fputcsv($file, ['Total Profit', $data['totals']['profit']]);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Store a new payment for an order.
     */
    public function storePayment(Request $request, $order_id)
    {
        $request->validate([
            'amount' => 'required|numeric|min:1',
            'payment_date' => 'required|date',
            'payment_method' => 'required|string',
            'reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string',
        ]);

        try {
            $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();

            // Prevent overpayment (optional validation)
            if ($request->amount > $order->balance_due) {
                return back()->with('error', 'Payment amount (₦'.number_format($request->amount).') exceeds the balance due (₦'.number_format($order->balance_due).').');
            }

            $payment = $order->payments()->create($request->all());

            try {
                app(PostingService::class)
                    ->recordSale('banquet', (float) $payment->amount, $payment->payment_method, 'banquet_payment', $payment->id);
            } catch (\Throwable $e) {
                report($e);
            }

            return back()->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to record payment: '.$e->getMessage());
        }
    }

    /**
     * Delete a payment record.
     */
    public function destroyPayment($order_id, $payment_id)
    {
        try {
            $payment = BanquetPayment::findOrFail($payment_id);
            $payment->delete();

            return back()->with('success', 'Payment record deleted.');
        } catch (\Exception $e) {
            return back()->with('error', 'Failed to delete payment.');
        }
    }

    /**
     * Generate Invoice PDF.
     */
    public function generateInvoice($order_id)
    {
        $order = BanquetOrder::with(['customer', 'eventDays.menuItems', 'payments'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $pdf = Pdf::loadView('banquet::pdf.invoice', compact('order'));
        $pdf->setOptions(['defaultFont' => 'Proxima Nova']);

        return $pdf->stream('Invoice-'.$order->order_id.'.pdf');
    }

    public function generateQuotation($order_id)
    {
        $order = BanquetOrder::with(['customer', 'eventDays.menuItems', 'eventDays.venue'])
            ->where('order_id', $order_id)
            ->firstOrFail();

        $pdf = Pdf::loadView('banquet::pdf.quotation', compact('order'))->setPaper('a4');

        return $pdf->stream('Quotation-'.$order->order_id.'.pdf');
    }

    public function recalculatePricing(Request $request, $order_id)
    {
        $order = BanquetOrder::where('order_id', $order_id)->firstOrFail();
        $validated = $request->validate([
            'reason' => 'required|string|max:2000',
        ]);

        app(BanquetPricingService::class)->apply($order, [], $request->user(), true, $validated['reason']);

        return back()->with('success', 'Banquet pricing recalculated and the change was audited.');
    }

    /**
     * Display datatable for index.
     */
    public function datatable(Request $request)
    {
        $orders = BanquetOrder::with(['customer', 'eventDays.menuItems'])
            ->select('banquet_orders.*')
            ->leftJoin('customers', 'banquet_orders.customer_id', '=', 'customers.id');

        return DataTables::of($orders)
            ->filter(function ($query) use ($request) {
                // Global search
                if ($search = $request->input('search.value')) {
                    $query->where(function ($q) use ($search) {
                        $q->where('banquet_orders.order_id', 'like', "%{$search}%")
                            ->orWhere('banquet_orders.contact_person_name', 'like', "%{$search}%")
                            ->orWhere('banquet_orders.contact_person_phone', 'like', "%{$search}%")
                            ->orWhere('customers.name', 'like', "%{$search}%")
                            ->orWhere('customers.phone', 'like', "%{$search}%")
                            ->orWhere('customers.organization', 'like', "%{$search}%");
                    });
                }

                // Status filter (column 7)
                $statusSearch = $request->input('columns.7.search.value');
                if (! empty($statusSearch)) {
                    $query->where('banquet_orders.status', $statusSearch);
                }
            })
            ->order(function ($query) {
                $query->orderBy('banquet_orders.created_at', 'desc');
            })
            ->addColumn('customer', function ($order) {
                return [
                    'name' => $order->customer->name ?? $order->contact_person_name ?? 'N/A',
                    'contact_person_name' => $order->contact_person_name,
                ];
            })
            ->addColumn('organization', function ($order) {
                return $order->customer->organization ?? 'Private';
            })
            ->addColumn('event_dates', function ($order) {
                if ($order->eventDays->isEmpty()) {
                    return '<span class="text-muted fst-italic">Not Scheduled</span>';
                }

                $dates = $order->eventDays->sortBy('event_date');
                $start = $dates->first()->event_date->format('M d');
                $end = $dates->last()->event_date->format('M d, Y');

                if ($dates->first()->event_date->isSameDay($dates->last()->event_date)) {
                    return '<span class="fw-bold text-dark">'.$dates->first()->event_date->format('M d, Y').'</span>';
                }

                return '<span class="fw-bold text-dark">'.$start.' - '.$end.'</span>';
            })
            ->addColumn('total_guests', function ($order) {
                return number_format($order->eventDays->sum('guest_count'));
            })
            ->addColumn('total_revenue', function ($order) {
                return '₦'.number_format($order->total_revenue, 2);
            })
            ->addColumn('profit_margin', function ($order) {
                if ($order->profit_margin === null) {
                    return '<span class="text-muted">-</span>';
                }

                $color = $order->profit_margin > 20 ? 'success' : ($order->profit_margin > 0 ? 'warning' : 'danger');

                return '<span class="text-'.$color.' fw-bold">'.number_format($order->profit_margin, 1).'%</span>';
            })
            ->addColumn('actions', function ($order) {
                return view('banquet::partials.actions', compact('order'))->render();
            })
            ->rawColumns(['event_dates', 'profit_margin', 'actions'])
            ->make(true);
    }

    // ... Helper functions (generateOrderId, calculateDuration, calculateProfitMargin) remain the same

    /**
     * Check availability with Robust ID-based logic
     */
    private function checkAvailability($date, $venueId, $startTime, $endTime, $ignoreDayId = null)
    {
        // 1. Get the conflicting IDs (Self + Parents + Children)
        // Example: If checking 'Adamawa + Kano', this returns IDs for 'Adamawa + Kano', 'Adamawa', 'Kano'
        $venue = BanquetVenue::findOrFail($venueId);
        $conflictingIds = $venue->getConflictingVenueIds();

        // 2. Query for conflicts
        $query = BanquetOrderDay::with('banquetOrder')
            ->where('event_date', $date)
            ->whereIn('banquet_venue_id', $conflictingIds) // Check against ALL related venues
            ->where('event_status', '!=', 'Cancelled')
            ->where(function ($q) use ($startTime, $endTime) {
                // Time Overlap Logic
                $q->where('start_time', '<', $endTime)
                    ->where('end_time', '>', $startTime);
            });

        if ($ignoreDayId) {
            $query->where('id', '!=', $ignoreDayId);
        }

        return $query->first();
    }

    /**
     * Generate a unique order ID with a dash instead of a slash.
     */
    private function generateOrderId()
    {
        $latestOrder = BanquetOrder::latest('id')->first();
        $nextId = $latestOrder ? $latestOrder->id + 1 : 1;

        return sprintf('%04d-%d', $nextId, now()->year);
    }

    /**
     * Calculate duration in minutes between start and end times.
     */
    private function calculateDuration($startTime, $endTime)
    {
        if (! $startTime || ! $endTime) {
            return null;
        }
        $start = \DateTime::createFromFormat('H:i', $startTime);
        $end = \DateTime::createFromFormat('H:i', $endTime);

        return $end->diff($start)->i + ($end->diff($start)->h * 60);
    }

    /**
     * Helper Functions to Calculate Profit margin
     */
    private function calculateProfitMargin($totalRevenue, $expenses)
    {
        if ($totalRevenue <= 0) {
            return null;
        }
        $profit = $totalRevenue - ($expenses ?? 0);

        return ($profit / $totalRevenue) * 100;
    }

    /**
     * Shared logic to fetch and process report data
     */
    private function getReportData($startDate, $endDate)
    {
        // $orders = BanquetOrder::with(['customer', 'eventDays.menuItems'])
        //     ->whereIn('status', ['Completed', 'Cancelled', 'Confirmed'])
        //     ->whereBetween('preparation_date', [$startDate, $endDate])
        //     ->get();
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $orders = BanquetOrder::with(['customer', 'eventDays.menuItems'])
            ->whereIn('status', ['Completed', 'Cancelled', 'Confirmed'])
            ->whereHas('eventDays', function ($query) use ($start, $end) {
                $query->whereBetween('event_date', [$start, $end]);
            })
            ->get();

        $reportData = [];
        $statusCounts = ['Confirmed' => 0, 'Cancelled' => 0, 'Completed' => 0, 'Pending' => 0];
        $locationCounts = [];

        $totals = ['revenue' => 0, 'expenses' => 0, 'profit' => 0];

        foreach ($orders as $order) {
            if ($order->eventDays->isEmpty()) {
                $locationString = 'N/A';
                $guestCount = 0;
                $hallRentalFee = 0;
                $foodBeverageTotal = 0;
                $eventDateRange = $order->preparation_date->format('M d, Y');
            } else {
                $dates = $order->eventDays->sortBy('event_date');
                $eventDateRange = $dates->first()->event_date->format('M d').' - '.$dates->last()->event_date->format('M d, Y');

                $locationString = $order->eventDays->pluck('room')->unique()->implode(', ');
                $order->eventDays->pluck('room')->each(function ($room) use (&$locationCounts) {
                    $locationCounts[$room] = ($locationCounts[$room] ?? 0) + 1;
                });

                $guestCount = $order->eventDays->sum('guest_count');
                $hallRentalFee = $order->hall_rental_fees;
                $foodBeverageTotal = $order->eventDays->flatMap->menuItems->sum('total_price') ?? 0;
            }

            $orderTotal = $hallRentalFee + $foodBeverageTotal;
            $orderExpenses = $order->expenses;
            $orderProfit = $orderTotal - $orderExpenses;

            $totals['revenue'] += $orderTotal;
            $totals['expenses'] += $orderExpenses;
            $totals['profit'] += $orderProfit;

            if (isset($statusCounts[$order->status])) {
                $statusCounts[$order->status]++;
            }

            $reportData[] = [
                'order_id' => $order->order_id,
                'organization' => $order->customer->organization ?? $order->contact_person_name,
                'guest_count' => $guestCount,
                'event_date_range' => $eventDateRange,
                'location' => $locationString,
                'hall_rental_fees' => $hallRentalFee,
                'food_beverage_total' => $foodBeverageTotal,
                'total_revenue' => $orderTotal,
                'expenses' => $orderExpenses,
                'profit' => $orderProfit,
                'status' => $order->status,
            ];
        }

        $mostUsedLocation = ! empty($locationCounts) ? array_search(max($locationCounts), $locationCounts) : 'N/A';

        $summary = [
            'total_events' => $orders->count(),
            'confirmed' => $statusCounts['Confirmed'] + $statusCounts['Completed'],
            'cancelled' => $statusCounts['Cancelled'],
            'most_used_location' => $mostUsedLocation,
        ];

        return compact('reportData', 'summary', 'totals', 'startDate', 'endDate');
    }
}
