@extends('secretary::layouts.master')

@section('title', 'Performance Reports')

@section('content')
<div class="content-wrapper">
    <div class="content-header">
        <div class="container-fluid">
            <div class="row mb-2">
                <div class="col-sm-6">
                    <h1 class="m-0">Performance Reports</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item"><a href="{{ route('secretary.dashboard') }}">Dashboard</a></li>
                        <li class="breadcrumb-item active">Performance Reports</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>

    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <h3 class="card-title">Performance Reports</h3>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="card card-primary">
                                        <div class="card-header">
                                            <h3 class="card-title">Ticket Performance</h3>
                                        </div>
                                        <div class="card-body">
                                            <p>Ticket performance metrics and analytics will be displayed here.</p>
                                            <ul>
                                                <li>Average resolution time</li>
                                                <li>Ticket completion rate</li>
                                                <li>Priority distribution</li>
                                                <li>Status breakdown</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="card card-info">
                                        <div class="card-header">
                                            <h3 class="card-title">Team Performance</h3>
                                        </div>
                                        <div class="card-body">
                                            <p>Team performance metrics and analytics will be displayed here.</p>
                                            <ul>
                                                <li>Individual performance</li>
                                                <li>Workload distribution</li>
                                                <li>Response times</li>
                                                <li>Quality metrics</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection














