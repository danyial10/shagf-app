<!DOCTYPE html>
<html lang="en">

<head>
	<meta charset="UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<meta http-equiv="X-UA-Compatible" content="ie=edge">
	<title>Pay Now</title>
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
	<form action="{!! route('processPayment') !!}" method="POST">
		<table>
			<tr>
				<td><label for="txnRefNo">Transaction Remark</label></td>
				<td><input type="text" name="txnRemark" id="txnRemark" /></td>

				<td><label for="orderId">Order No.</label></td>
				<td><input type="text" name="orderId" id="orderId" /></td>

			</tr>

			<tr>
				<td><label for="txnAmt">Txn Amt</label></td>
				<td><input type="text" name="txnAmt" id="txnAmt" /></td>

				<td><label for="txnCurrency">Txn Currency</label></td>
				<td><input type="text" name="txnCurrency" id="txnCurrency" value="INR" /></td>

				<td><label for="meReqTxnType">Txn Type</label></td>
				<td><input type="text" name="meReqTxnType" id="meReqTxnType" /></td>
			</tr>
			<tr>
				<td><label for="recurrPeriod">Recurring Period</label></td>
				<td><input type="text" name="recurrPeriod" id="recurrPeriod" /></td>

				<td><label for="recurringDay">Recurring Day</label></td>
				<td><input type="text" name="recurringDay" id="recurringDay" /></td>

				<td><label for="NoOfRecurring">No Of Recurring</label></td>
				<td><input type="text" name="NoOfRecurring" id="NoOfRecurring" /></td>
			</tr>
			<tr>
				<td><label for="cardNo">Card No.</label></td>
				<td><input type="text" name="cardNo" id="cardNo" /></td>

				<td><label for="expiryDate">Expiry Date</label></td>
				<td><input type="text" name="expiryDate" id="expiryDate" /></td>

				<td><label for="two"> CVV</label></td>
				<td><input type="text" value="" id="cvv" name="cvv"></td>

			</tr>
			<tr>

				<td><label for="two"> Name On Card</label></td>
				<td><input type="text" value="" id="nameOnCard" name="nameOnCard"></td>

				<td><label for="payTypeCode">Pay Type Code</label></td>
				<td><input type="text" name="payTypeCode" id="payTypeCode" /></td>

				<td><label for="addField1">Add Field 1</label></td>
				<td><input type="text" name="addField1" id="addField1" /></td>
			</tr>

			<tr>
				<td></td>
				<td></td>
				<td></td>
				<td>
					<input type="submit" class="btn btn-danger btn-block" style="background:#33CC33;padding:10px;font-size:15px" value="Submit" />
				</td>
			</tr>
		</table>
	</form>

</body>

</html>