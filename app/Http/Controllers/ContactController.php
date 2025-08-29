<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\Request;
use App\Services\ContactImporter;

class ContactController extends Controller
{
    protected $importer;

    public function __construct(ContactImporter $importer)
    {
        $this->importer = $importer;
    }

    // List (paginated)
    public function index(Request $request)

    {
      $query = Contact::query();

     if ($request->filled('search')) {
      $search = $request->input('search');
      $query->where(function($q) use ($search) {
      $q->where('name', 'like', "%{$search}%")
        ->orWhere('phone', 'like', "%{$search}%");
        });
      }

       $contacts = $query->orderBy('id')->paginate(5);

        // Preserve search in pagination links
        $contacts->appends($request->all());
        return view('contacts.index', compact('contacts'));
    }

    public function create()
    {
        return view('contacts.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50|unique:contacts,phone',
        ]);

        Contact::create([
            'name' => $data['name'],
            'phone' =>$data['phone'],
        ]);

        return redirect()->route('contacts.index')->with('success', 'Contact created.');
    }

    public function edit(Contact $contact)
    {
        return view('contacts.edit', compact('contact'));
    }

    public function update(Request $request, Contact $contact)
    {
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:50|unique:contacts,phone,' . $contact->id,
        ]);

        $contact->update([
            'name' => $data['name'],
            'phone' =>$data['phone'],
        ]);

        return redirect()->route('contacts.index')->with('success', 'Contact updated.');
    }

    public function destroy(Contact $contact)
    {
        $contact->delete();
        return redirect()->route('contacts.index')->with('success', 'Contact deleted.');
    }

    // show upload form
    public function showImportForm()
    {
        return view('contacts.import');
    }

    // handle upload + import
    public function import(Request $request)
    {
        $request->validate([
            'xml_file' => 'required|file|mimes:xml,txt|max:10240', // max 10MB, adjust as needed
        ]);

        $path = $request->file('xml_file')->getRealPath();

        try {
            $result = $this->importer->importFromFile($path);
            return redirect()->route('contacts.index')
                             ->with('success', "Import completed. Inserted: {$result['inserted']}. Skipped: {$result['skipped']}.");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'Import failed: ' . $e->getMessage());
        }
    }
}
