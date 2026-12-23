{{--
  ICTHospital - doctor details.

  Copyright (c) ICT Innovations <https://www.ictinnovations.com>
  Part of ICTHospital <https://www.icthospital.com>
  Licensed under the GNU General Public License v3.0.
--}}
@extends('layouts.master')
@section('style')
@stop
@section('content')

    @if (Session::get('success'))
        <div class="alert alert-success">
            <button data-dismiss="alert" class="close" type="button">&times;</button>
            {{ Session::get('success') }}
        </div>
    @endif

    <div class="row">
        <div class="box col-md-5">
            <div class="box-inner">
                <div data-original-title="" class="box-header well">
                    <h2><i class="glyphicon glyphicon-briefcase"></i> {{ $doctor->name }}</h2>
                    <div class="box-icon">
                        <a href="{{ url('/doctors/' . $doctor->id . '/edit') }}" class="btn btn-default btn-sm">Edit</a>
                    </div>
                </div>
                <div class="box-content">
                    @if ($doctor->img_url)
                        <p><img src="{{ asset('storage/' . $doctor->img_url) }}" alt="{{ $doctor->name }}"
                                style="max-width:160px;border-radius:4px"></p>
                    @endif
                    <table class="table table-bordered">
                        <tr><th style="width:40%">Department</th><td>{{ $doctor->department ?: 'Not recorded' }}</td></tr>
                        <tr><th>Qualification</th><td>{{ $doctor->profile ?: 'Not recorded' }}</td></tr>
                        <tr><th>Phone</th><td>{{ $doctor->phone ?: 'Not recorded' }}</td></tr>
                        <tr><th>Email</th><td>{{ $doctor->email ?: 'Not recorded' }}</td></tr>
                        <tr><th>Address</th><td>{{ $doctor->address ?: 'Not recorded' }}</td></tr>
                    </table>
                    <a href="{{ url('/doctors') }}" class="btn btn-default btn-sm">Back to list</a>
                </div>
            </div>
        </div>

    </div>
@stop
@section('script')
@stop
