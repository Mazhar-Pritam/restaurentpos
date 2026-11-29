@extends('Layouts.master')

@section('title', 'Edit user')

@section('content')
  <div class="page-head">
    <div>
      <h1>Edit user</h1>
      <nav aria-label="breadcrumb">
        <ol class="breadcrumb small mb-0">
          <li class="breadcrumb-item"><a href="{{ route('users.index') }}">Users and roles</a></li>
          <li class="breadcrumb-item active" aria-current="page">Edit</li>
        </ol>
      </nav>
    </div>
  </div>

  @include('users._form')
@endsection
