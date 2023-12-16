<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>FarmaSea Payment</title>
    <!-- Latest compiled and minified CSS -->
    <link rel="stylesheet" href="https://maxcdn.bootstrapcdn.com/bootstrap/4.3.1/css/bootstrap.min.css">

    <!-- jQuery library -->
    <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.4.1/jquery.min.js"></script>

    <!-- Popper JS -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>

    <!-- Latest compiled JavaScript -->
    <script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>
</head>

<body>
    <div>


        <div class="d-flex justify-content-center align-items-center " style="margin-top: 275px">
            <button type="button" id="rzp-button1" class="btn btn-warning px-5  font-weight-bold"
                style="font-size:20px;"> Proceed to Payment </button>

        </div>

        <div class="d-flex justify-content-center align-items-center mt-4">


            <form action="{!!route('cancelpayment')!!}" method="POST">
                <input type="hidden" name="cancel_id" value="{{$order->id}}">
                <input type="submit" class="  font-weight-bold" style="background: none!important;
            border: none;
            padding: 0!important;font-size:20px; color: #069;
  text-decoration: underline;
  cursor: pointer;" value="Cancel">
            </form>

        </div>

    </div>





    <script src="https://checkout.razorpay.com/v1/checkout.js"></script>
    <form name='razorpayform' action="{!!route('payment')!!}" method="POST">
        <input type="hidden" name="razorpay_payment_id" id="razorpay_payment_id">
        <input type="hidden" name="razorpay_signature" id="razorpay_signature">
        <input type="hidden" name="payment_id" value="{{$payment->id}}">
    </form>
    <script>
        // Checkout details as a json
            var options = {
                "key": "{{Config::get('custom.razor_key')}}", // Enter the Key ID generated from the Dashboard
                "amount": "{{$fullAmount}}", // Amount is in currency subunits. Default currency is INR. Hence, 29935 refers to 29935 paise or INR 299.35.
                "currency": "INR",
                "name": "Chicking",
                "description": "Order No : {{$order->order_id}}",
                "image": "{{url('img/logo.png')}}",
                "order_id": "{{$orderId}}", //This is a sample Order ID. Create an Order using Orders API. (https://razorpay.com/docs/payment-gateway/orders/integration/#step-1-create-an-order). Refer the Checkout form table given below
                "handler": function(response) {
                    // alert(response.razorpay_payment_id);
                },
                "prefill": {
                    "contact": "{{$order->user->countrycode->country_code.$order->user->mobileno}}",
                    "email": "{{$order->user->userprofile->email}}",
        
                },
                "notes": {
                    "address": "note value"
                },
                "theme": {
                    "color": "#FFB300"
                },
                callback_url: '{!!route('payment')!!}',
                redirect: true,
                
            };
        
            /**
             * The entire list of Checkout fields is available at
             * https://docs.razorpay.com/docs/checkout-form#checkout-fields
             */
            options.handler = function(response) {
                document.getElementById('razorpay_payment_id').value = response.razorpay_payment_id;
                document.getElementById('razorpay_signature').value = response.razorpay_signature;
        
                document.razorpayform.submit();
            };
        
            // Boolean whether to show image inside a white frame. (default: true)
            options.theme.image_padding = false;
        
            options.modal = {
                ondismiss: function() {
                    console.log("This code runs when the popup is closed");
                },
                // Boolean indicating whether pressing escape key 
                // should close the checkout form. (default: true)
                escape: true,
                // Boolean indicating whether clicking translucent blank
                // space outside checkout form should close the form. (default: false)
                backdropclose: false
            };
        
            var rzp = new Razorpay(options);
        
            window.onload = function(){
          document.getElementById('rzp-button1').click();
        }
        
            document.getElementById('rzp-button1').onclick = function(e) {
                rzp.open();
                e.preventDefault();
            }
    </script>

</body>

</html>