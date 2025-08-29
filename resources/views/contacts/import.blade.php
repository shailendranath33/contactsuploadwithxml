@extends('layouts.app')

@section('content')
<h1>Import Contacts from XML</h1>
@if($errors->any()) <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

<form action="{{ route('contacts.import') }}" method="POST" enctype="multipart/form-data">
  @csrf
  <div class="form-group">
    <label>XML file</label>
    <input type="file" name="xml_file" class="form-control" accept=".xml" required>
    <small class="form-text text-muted">
      Expected: &lt;contacts&gt;&lt;contact&gt;&lt;name&gt;..&lt;/name&gt;&lt;phone&gt;..&lt;/phone&gt;&lt;/contact&gt;...&lt;/contacts&gt;
    </small>
  </div>
  <button class="btn btn-primary">Upload & Import</button>
  <a href="{{ route('contacts.index') }}" class="btn btn-secondary">Back</a>
</form>
@endsection
