<div class="w-full">
    <div class="relative mb-6 w-full">
        <flux:heading size="xl" level="1" class="text-gray-900 ">{{ __('Contacts') }}</flux:heading>
        <flux:subheading size="lg" class="mb-6 text-gray-600 ">{{ __('Manage all your contacts') }}</flux:subheading>

        @if (auth()->user()->hasRole('Editor') && !auth()->user()->hasRole('Admin'))
            <div class="mb-4 p-3 rounded bg-blue-100 text-blue-800 text-sm">
                {{ __('You are viewing only requests assigned to you.') }}
            </div>
        @endif

        <flux:separator variant="subtle" />
    </div>

    <!-- Search + Create -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between mb-4 gap-2">
        <div class="w-full sm:w-1/3">
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Search contacts..."
                data-flux-control
                class="px-4 py-2 border border-gray-300 rounded-xl w-full focus:border-transparent focus:ring-2 focus:ring-accent transition" />
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <!-- Always Visible Buttons -->
            @can('create contact')
                <a href="{{ route('contacts.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-green-500 text-white text-sm font-medium rounded hover:bg-green-600 shadow">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6" />
                    </svg>
                    Create
                </a>
            @endcan

            @if (auth()->user()->hasRole('Admin'))
                <label class="inline-flex items-center gap-2 px-4 py-2 bg-indigo-500 text-white text-sm font-medium rounded hover:bg-indigo-600 shadow cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12" />
                    </svg>
                    Upload
                    <input type="file" wire:model="importFile" hidden>
                </label>

                <button wire:click="import"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-green-600 text-white text-sm font-medium rounded hover:bg-green-700 shadow">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" />
                    </svg>
                    Import
                </button>
            @endif

            <!-- Bulk Action Buttons - Only shown when items are selected -->
            @if (auth()->user()->hasRole('Admin') && count($selected) > 0)
                <button wire:click="bulkDelete" onclick="confirm('Are you sure you want to delete these contacts?') || event.stopImmediatePropagation()"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-red-500 text-white text-sm font-medium rounded hover:bg-red-600 shadow">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                    </svg>
                    Delete ({{ count($selected) }})
                </button>

                <button wire:click="$set('showAssignModal', true)"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-blue-500 text-white text-sm font-medium rounded hover:bg-blue-600 shadow">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                    </svg>
                    Assign ({{ count($selected) }})
                </button>

                <button wire:click="exportSelected"
                    class="inline-flex items-center gap-2 px-4 py-2 bg-gray-500 text-white text-sm font-medium rounded hover:bg-gray-600 shadow">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Export ({{ count($selected) }})
                </button>
            @endif
        </div>
    </div>
    <div class="flex justify-end">
        @error('importFile')
            <span class="text-red-500 text-xs">{{ $message }}</span>
        @enderror

    </div>

    <!-- Success Message -->
    @if (session()->has('success'))
        <div class="mb-4 p-3 rounded bg-green-100 text-green-800 text-sm">
            {{ session('success') }}
        </div>
    @endif

    <!-- Contacts Table -->
    <div class="overflow-x-auto">
        <table class="min-w-full divide-y divide-gray-200">
            <thead class="bg-gray-50">
                <tr>
                    <th class="px-6 py-3">
                        <!-- Per-page Select All -->
                        <input type="checkbox" wire:click="toggleSelectAll" @checked($isAllSelectedOnPage)>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                        <button wire:click="sortBy('name')" class="flex items-center gap-2 cursor-pointer">
                            <span>Name</span>
                            @if($sortColumn === 'name')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                        <button wire:click="sortBy('email')" class="flex items-center gap-2 cursor-pointer">
                            <span>Email</span>
                            @if($sortColumn === 'email')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                        <button wire:click="sortBy('phone')" class="flex items-center gap-2 cursor-pointer">
                            <span>Phone</span>
                            @if($sortColumn === 'phone')
                                <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                            @endif
                        </button>
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Availability</th>
                    @if (auth()->user()->hasRole('Admin'))
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">
                            <button wire:click="sortBy('assigned_user')" class="flex items-center gap-2 cursor-pointer">
                                <span>Assigned User</span>
                                @if($sortColumn === 'assigned_user')
                                    <span class="text-xs">{{ $sortDirection === 'asc' ? '▲' : '▼' }}</span>
                                @endif
                            </button>
                        </th>
                    @endif
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Message
                    </th>
                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-700 uppercase tracking-wider">Actions
                    </th>
                </tr>
            </thead>
            <tbody class="bg-white divide-y divide-gray-200">
                @forelse ($contacts as $contact)
                    <tr wire:key="contact-row-{{ $contact->id }}">
                        <td class="px-6 py-4">
                            <input type="checkbox" 
                                id="contact-{{ $contact->id }}" 
                                wire:model.live="selected" 
                                wire:loading.class="opacity-50"
                                value="{{ $contact->id }}">
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-800">{{ $contact->name }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-800">{{ $contact->email }}</td>
                        <td class="px-6 py-4 whitespace-nowrap text-gray-800">{{ $contact->phone }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @if($contact->availability)
                                <div class="bg-blue-50 px-3 py-2 rounded-lg border border-blue-200">
                                    <div class="text-sm font-semibold text-blue-900">{{ $contact->availability['slot'] ?? 'N/A' }}</div>
                                    <div class="text-xs text-blue-700">{{ \Carbon\Carbon::parse($contact->availability['date'])->format('M d, Y') }}</div>
                                    <div class="text-xs text-blue-600 mt-1">{{ $contact->availability['timezone'] ?? 'EST' }}</div>
                                </div>
                            @else
                                <span class="text-gray-400 text-sm">N/A</span>
                            @endif
                        </td>
                        @if (auth()->user()->hasRole('Admin'))
                            <td class="px-6 py-4 whitespace-nowrap text-gray-800">
                                {{ optional($contact->assignedUser)->name ?? 'Not assigned' }}
                            </td>
                        @endif
                        <td class="px-6 py-4 whitespace-wrap text-gray-800">{{ $contact->message }}</td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            @can('edit contact')
                                @if (auth()->user()->hasRole('Admin') || (auth()->user()->hasRole('Editor') && $contact->assigned_user == auth()->id()))
                                    <a href="{{ route('contacts.edit', $contact->id) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1 bg-blue-500 text-white text-xs font-medium rounded hover:bg-blue-600 mr-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z" />
                                        </svg>
                                        Edit
                                    </a>
                                @endif
                            @endcan
                            @can('view contact')
                                @if (auth()->user()->hasRole('Admin') || (auth()->user()->hasRole('Editor') && $contact->assigned_user == auth()->id()))
                                    <a href="{{ route('contacts.show', $contact->id) }}"
                                        class="inline-flex items-center gap-1 px-3 py-1 bg-indigo-500 text-white text-xs font-medium rounded hover:bg-indigo-600 mr-2">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                        Show
                                    </a>
                                @endif
                            @endcan
                            @can('delete contact')
                                @if (auth()->user()->hasRole('Admin') || (auth()->user()->hasRole('Editor') && $contact->assigned_user == auth()->id()))
                                    <button wire:click="destroy({{ $contact->id }})"
                                        wire:confirm="Are you sure you want to delete this contact?"
                                        class="inline-flex items-center gap-1 px-3 py-1 bg-red-500 text-white text-xs font-medium rounded hover:bg-red-600">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" />
                                        </svg>
                                        Delete
                                    </button>
                                @endif
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="px-6 py-4 text-center text-gray-500">No contacts found.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
   
    <!-- Pagination -->
    <div class="mt-4">
        {{ $contacts->links() }}
    </div>

    <!-- Assign Modal -->
    @if ($showAssignModal)
        <div class="fixed inset-0 flex items-center justify-center backdrop-blur-sm bg-black/20">
            <div class="bg-white p-6 rounded-lg w-96 shadow">
                <h2 class="text-lg font-bold mb-4">Assign User</h2>
                <select wire:model="assignUser" class="w-full border p-2 rounded">
                    <option value="">Select User</option>
                    @foreach (\App\Models\User::all() as $user)
                        <option value="{{ $user->id }}">{{ $user->name }}</option>
                    @endforeach
                </select>
                <div class="mt-4 flex justify-end gap-2">
                    <button wire:click="$set('showAssignModal', false)"
                        class="px-3 py-1 bg-gray-300 rounded">Cancel</button>
                    <button wire:click="bulkAssign" class="px-3 py-1 bg-blue-500 text-white rounded">Update</button>
                </div>
            </div>
        </div>
    @endif
</div>
