<?php

namespace App\Livewire\Contacts;

use App\Models\Contact;
use Livewire\Component;
use Livewire\WithPagination;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Maatwebsite\Excel\Facades\Excel;
use App\Livewire\Contacts\ContactsExport;
use App\Livewire\Contacts\ContactsImport;
use Illuminate\Support\Facades\Schema;

class Index extends Component
{
    use WithPagination, WithFileUploads;

    public $page = 1;

    public $search = '';

    // Keep a single array of selected IDs across pages
    public $selected = [];

    public ?string $sortColumn = 'name';
    public string $sortDirection = 'asc';
    // modal / import props
    public $showAssignModal = false;
    public $assignUser = null;
    public $importFile;

    protected $queryString = ['search', 'page'];

    public function updatingSearch()
    {
        $this->resetPage();
    }

    public function toggleSelectAll()
    {
        $contacts = $this->getCurrentPageContacts();
        $currentIds = $contacts->pluck('id')->map(fn($id) => (int) $id)->toArray();

        $selected = (array) $this->selected;

        if (empty(array_diff($currentIds, $selected))) {
            $this->selected = array_values(array_diff($selected, $currentIds));
        } else {
            $this->selected = array_values(array_unique(array_merge($selected, $currentIds)));
        }
    }

    public function updatedSelected()
    {
        $this->normalizeSelected();
    }

    private function normalizeSelected()
    {
        $this->selected = array_values(array_unique(array_map('intval', (array) $this->selected)));
    }

    private function getCurrentPageContacts()
    {
        $search = $this->search;
        $user = Auth::user();

        $query = Contact::query()
            ->when($search, fn($q) =>
                $q->where(fn($x) =>
                    $x->where('name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                )
            )
            ->when($user->hasRole('Editor') && !$user->hasRole('Admin'),
                fn($q) => $q->where('assigned_user', $user->id)
            );

        if ($this->sortColumn && Schema::hasColumn((new Contact())->getTable(), $this->sortColumn)) {
            $query->orderBy($this->sortColumn, $this->sortDirection);
        }

        return $query->paginate(10);
    }

    public function render()
    {
        $this->normalizeSelected();

        $contacts = $this->getCurrentPageContacts();
        $currentIds = $contacts->pluck('id')->map(fn($id) => (int) $id)->toArray();
        $isAllSelectedOnPage = !empty($currentIds) && empty(array_diff($currentIds, $this->selected));

        return view('livewire.contacts.index', [
            'contacts' => $contacts,
            'isAllSelectedOnPage' => $isAllSelectedOnPage,
        ])->layout('components.layouts.admin');
    }

    public function sortBy(string $column): void
    {
        $allowed = ['name', 'email', 'phone', 'assigned_user'];
        if (! in_array($column, $allowed, true)) return;
        if (! Schema::hasColumn((new Contact())->getTable(), $column)) return;

        if ($this->sortColumn === $column) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortColumn = $column;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function destroy($id)
    {
        Contact::find($id)?->delete();
        session()->flash('success', 'Contact deleted successfully');
        return redirect()->route('contacts.index');
    }

    public function bulkDelete()
    {
        if ($this->selected) {
            Contact::whereIn('id', $this->selected)->delete();
            $this->selected = [];
            session()->flash('success', 'Selected contacts deleted successfully.');
        }
    }

    public function bulkAssign()
    {
        if ($this->assignUser && $this->selected) {
            Contact::whereIn('id', $this->selected)
                ->update(['assigned_user' => $this->assignUser]);

            $this->selected = [];
            $this->showAssignModal = false;

            session()->flash('success', 'Contacts reassigned successfully.');
        }
    }

    public function exportSelected()
    {
        return Excel::download(new ContactsExport($this->selected), 'contacts.xlsx');
    }

    public function import()
    {
        $this->validate([
            'importFile' => 'required|file|mimes:xlsx,csv,txt'
        ]);

        Excel::import(new ContactsImport, $this->importFile->store('temp'));

        $this->importFile = null;
        session()->flash('success', 'Contacts imported successfully.');
    }

    /**
     * Get slot availability count for display
     */
    public function getSlotAvailability($slot, $date)
    {
        if (!$slot || !$date) {
            return null;
        }

        $count = Contact::where('availability->date', $date)
            ->where('availability->slot', $slot)
            ->count();

        return [
            'booked' => $count,
            'remaining' => max(0, 5 - $count),
            'total' => 5,
        ];
    }
}
