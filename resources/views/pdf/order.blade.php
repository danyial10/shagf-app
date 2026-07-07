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
                src: url('NotoSansArabic-Regular.ttf') format('truetype');
                font-weight: normal;
                font-style: normal;
            }

            .ar { 
                font-family: amiri, sans-serif; 
            }
			body {
			    font-weight: normal;
				text-align: left;
				color: #777;
				font-size:15px;
			}

			h1,h2, .heading {
				margin-bottom: 0px;
				padding-bottom: 0px;
				color: #000;
				text-align: left;
			}

			h3 {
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
			}
			td.right {
			    text-align:right !important;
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

			/* Styling for the new trainer page */
			.trainer-page {
				page-break-before: always;
				max-width: 900px;
				margin: auto;
				padding: 20px;
				border: 1px solid #eee;
				box-shadow: 0 0 10px rgba(0, 0, 0, 0.15);
				text-align: center;
				height: 100vh;
				display: flex;
				align-items: center;
				justify-content: center;
			}

			.trainer-page h1 {
				font-size: 24px;
				color: #000;
			}

			.trainer-page .ar {
				font-size: 24px;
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
								    <h2>VAT INVOICE <span class="ar">الفاتورة	</span></h2>
									Invoice No / <span class="ar"> رقم الفاتورة</span> : {{$orders[0]->order_id}} : 
									<br />
									Date of Invoice / <span class="ar">تاريخ الفاتورة</span> : {{$orders[0]->date_of_purchase}}
									<br>
									VAT Registration No /  <span class="ar">رقم السجل الضريبي</span>	 : 302263385700003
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
								    <h2>From / <span class="ar">من</span></h2>
									Name / <span class="ar">اسم الشركة</span> :  Shagf شغف
								    <br>
									Address / <span class="ar">العنوان</span> : Riyadh, KSA : 
                                    <br>
                                    
									Mobile / <span class="ar"> رقم الجوال</span> : +966551309323 
									
									
									<br />
									
									Email / <span class="ar"> البريد الالكتروني</span> : info@shagfapp.com
									
								</td>

								<td class="right">
								    <h2>Bill the customer / فاتورة العميل</h2>
									Name / <span class="ar">اسم العميل</span> : {{$orders[0]->user->userprofile->name}} 
									
									<br />
									Address / <span class="ar"> العنوان</span> : {{$orders[0]->address_other_details}} 
									
									<br />
									Mobile / <span class="ar">رقم الجوال</span> : +{{$orders[0]->user->countrycode->country_code}} {{$orders[0]->user->mobileno}} 
									
									<br />
									Email / <span class="ar">  البريد الالكتروني</span> : {{$orders[0]->user->email}} 
									
									<br />
								</td>
							</tr>
						</table>
					</td>
				</tr>

				<tr class="heading">
				    <td>Sn<br><span class="ar"></span></td>
					<td>Description<br><span class="ar">الو صف</span></td>
					<td>Starting Date<br><span class="ar">تاريخ البداية </span></td>
					<td>Expiry Date<br><span class="ar">تاريخ النهاية </span></td>
					<td>No. of sessions <br><span class="ar">عدد الجلسات</span></td>
					<td>Unit Price (SAR)<br><span class="ar">المبلغ</span></td>
					<td>Amount <br>Excl. VAT (SAR)<br><span class="ar">المبلغ بدون الضريبة</span></td>
				</tr>
                 <!-- @foreach ($orders as $order)
                @foreach ($order->orderitems as $orderitem)
                @foreach ($orderitem->order_item_addon_relation as $singleOption)
				<tr class="item">
				    <td>{{ $loop->index + 1 }}</td>
					<td>{{$orderitem->product->title}} / {{$orderitem->product->title_ar}}</td>
                    <td>{{$order->date_of_purchase}}</td>
                    <td>{{$order->expiry_date}}</td>
                    <td>{{$orderitem->product->sessions}}</td>
                    <td>{{$singleOption->price}}</td>
					<td>{{round($singleOption->price * (100 / 115), 2)}}</td>
				</tr>
				@endforeach
                @endforeach
                @endforeach  -->

				 @foreach ($orders as $order)
				    @foreach ($order->orderitems as $orderitem)
				        @foreach ($orderitem->order_item_addon_relation as $singleOption)
				            <tr class="item">
				                <td>{{ $loop->iteration }}</td>

				                <td>
				                    {{ $orderitem->product->title }}
				                    /
				                    {{ $orderitem->product->title_ar }}
				                </td>

				                <td>{{ $order->date_of_purchase }}</td>
				                <td>{{ $order->expiry_date }}</td>

				                <td>
				                    {{ $order->gift_session > 0 
				                        ? $order->gift_session 
				                        : $orderitem->product->sessions 
				                    }}
				                </td>

				                <td>
				                    {{ $order->gift_session > 0 ? 0 : $singleOption->price }}
				                </td>

				                <td>
				                    {{ $order->gift_session > 0
				                        ? 0
				                        : round($singleOption->price /1.15, 2)
				                    }}
				                </td>
				            </tr>
				        @endforeach
				    @endforeach
				@endforeach

                <tr class="information right">
				    <td colspan="2"><br><br><strong>Payment Details / <span class="ar">تفاصيل الدفع</span> : </strong><br>{{isset($orders[0]->paymentDetails->tracking_id) ? $orders[0]->paymentDetails->tracking_id : 'Promo Package'}}  
				    
				    </td>
				    <td></td>
					<td colspan="3"><br><br>Gross Total / <span class="ar">الإجمالي</span></td>
					<td><br><br>{{$orders[0]->total_price}} 
					
					</td>
				</tr>
		
				<tr class="information right">
				    <td colspan="2"><strong>Paid Amount / <span class="ar"> المبلغ المدفوع</span> : </strong><br>{{$orders[0]->total_price}}
				    
				    </td>
				    <td></td>
					<td colspan="3">Less: Discount / <span class="ar">مقدار الخصم</span></td>
					<td>{{round($orders[0]->discount_price, 2)}} 
					
					</td>
				</tr>
				<tr class="information right">
				     <td colspan="3"><strong>Wallet Used</strong> / <span class="ar">تالمحفظة مستعملة </span> : </strong><br>{{$orders[0]->wallet_amount}}  </td>
					<td colspan="3">Coupon Code / <span class="ar">رمز القسيمة</td>
						
					<td colspan="3">@if(isset($orders[0]->discount_percentage) && $orders[0]->discount_percentage > 0)
						({{ $orders[0]->discount_percentage }}%)  {{$orders[0]->discount_code ?? 'N/A'}}
					@endif</td>
						<br><br><br>
				</tr>
				
				<tr class="information right">
				    <td colspan="2"><strong>Payment Method / <span class="ar">طريقة الدفع</span> : </strong><br>{{ trim((string)($orders[0]->payment_option ?? '')) === '' ? 'Free' : (strtolower($orders[0]->payment_option) === 'online-payment' ? 'Online Payment' : $orders[0]->payment_option) }}
				    
				    </td>
				    <td></td>
					<td colspan="3">Net Amount Due Exclusive VAT (SAR) <br><span class="ar">المبلغ المستحق بدون ضريبة القيمة المضافة</span></td>
					<td>{{number_format($orders[0]->total_price - $orders[0]->tax ,2)}}</td>
				</tr>
				<tr class="information right">
				    <td colspan="2"></td>
				    <td></td>
					<td colspan="3">VAT Amount (15%) <br><span class="ar">ضريبة القيمة المضافة (٪15)</span></td>
					<td>{{ number_format($orders[0]->tax,2) }}</td>
					<br><br><br>
				</tr>
				<tr class="information right">
				    <td colspan="2"><img src="{!! $qr !!}" width="100"></td>
				    <td></td>
					<td colspan="3"><strong>Amount Due Inclusive VAT (SAR)<br><span class="ar"> المبلغ المستحق مع ضريبة القيمة المضافة</span></strong></td>
					<td>{{$orders[0]->total_price}}</td>
				</tr>
			</table>
		</div>

		<!-- New Trainer Page -->
		<div class="trainer-page">
			<h1>Trainer Privacy Policy <span class="ar">سياسة خصوصية المدرب</span></h1>

			@php

				$invoice_en = \App\LanguagesTranslation::where('page_id', 'Page49')->value('translation');

				$invoice_ar = \App\LanguagesTranslation::where('page_id', 'Page49')->value('translation_ar');

			@endphp

			<p>
				{!! $invoice_en !!}
				<span class="ar">{!! $invoice_ar !!}</span>
			</p>
		</div>
	</body>
</html>
