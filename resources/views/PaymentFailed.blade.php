@extends('layouts.app')
@section('content')
<div class="row mx-auto w-50 wide100 my-5 bg-white " style="border-radius:15px" ng-controller='OrderSuccessController' ng-cloak>
    <div class="col-md-12 text-center ">
        <div class="success-page py-5 text-center">
            <!-- <img src="@{{imagepath}}img/bag.png"> -->
            <br /><br />
            <h4>Your payment is <br /> <span> failed</span></h4>
            <br />
            <a href="{{ URL::to('cart') }}">
                <button type="button" class="btn py-3 px-xl-5 px-3 font-weight-bold"> Retry Payment </button>

            </a>
        </div>
    </div>
</div>

@endsection