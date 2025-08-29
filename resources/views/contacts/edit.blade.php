@extends('layouts.app')

@section('content')
<h1>Edit Contact</h1>
@if($errors->any()) <div class="alert alert-danger"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif
<form action="{{ route('contacts.update', $contact) }}" method="POST">
  @method('PUT')
  @csrf
  <div class="form-group">
    <label>Name</label>
    <input name="name" value="{{ old('name', $contact->name ?? '') }}" class="form-control" required>
  </div>
  <div class="form-group">
    <label>Phone</label>
    <input name="phone" value="{{ old('phone', $contact->phone ?? '') }}" class="form-control" required>
  </div>
  <button class="btn btn-primary">Save</button>
  <a href="{{ route('contacts.index') }}" class="btn btn-secondary">Back</a>
</form>
@endsection
