<!DOCTYPE html>
<html lang="en">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
		<meta name="viewport" content="width=device-width, initial-scale=1" />
		<title>Invoice</title>
		<!-- Invoice styling -->
		<style>
            @font-face {
                font-family: 'amiri';
                src: url('Amiri-Regular.ttf') format('truetype');
                font-weight: normal;
                font-style: normal;
            }
			body {
			    font-family: 'amiri', sans-serif;
				text-align: left;
				color: #777;
				font-size:15px;
			}

			body h1 {
				font-weight: 300;
				margin-bottom: 0px;
				padding-bottom: 0px;
				color: #000;
				text-align: left;
			}

			body h3 {
				font-weight: 300;
				margin-top: 10px;
				margin-bottom: 20px;
				font-style: italic;
				color: #555;
				text-align: left;
			}

			body a {
				color: #06f;
			}

			.invoice-box {
				max-width: 900px;
				margin: auto;
				padding: 20px;
				border: 1px solid #eee;
				box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
				font-size: 12px;
				line-height: 15px;
				color: #555;
				text-align: left;
			}

			.invoice-box table {
				width: 100%;
				line-height: inherit;
				text-align: left;
				border-collapse: collapse;
			}

			.invoice-box table td {
				padding: 2px;
				text-align: left;
				vertical-align: top;
			}

			.invoice-box table tr td:nth-child(7),
			.invoice-box table tr.information td:nth-child(3),
			.invoice-box table tr.information td:nth-child(4){
				text-align: right;
				font-weight: bold;
			}

			.invoice-box table tr.top table td {
				padding-bottom: 20px;
			}

			.invoice-box table tr.top table td.title {
				font-size: 18px;
				line-height: 20px;
				color: #333;
			}

			.invoice-box table tr.information table td {
				padding-bottom: 40px;
			}

			.invoice-box table tr.heading td {
				background: #eee;
				border-bottom: 1px solid #ddd;
				font-weight: bold;
				text-align:left;
			}

			.invoice-box table tr.details td {
				padding-bottom: 20px;
			}

			.invoice-box table tr.item td {
				border-bottom: 1px solid #eee;
			}

			.invoice-box table tr.item.last td {
				border-bottom: none;
			}

			.invoice-box table tr.total td:nth-child(7) {
				border-top: 2px solid #eee;
				font-weight: bold;
			}
			td.right {
			    text-align:right !important;
			}
			.arabic {
			    font-family: 'amiri';
			}

			@media only screen and (max-width: 600px) {
				.invoice-box table tr.top table td {
					width: 100%;
					display: block;
					text-align: left;
				}

				.invoice-box table tr.information table td {
					width: 100%;
					display: block;
					text-align: left;
				}
			}
		</style>
	</head>

	<body>
		<div class="invoice-box">
			<table>
				<tr class="top">
					<td colspan="7">
						<table>
							<tr>
								<td class="title">
									<img src="https://dev74.codegreen.technology/nawat/admin/img/logo.png" alt="Shagf" style="width: 100%; max-width: 200px" />
								</td>

								<td class="right">
								    <h2>VAT INVOICE</h2>
									Invoice No : {{$orders[0]->order_id}}<br />
									Date of Invoice : {{$orders[0]->date_of_purchase}}<br />
									VAT Registration No : 302263385700003	
								</td>
							</tr>
						</table>
					</td>
				</tr>

				<tr class="information">
					<td colspan="7">
						<table>
							<tr>
								<td>
								    <h2>From</h2>
									Name :  Shagf<br />
									Address : Riyadh, KSA<br />
									
									
									Mobile : +966551309323<br />
									Email : info@shagfapp.com<br />
								</td>

								<td class="right">
								    <h2>Bill the customer</h2>
									Name : {{$orders[0]->user->userprofile->name}}<br />
									Address : {{$orders[0]->address_other_details}}<br />
									Mobile : +{{$orders[0]->user->countrycode->country_code}} {{$orders[0]->user->mobileno}}<br />
									Email : {{$orders[0]->user->email}}<br />
								</td>
							</tr>
						</table>
					</td>
				</tr>

				<tr class="heading">
				    <td>Sn</td>
					<td>Description</td>
					<td>Starting Date</td>
					<td>Expiry Date</td>
					<td>No. of sessions </td>
					<td>Unit Price <br>(SAR)</td>
					<td>Amount <br>Excl. VAT (SAR)</td>
				</tr>
                @foreach ($orders as $order)
                @foreach ($order->orderitems as $orderitem)
                @foreach ($orderitem->order_item_addon_relation as $singleOption)
				<tr class="item">
				    <td>{{ $loop->index + 1 }}</td>
					<td>{{$orderitem->item_name}}</td>
                    <td>{{$order->date_of_purchase}}</td>
                    <td>{{$order->expiry_date}}</td>
                    <td>{{$orderitem->product->sessions}}</td>
                    <td>{{$singleOption->price}}</td>
					<td>{{round($singleOption->price * (100 / 115), 2)}}</td>
				</tr>
				@endforeach
                @endforeach
                @endforeach

                <tr class="information right">
				    <td colspan="2"><br><br><strong>Payment Details : </strong><br>{{isset($orders[0]->paymentDetails->tracking_id) ? $orders[0]->paymentDetails->tracking_id : 'Promo Package'}}</td>
				    <td></td>
					<td colspan="3"><br><br>Gross Total</td>
					<td><br><br>{{$orders[0]->total_price}}</td>
				</tr>
				<tr class="information right">
				    <td colspan="2"><strong>Paid Amount : </strong><br>{{$orders[0]->total_price}}</td>
				    <td></td>
					<td colspan="3">Less: Discount</td>
					<td>{{round($orders[0]->discount_price, 2)}}</td>
				</tr>
				<tr class="information right">
				    <td colspan="2"><strong>Payment Method : </strong><br>Online Payment</td>
				    <td></td>
					<td colspan="3">Net Amount Due Exclusive VAT (SAR)</td>
					<td>{{$orders[0]->actual_total - $orders[0]->discount_price}}</td>
				</tr>
				<tr class="information right">
				    <td colspan="2"></td>
				    <td></td>
					<td colspan="3">VAT Amount (15%)</td>
					<td>{{$orders[0]->tax}}</td>
				</tr>
				<tr class="information right">
				    <td colspan="2"><img src="{!! $qr !!}" width="100"></td>
				    <td></td>
					<td colspan="3"><strong>Amount Due Inclusive VAT (SAR)</strong></td>
					<td>{{$orders[0]->total_price}}</td>
				</tr>
			</table>
		</div>
	</body>
</html>

