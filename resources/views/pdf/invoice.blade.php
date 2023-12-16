<html>
    <head>


<style type="text/css">
    
@import url('https://fonts.googleapis.com/css2?family=Noto+Serif+Kannada:wght@500&family=Tiro+Kannada&display=swap');

       
body{
    font-family: 'Noto Serif Kannada', serif;
    font-family: 'Tiro Kannada', serif; 
    font-size: 10px;
}

table, caption, tbody, tfoot, thead, tr, th, td {
  margin: 0;
  padding: 0;
  border: 0;
  line-height:11px;
  vertical-align: baseline;
}
tr {
    height:2px;
}
table {
  border-collapse: collapse;
  border-spacing: 0;
}
</style>
<body>
<table  style="width:250px;">
    <tr>
        <td>    <img src="{{ public_path('img/logo.jpg') }}" style="width: 100px"></td>
    </tr>
    <tr>
        <td>
        {{$order->order_id}} at {{$order->created_at}}<br>
        {{$order->user->userprofile->name}} | {{$order->payment_option}}<br>
        
        </td>
    </tr>
</table>
<br>
<table  style="width:250px;">
  <thead style="border-bottom:1px solid #000;border-top:1px solid #000">
    <tr>
        <th width="40%">Itm</th>
        <th width="15%">Price</th>
        <th width="15%">Unit</th>
        <th width="15%">Qty</th>
        <th width="15%">Total</th>
    </tr>
  </thead>
  <tbody style="border-bottom:1px solid #000;">
    @foreach ($order->orderitems as $orderitem)
    @foreach ($orderitem->order_item_addon_relation as $singleOption)
    <tr>
        <td width="40%">{{$orderitem->item_name}}</td>
        <td width="15%">{{$singleOption->price/$singleOption->qty}}</td>
        <td width="15%">{{$singleOption->title}}</td>
        <td width="15%">{{$singleOption->qty}}</td>
        <td width="15%">{{$singleOption->price}}</td>
    </tr>
    @endforeach
    @endforeach
  </tbody>
</table>
<table>
    <tr>
        <td>
        Subtotal :  {{$order->actual_total}} | Discount  :  {{$order->discount_price}} | Paid :  {{$order->total_price}}
        </td>
    </tr>
</table>
<table  style="width:250px;">
    <tr>
        <td>
        Delivery Address ({{$order->address_type}})<br>
        {{$order->flat_name}}, {{$order->building}}, 
        Landmark :  {{$order->landmark}}<br>
        Scheduled on : {{$order->schedule_date}} at {{$order->schedule_from}} - {{$order->schedule_to}}
        </td>
    </tr>
</table>

</body>
</html>