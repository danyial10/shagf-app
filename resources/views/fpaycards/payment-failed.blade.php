@extends('layouts.app')
@section('content')
<div class="row mx-auto w-50 my-5 bg-white shadow" style="border-radius:15px">
    <div class="col-md-12 text-center ">
        <div class="warning-page py-5">
            <img src="img/caution.png">
            <br /><br />
            <h4><span class="font-weight-bolder"> OOPS</span> <br /><br /> Your Payment is Failed </h4>
            <br />
            <p> Any amount debited from your account, will be credited to you in 10-15 working days</p>
            <br />
            <a href="{{ URL::to('/c#!/valuepluscard')}}" class="px-3">
                <button type="button" class="btn py-3 px-5 font-weight-bold">
                    Retry with other payment options
                </button>
            </a>

        </div>


    </div>
</div>
</div>

@endsection