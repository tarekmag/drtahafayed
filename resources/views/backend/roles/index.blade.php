@extends('layouts.app')

@section('content')
    <div class="page-content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-12">
                    <div class="page-title-box d-sm-flex align-items-center justify-content-between">
                        <h4 class="mb-sm-0">الأدوار والصلاحيات</h4>
                    </div>
                </div>
            </div>
            <livewire:backend.roles-page />
        </div>
    </div>
@endsection
