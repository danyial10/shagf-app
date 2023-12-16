@extends('layouts.app')
@section('content')
<div class="row mx-auto w-50 wide100 my-5 bg-white " style="border-radius:15px" ng-controller='OrderSuccessController' ng-cloak>
    <div class="col-md-12 text-center ">
        <div class="success-page py-5 text-center">
            <!-- <img src="@{{imagepath}}img/bag.png"> -->
            <br /><br />
            <h4>Your Order is <br /> <span> Cancelled</span></h4>
            <br />
            
        </div>
    </div>
</div>

@endsection