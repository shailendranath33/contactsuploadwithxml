@extends('layouts.app')

@section('content')
<h3>Contacts</h3>

{{-- Search Form --}}
<div class="d-flex justify-content-end mb-3">
  <form method="GET" action="{{ route('contacts.index') }}" class="d-flex" style="width: 250px;">
    <input type="text" name="search" value="{{ request('search') }}"
           class="form-control form-control-sm me-2"
           placeholder="Search...">
    <button class="btn btn-sm btn-primary" type="submit">Go</button>
    @if(request('search'))
      <a href="{{ route('contacts.index') }}" class="btn btn-sm btn-outline-secondary ms-2">Reset</a>
    @endif
  </form>
</div>

<table class="table table-striped">
  <thead><tr><th>#</th><th>Name</th><th>Phone</th><th>Actions</th></tr></thead>
  <tbody>
    @foreach($contacts as $c)
    <tr>
      <td>{{ $c->id }}</td>
      <td>{{ $c->name }}</td>
      <td>{{ $c->phone }}</td>
      <td>
        <a href="{{ route('contacts.edit', $c) }}" class="btn btn-sm btn-warning">Edit</a>
        <form action="{{ route('contacts.destroy', $c) }}" method="POST" style="display:inline;">
          @csrf @method('DELETE')
          <button class="btn btn-sm btn-danger" onclick="return confirm('Delete?')">Delete</button>
        </form>
      </td>
    </tr>
    @endforeach
  </tbody>
</table>
<div class="d-flex justify-content-center">
{{ $contacts->links('pagination::bootstrap-4') }}

</div>
@endsection
