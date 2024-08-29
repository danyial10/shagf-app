@extends('layouts.app')
@section('content')
<div class="row mx-auto w-50 my-5 bg-white " style="border-radius:15px" ng-controller="OrderCompletedController">
    <div class="col-md-12 text-center ">
        <div class="success-page py-5">
            <img src="img/bag.png">
            <br/><br/>
            <h4>Your Order Completed <br/> <span > Successfully</span></h4>
            <br/>
            <a href=" {{ URL::to('/c#!/valuepluscard')}}">
                <button type="button" class="btn py-3 px-5 font-weight-bold"> GO TO VALUE PLUS CARD PAGE </button>

            </a>
        </div>
    </div>
</div>
@endsection