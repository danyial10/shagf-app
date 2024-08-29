<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paymen In Process</title>
</head>

<body>
    <!-- <form action="https://cgt.in.worldline.com/ipg/doMEPayRequest" method="post" name="txnSubmitFrm"> -->
    <form action="https://ipg.in.worldline.com/doMEPayRequest" method="post" name="txnSubmitFrm">
        <h4 align="center">Redirecting To Payment Please Wait..</h4>
        <h4 align="center">Please Do Not Press Back Button OR Refresh Page</h4>
        <input type="hidden" size="200" name="merchantRequest" id="merchantRequest" value="{{ $merchantRequest }}" />
        <input type="hidden" name="MID" id="MID" value="{{ $reqMsgDTO->getMid() }}" />
        <!-- {{ $reqMsgDTO->getResponseUrl() }} -->
    </form>
    <!-- {{  $merchantRequest }}
    <br>
    {{ $reqMsgDTO->getMid() }}
    {{ $reqMsgDTO->getStatusDesc() }} -->
    <script type="text/javascript">
        //submit the form to the worldline
        document.txnSubmitFrm.submit();
    </script>
</body>

</html>