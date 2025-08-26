<p>Dear {{ $order->user->userprofile->name }},</p>

<p>Your current package <strong>{{ $order->orderitem->product->title }}</strong> is expiring on 
<strong>{{ \Carbon\Carbon::parse($order->expiry_date)->format('d M Y') }}</strong>.</p>

<p>Please renew it soon to avoid interruption of services.</p>
