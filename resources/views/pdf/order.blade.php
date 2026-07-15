<!DOCTYPE html>
<html lang="en">
<head>
	<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
	<title>Invoice</title>
	<style>
		* { font-family: "DejaVu Sans", "Segoe UI", Arial, sans-serif; box-sizing:border-box; }
		body { margin:0; color:#0C1826; font-size:12px; }
		.ar { direction:rtl; letter-spacing:0 !important; }
		.ltr { direction:ltr; unicode-bidi:embed; letter-spacing:0; }
		.rt { text-align:right; }
		table { border-collapse:collapse; width:100%; }
		td, th { vertical-align:top; }

		/* Header (navy, white logo) */
		.hd { background:#032559; }
		.hd td { padding:20px 26px; }
		.hd .logo img { height:52px; }
		.doc { text-align:right; }
		.doc h1 { margin:0; font-size:22px; color:#ffffff; letter-spacing:1px; }
		.doc .sub { font-size:12px; color:#83beea; margin-top:2px; }
		.doc .meta { font-size:11px; color:#c9dcf2; line-height:1.9; margin-top:10px; }
		.doc .meta b { color:#ffffff; }

		/* Parties */
		.parties td { padding:16px 26px; width:50%; }
		.parties .split { border-right:1px solid #e3e9f2; }
		.cap { font-size:10px; color:#4d91db; font-weight:bold; letter-spacing:1px; }
		.cap .ar { letter-spacing:0; }
		.nm { font-size:16px; font-weight:bold; padding:4px 0 7px; color:#032559; }
		.pv { font-size:12px; color:#5A6472; line-height:2; }
		.pv b { color:#0C1826; }

		/* Items */
		.itemswrap { padding:8px 26px 0; }
		.items thead th { background:#eef4fb; color:#032559; text-align:left; padding:11px 10px; font-size:11px; font-weight:bold; border-bottom:2px solid #4d91db; }
		.items thead th .a { display:block; color:#5A6472; font-size:10px; font-weight:normal; margin-top:2px; }
		.items tbody td { padding:13px 10px; border-bottom:1px solid #e3e9f2; font-size:13px; }
		.items tbody td .a { display:block; color:#5A6472; font-size:11px; margin-top:2px; }
		.items tbody tr:nth-child(even) td { background:#fafcff; }
		.items .num { text-align:right; font-weight:bold; color:#032559; }

		/* Footer */
		.foot td { padding:18px 26px 24px; }
		.foot .payc { width:58%; }
		.foot .totc { width:42%; }
		.payc .line { font-size:12px; color:#5A6472; line-height:2.1; }
		.payc .line b { color:#0C1826; }
		.qr { margin-top:12px; }
		.qr td { padding:0; }
		.qr .box { border:1px solid #e3e9f2; border-radius:8px; padding:5px; width:88px; }
		.qr img { width:78px; height:78px; display:block; }
		.qr .cap { font-size:11px; color:#5A6472; padding-left:12px; line-height:1.6; }
		.totals { border:1px solid #e3e9f2; border-radius:12px; overflow:hidden; }
		.totals td { padding:11px 16px; font-size:12.5px; border-bottom:1px solid #eef1f6; }
		.totals .k { color:#5A6472; }
		.totals .v { text-align:right; font-weight:bold; }
		.totals .grand td { background:#032559; color:#ffffff; border-bottom:none; padding:15px 16px; }
		.totals .grand .k { color:#ffffff; font-size:13px; }
		.totals .grand .k small { display:block; color:#83beea; font-weight:normal; font-size:10px; }
		.totals .grand .v { font-size:20px; }

		/* Terms */
		.terms { page-break-before:always; padding:30px 34px; }
		.terms h1 { color:#032559; font-size:20px; margin:0; border-bottom:3px solid #4d91db; padding-bottom:10px; }
		.terms .note { color:#5A6472; font-size:11px; margin:8px 0 16px; }
		.tterms { width:100%; }
		.tterms > thead th { background:#eef4fb; color:#032559; padding:8px 12px; font-size:12px; border-bottom:2px solid #4d91db; width:50%; text-align:left; }
		.tterms > thead th.arh { text-align:right; }
		.tterms td { padding:3px 12px; vertical-align:top; width:50%; font-size:11px; line-height:1.55; color:#33404f; }
		.tterms td.arc { direction:rtl; text-align:right; }
		.tterms tr.sec td { padding-top:12px; }
		.tterms .h { font-weight:bold; color:#032559; font-size:12px; padding-top:8px; }
		.tterms .li { padding-left:12px; }
		.tterms td.arc .li { padding-left:0; padding-right:12px; }
	</style>
</head>
<body>

	<!-- Header -->
	<table class="hd">
		<tr>
			<td class="logo"><img src="data:image/png;base64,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" alt="Shagf"></td>
			<td class="doc">
				<h1>TAX INVOICE</h1>
				<div class="sub ar">فاتورة ضريبية</div>
				<div class="meta">
					Invoice No / <span class="ar">رقم الفاتورة</span>: <b>{{ $orders[0]->order_id }}</b><br>
					Date / <span class="ar">التاريخ</span>: <b>{{ $orders[0]->date_of_purchase }}</b><br>
					VAT Reg / <span class="ar">الرقم الضريبي</span>: <b>302263385700003</b>
				</div>
			</td>
		</tr>
	</table>

	<!-- Parties -->
	<table class="parties">
		<tr>
			<td class="split">
				<div class="cap">FROM / <span class="ar">من</span></div>
				<div class="nm">شغف · Shagf</div>
				<div class="pv">
					<b>Address / <span class="ar">العنوان</span>:</b> Riyadh, KSA<br>
					<b>Mobile / <span class="ar">الجوال</span>:</b> <span dir="ltr" class="ltr">+966 55 130 9323</span><br>
					<b>Email / <span class="ar">البريد</span>:</b> <span dir="ltr" class="ltr">info@shagfapp.com</span>
				</div>
			</td>
			<td>
				<div class="cap">BILL TO / <span class="ar">إلى</span></div>
				<div class="nm">{{ $orders[0]->user->userprofile->name }}</div>
				<div class="pv">
					<b>Address / <span class="ar">العنوان</span>:</b> {{ $orders[0]->address_other_details }}<br>
					<b>Mobile / <span class="ar">الجوال</span>:</b> <span dir="ltr" class="ltr">+{{ $orders[0]->user->countrycode->country_code }} {{ $orders[0]->user->mobileno }}</span><br>
					<b>Email / <span class="ar">البريد</span>:</b> <span dir="ltr" class="ltr">{{ $orders[0]->user->email }}</span>
				</div>
			</td>
		</tr>
	</table>

	<!-- Line items -->
	<div class="itemswrap">
		<table class="items">
			<thead>
				<tr>
					<th style="width:34px;">#</th>
					<th>Description<span class="a">الوصف</span></th>
					<th>Start<span class="a">تاريخ البداية</span></th>
					<th>Expiry<span class="a">تاريخ النهاية</span></th>
					<th class="rt">Sessions<span class="a">الجلسات</span></th>
					<th class="rt">Unit Price (SAR)<span class="a">سعر الوحدة</span></th>
					<th class="rt">Amount excl. VAT<span class="a">المبلغ بدون ضريبة</span></th>
				</tr>
			</thead>
			<tbody>
				@php $sn = 0; @endphp
				@foreach ($orders as $order)
					@foreach ($order->orderitems as $orderitem)
						@foreach ($orderitem->order_item_addon_relation as $singleOption)
							@php $sn++; @endphp
							<tr>
								<td class="num">{{ $sn }}</td>
								<td><b>{{ $orderitem->product->title }}</b><span class="a">{{ $orderitem->product->title_ar }}</span></td>
								<td>{{ $order->date_of_purchase }}</td>
								<td>{{ $order->expiry_date }}</td>
								<td class="rt">{{ $order->gift_session > 0 ? $order->gift_session : $orderitem->product->sessions }}</td>
								<td class="rt">{{ number_format($order->gift_session > 0 ? 0 : $singleOption->price, 2) }}</td>
								<td class="rt"><b>{{ number_format($order->gift_session > 0 ? 0 : round($singleOption->price / 1.15, 2), 2) }}</b></td>
							</tr>
						@endforeach
					@endforeach
				@endforeach
			</tbody>
		</table>
	</div>

	<!-- Footer -->
	<table class="foot">
		<tr>
			<td class="payc">
				<div class="cap">PAYMENT / <span class="ar">تفاصيل الدفع</span></div>
				<div class="line">
					<b>Method / <span class="ar">الطريقة</span>:</b> {{ trim((string)($orders[0]->payment_option ?? '')) === '' ? 'Free' : (strtolower($orders[0]->payment_option) === 'online-payment' ? 'Online Payment' : $orders[0]->payment_option) }}<br>
					<b>Reference / <span class="ar">المرجع</span>:</b> {{ isset($orders[0]->paymentDetails->tracking_id) ? $orders[0]->paymentDetails->tracking_id : 'Promo Package' }}<br>
					<b>Coupon / <span class="ar">القسيمة</span>:</b> @if(isset($orders[0]->discount_percentage) && $orders[0]->discount_percentage > 0) ({{ $orders[0]->discount_percentage }}%) {{ $orders[0]->discount_code ?? 'N/A' }} @else — @endif
				</div>
				<table class="qr">
					<tr>
						<td><div class="box"><img src="{!! $qr !!}"></div></td>
						<td class="cap">ZATCA e-invoice QR<br><span class="ar">رمز الفاتورة الإلكترونية</span></td>
					</tr>
				</table>
			</td>
			<td class="totc">
				<table class="totals">
					<tr><td class="k">Gross / <span class="ar">الإجمالي</span></td><td class="v">{{ number_format($orders[0]->total_price, 2) }}</td></tr>
					<tr><td class="k">Discount / <span class="ar">الخصم</span></td><td class="v">{{ number_format(round($orders[0]->discount_price, 2), 2) }}</td></tr>
					<tr><td class="k">Wallet / <span class="ar">المحفظة</span></td><td class="v">{{ number_format($orders[0]->wallet_amount, 2) }}</td></tr>
					<tr><td class="k">Net excl. VAT / <span class="ar">بدون ضريبة</span></td><td class="v">{{ number_format($orders[0]->total_price - $orders[0]->tax, 2) }}</td></tr>
					<tr><td class="k">VAT 15% / <span class="ar">الضريبة</span></td><td class="v">{{ number_format($orders[0]->tax, 2) }}</td></tr>
					<tr class="grand"><td class="k">Total incl. VAT<small>المستحق شامل الضريبة</small></td><td class="v">{{ number_format($orders[0]->total_price, 2) }}</td></tr>
				</table>
			</td>
		</tr>
	</table>

	<!-- Terms & Conditions (from Settings > Translations) -->
	@php
		$termsRow = \App\LanguagesTranslation::where('page_name', 'Terms & Conditions')->where('label', 'Terms')->first()
			?? \App\LanguagesTranslation::where('page_name', 'Terms & Conditions')->first()
			?? \App\LanguagesTranslation::whereIn('page_id', ['Page49', 'page47'])->first();
		$splitParas = function ($t) {
			$out = [];
			foreach (preg_split('/\n\s*\n/', trim((string) $t)) as $c) {
				$c = trim(preg_replace('/\s*\n\s*/', ' ', $c));
				if ($c !== '') { $out[] = $c; }
			}
			return $out;
		};
		$fmt = function ($p) {
			// bold section headings ("1. ...") ; indent lettered items ("a. ...")
			if (preg_match('/^\s*[0-9\x{0660}-\x{0669}]+[\.\-]/u', $p)) { return '<div class="h">' . e($p) . '</div>'; }
			if (preg_match('/^\s*[a-z\x{0623}-\x{064A}]\s*[\.\-]/u', $p)) { return '<div class="li">' . e($p) . '</div>'; }
			return '<div>' . e($p) . '</div>';
		};
		$en_paras = $splitParas($termsRow->translation ?? '');
		$ar_paras = $splitParas($termsRow->translation_ar ?? '');
		$termRows = max(count($en_paras), count($ar_paras));
	@endphp
	<div class="terms">
		<h1>Terms &amp; Conditions <span class="ar" style="font-size:15px;color:#5A6472;">· الشروط والأحكام</span></h1>
		<table class="tterms">
			<thead><tr><th>English</th><th class="arh ar">العربية</th></tr></thead>
			<tbody>
				@for ($i = 0; $i < $termRows; $i++)
					<tr>
						<td>{!! isset($en_paras[$i]) ? $fmt($en_paras[$i]) : '' !!}</td>
						<td class="arc ar">{!! isset($ar_paras[$i]) ? $fmt($ar_paras[$i]) : '' !!}</td>
					</tr>
				@endfor
			</tbody>
		</table>
	</div>
</body>
</html>
